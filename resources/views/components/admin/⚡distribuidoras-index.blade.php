<?php

use App\Rules\CorreoConDominioReal;
use App\Exceptions\OperacionInvalidaException;
use App\Models\Distribuidora;
use App\Models\PlanSuscripcion;
use App\Rules\SubdominioValido;
use App\Services\Distribuidora\AprobacionDistribuidoraException;
use App\Services\Distribuidora\ActualizarAdminDistribuidoraAction;
use App\Services\Distribuidora\ActualizarDistribuidoraAction;
use App\Services\Distribuidora\AprobarDistribuidoraAction;
use App\Services\Distribuidora\CambiarVisibilidadMarketplaceAction;
use App\Services\Distribuidora\CambioEstadoDistribuidora;
use App\Services\Distribuidora\CrearDistribuidoraAction;
use App\Services\Distribuidora\DatosSolicitudDistribuidoraAction;
use App\Services\Distribuidora\EliminarDistribuidoraAction;
use App\Services\Distribuidora\ReactivarDistribuidoraAction;
use App\Services\Distribuidora\RegistrarBajaDistribuidoraAction;
use App\Services\Distribuidora\RechazarDistribuidoraAction;
use App\Services\Distribuidora\SuspenderDistribuidoraAction;
use App\Services\Suscripcion\AsignarSuscripcionAction;
use App\Support\HorarioPublico;
use App\Support\MensajeError;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Attributes\Locked;
use Livewire\Component;

new #[Layout('layouts.admin')] #[Title('Distribuidoras — Admin')] class extends Component {
    /** Los únicos estados por los que se puede filtrar (enum de la tabla). */
    public const ESTADOS_FILTRABLES = ['pendiente', 'activa', 'suspendida', 'rechazada'];

    /**
     * TG-220: va en la dirección (?estado=pendiente) para poder enlazar aquí
     * desde el correo que avisa de una solicitud nueva. Un valor que no sea
     * un estado válido se ignora y queda el filtro de siempre: todas.
     */
    #[Url(as: 'estado', except: '')]
    public string $filtroEstado = '';

    /** Buscador de la tabla: nombre comercial, razón social, RFC, slug o correo. */
    public string $buscar = '';
    public string $mensaje = '';

    // Asignar suscripción
    public bool $mostrarSuscripcion = false;
    #[Locked]
    public ?int $distribuidoraSuscripcionId = null;
    public string $distribuidoraSuscripcionNombre = '';
    public string $plan_id = '';
    public string $lineas_extra_contratadas = '0';
    public string $meses = '1';
    public bool $renovacion_automatica = true;

    public bool $mostrandoFormularioCrear = false;

    public string $nuevo_nombre_comercial = '';
    public string $nuevo_razon_social = '';
    public string $nuevo_rfc = '';
    public string $nuevo_slug = '';
    public string $nuevo_subdominio = '';
    public string $nuevo_email_publico = '';
    public string $nuevo_telefono_publico = '';
    public string $nuevo_direccion_publica = '';
    public string $nuevo_descripcion_publica = '';
    public string $nuevo_horario_publico = '';
    public array $nuevo_horarios_publicos = [];
    /** activa_visible | activa_oculta | pendiente */
    public string $nuevo_estado_inicial = 'activa_visible';

    // Administrador de la distribuidora (obligatorio, TG-194)
    public string $admin_nombre = '';
    public string $admin_email = '';
    public string $admin_password = '';
    public string $admin_password_confirmation = '';

    // Revisar los datos antes de aprobar o rechazar (TG-195)
    #[Locked]
    public ?int $distribuidoraDetalleId = null;

    public bool $confirmarBorrado = false;

    public bool $confirmarBaja = false;

    // Rechazar con motivo (TG-195)
    public ?int $distribuidoraRechazoId = null;
    public string $distribuidoraRechazoNombre = '';
    public string $motivo_rechazo = '';

    // Confirmar la suspensión antes de cortar el acceso.
    #[Locked]
    public ?int $distribuidoraSuspensionId = null;
    public string $distribuidoraSuspensionNombre = '';

    // Editar distribuidora y su administrador (TG-194)
    #[Locked]
    public ?int $distribuidoraEdicionId = null;
    public string $distribuidoraEdicionNombre = '';
    public string $editar_nombre_comercial = '';
    public string $editar_razon_social = '';
    public string $editar_rfc = '';
    public string $editar_slug = '';
    public string $editar_subdominio = '';
    public string $editar_email_publico = '';
    public string $editar_telefono_publico = '';
    public string $editar_direccion_publica = '';
    public string $editar_descripcion_publica = '';
    public string $editar_horario_publico = '';
    public array $editar_horarios_publicos = [];
    public bool $editarTieneAdmin = false;
    public string $editar_admin_nombre = '';
    public string $editar_admin_email = '';
    public string $editar_admin_password = '';
    public string $editar_admin_password_confirmation = '';

    public function mount()
    {
        if (!Auth::check()) {
            return $this->redirect(route('login'), navigate: true);
        }

        setPermissionsTeamId(0);

        if (!Auth::user()->hasRole('admin_general')) {
            abort(403, 'Solo admin general.');
        }
    }

    public function abrirFormularioCrear(): void
    {
        $this->resetValidation();
        $this->mensaje = '';
        $this->nuevo_nombre_comercial = '';
        $this->nuevo_razon_social = '';
        $this->nuevo_rfc = '';
        $this->nuevo_slug = '';
        $this->nuevo_subdominio = '';
        $this->nuevo_email_publico = '';
        $this->nuevo_telefono_publico = '';
        $this->nuevo_direccion_publica = '';
        $this->nuevo_descripcion_publica = '';
        $this->nuevo_horario_publico = '';
        $this->nuevo_horarios_publicos = [];
        $this->nuevo_estado_inicial = 'activa_visible';
        $this->admin_nombre = '';
        $this->admin_email = '';
        $this->admin_password = '';
        $this->admin_password_confirmation = '';
        $this->mostrandoFormularioCrear = true;
        $this->mostrarSuscripcion = false;
    }

    public function cancelarCrear(): void
    {
        $this->mostrandoFormularioCrear = false;
    }

    /** @return array{activar: bool, visible: bool} */
    private function estadoDesdeSelector(string $selector): array
    {
        return match ($selector) {
            'activa_oculta' => ['activar' => true, 'visible' => false],
            'pendiente' => ['activar' => false, 'visible' => false],
            default => ['activar' => true, 'visible' => true],
        };
    }

    public function updatedNuevoNombreComercial($value): void
    {
        if ($this->nuevo_slug === '' || $this->nuevo_slug === Str::slug($this->nuevo_nombre_comercial)) {
            // no auto-overwrite if user typed slug manually after first fill — simple: always suggest
        }
        $base = Str::slug($value);
        $this->nuevo_slug = $base;
        if ($this->nuevo_subdominio === '') {
            $this->nuevo_subdominio = $base;
        }
    }

    public function crearDistribuidora(): void
    {
        $this->mensaje = '';

        // Se normaliza antes de validar, para que formato y unicidad se
        // revisen sobre lo mismo que se va a guardar.
        $this->nuevo_rfc = CrearDistribuidoraAction::normalizarRfc($this->nuevo_rfc) ?? '';
        // TG-232: el subdominio es un nombre DNS, siempre en minúsculas.
        $this->nuevo_subdominio = strtolower(trim($this->nuevo_subdominio));

        $this->validate([
            'nuevo_nombre_comercial' => ['required', 'string', 'max:150'],
            'nuevo_razon_social' => ['nullable', 'string', 'max:200'],
            // RFC mexicano: 12 caracteres persona moral, 13 persona física.
            'nuevo_rfc' => ['nullable', 'string', 'regex:/^[A-ZÑ&]{3,4}\d{6}[A-Z0-9]{3}$/u', Rule::unique('distribuidoras', 'rfc')],
            'nuevo_slug' => ['required', 'string', 'max:120', 'unique:distribuidoras,slug', 'alpha_dash'],
            'nuevo_subdominio' => ['nullable', 'string', new SubdominioValido(), Rule::unique('distribuidoras', 'subdominio')],
            'nuevo_email_publico' => ['nullable', 'email', 'max:190'],
            'nuevo_telefono_publico' => ['nullable', 'string', 'max:30'],
            'nuevo_direccion_publica' => ['nullable', 'string', 'max:300'],
            'nuevo_descripcion_publica' => ['nullable', 'string', 'max:2000'],
            'nuevo_horario_publico' => ['nullable', 'string', 'max:300'],
            'nuevo_horarios_publicos' => ['nullable', 'array'],
            'nuevo_estado_inicial' => ['required', 'in:activa_visible,activa_oculta,pendiente'],
            // TG-194: el administrador de la tienda es obligatorio.
            'admin_nombre' => ['required', 'string', 'max:150'],
            'admin_email' => ['required', 'email', new CorreoConDominioReal(), 'max:190', 'unique:usuarios,email'],
            'admin_password' => ['required', 'string', \Illuminate\Validation\Rules\Password::defaults(), 'max:255', 'confirmed'],
        ], [
            'admin_password.max' => 'La contraseña no puede tener más de 255 caracteres.',
            'admin_password.confirmed' => 'Las dos contraseñas no coinciden.',
            'nuevo_estado_inicial.in' => 'Elige si la distribuidora nace activa y visible, activa y oculta, o pendiente.',
            'nuevo_descripcion_publica.max' => 'La descripción no puede tener más de 2000 caracteres.',
            'nuevo_nombre_comercial.required' => 'El nombre comercial es obligatorio.',
            'nuevo_nombre_comercial.max' => 'El nombre comercial no puede pasar de 150 caracteres.',
            'nuevo_razon_social.max' => 'La razón social no puede pasar de 200 caracteres.',
            'nuevo_rfc.regex' => 'El RFC no tiene un formato válido (12 caracteres persona moral o 13 persona física).',
            'nuevo_rfc.unique' => 'Ese RFC ya está registrado en otra distribuidora.',
            'nuevo_slug.required' => 'El slug es obligatorio.',
            'nuevo_slug.max' => 'El slug no puede pasar de 120 caracteres.',
            'nuevo_slug.unique' => 'Ese slug ya lo usa otra distribuidora.',
            'nuevo_slug.alpha_dash' => 'El slug solo puede tener letras, números, guiones y guiones bajos.',
            'nuevo_subdominio.unique' => 'Ese subdominio ya lo usa otra distribuidora.',
            'nuevo_email_publico.email' => 'El email público no es válido.',
            'nuevo_email_publico.max' => 'El email público no puede pasar de 190 caracteres.',
            'nuevo_telefono_publico.max' => 'El teléfono público no puede pasar de 30 caracteres.',
            'nuevo_direccion_publica.max' => 'La dirección pública no puede pasar de 300 caracteres.',
            'nuevo_horario_publico.max' => 'El horario público no puede pasar de 300 caracteres.',
            'admin_nombre.required' => 'El nombre del administrador es obligatorio.',
            'admin_nombre.max' => 'El nombre del administrador no puede pasar de 150 caracteres.',
            'admin_email.required' => 'El correo del administrador es obligatorio.',
            'admin_email.email' => 'El correo del administrador no es válido.',
            'admin_email.max' => 'El correo del administrador no puede pasar de 190 caracteres.',
            'admin_email.unique' => 'Ese correo ya tiene una cuenta.',
            'admin_password.required' => 'La contraseña del administrador es obligatoria.',
            'admin_password.min' => 'La contraseña debe tener al menos 8 caracteres.',
        ]);

        try {
            $horario = HorarioPublico::preparar($this->nuevo_horarios_publicos, $this->nuevo_horario_publico);
        } catch (ValidationException $e) {
            $this->mensaje = '';
            foreach ($e->errors() as $mensajes) {
                $this->addError('nuevo_horario_publico', $mensajes[0]);
            }
            return;
        }

        try {
            $estadoInicial = $this->estadoDesdeSelector($this->nuevo_estado_inicial);

            app(CrearDistribuidoraAction::class)->ejecutar(
                [
                    'nombre_comercial' => $this->nuevo_nombre_comercial,
                    'razon_social' => $this->nuevo_razon_social,
                    'rfc' => $this->nuevo_rfc,
                    'slug' => $this->nuevo_slug,
                    'subdominio' => $this->nuevo_subdominio,
                    'descripcion_publica' => $this->nuevo_descripcion_publica,
                    'direccion_publica' => $this->nuevo_direccion_publica,
                    'telefono_publico' => $this->nuevo_telefono_publico,
                    'email_publico' => $this->nuevo_email_publico,
                    'horario_publico' => $horario['horario_publico'],
                    'horarios_publicos' => $horario['horarios_publicos'],
                    'marketplace_visible' => $estadoInicial['visible'],
                ],
                [
                    'nombre' => $this->admin_nombre,
                    'email' => $this->admin_email,
                    'password' => $this->admin_password,
                ],
                $estadoInicial['activar'],
            );
        } catch (ValidationException $e) {
            // TG-224 (G3): los mensajes de validación de la acción ya están
            // pensados para el usuario; cada uno va a su campo del formulario.
            $this->mensaje = '';
            foreach ($e->errors() as $campo => $mensajes) {
                $this->addError(property_exists($this, $campo) ? $campo : 'nuevo_nombre_comercial', $mensajes[0]);
            }
            return;
        } catch (\Throwable $e) {
            // TG-224 (G3): el detalle técnico va al log, nunca a la pantalla.
            $this->mensaje = '';
            $this->addError('nuevo_nombre_comercial', MensajeError::paraUsuario($e, 'No se pudo crear la distribuidora. Intenta de nuevo.'));
            return;
        }

        $this->admin_password = '';
        $this->admin_password_confirmation = '';
        $this->mostrandoFormularioCrear = false;
        $this->mensaje = 'Distribuidora creada correctamente.';
    }

    public function getDistribuidorasProperty()
    {
        $query = Distribuidora::query()
            ->with([
                'suscripciones' => function ($q) {
                    $q->where('estado', 'activa')->latest('id');
                },
            ])
            ->orderByDesc('id');

        // TG-220: el filtro puede venir de la dirección, así que solo se usa
        // si es un estado de verdad; cualquier otra cosa se ignora.
        if (in_array($this->filtroEstado, self::ESTADOS_FILTRABLES, true)) {
            $query->where('estado', $this->filtroEstado);
        }

        if (trim($this->buscar) !== '') {
            $t = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], trim($this->buscar)).'%';
            $query->where(fn ($q) => $q->where('nombre_comercial', 'like', $t)
                ->orWhere('razon_social', 'like', $t)
                ->orWhere('rfc', 'like', $t)
                ->orWhere('slug', 'like', $t)
                ->orWhere('email_publico', 'like', $t));
        }

        return $query->get();
    }

    /** Cuántas hay por estado, para las tarjetas de métricas. */
    public function getResumenProperty(): array
    {
        $porEstado = Distribuidora::query()
            ->selectRaw('estado, COUNT(*) as total')
            ->groupBy('estado')
            ->pluck('total', 'estado');

        return [
            'total' => (int) $porEstado->sum(),
            'pendiente' => (int) ($porEstado['pendiente'] ?? 0),
            'activa' => (int) ($porEstado['activa'] ?? 0),
            'suspendida' => (int) ($porEstado['suspendida'] ?? 0),
            'visibles' => (int) Distribuidora::query()->where('estado', 'activa')->where('marketplace_visible', true)->count(),
        ];
    }

    /** Los mismos que acepta el filtro, para pintar los botones. */
    public function getEstadosFiltrablesProperty(): array
    {
        return self::ESTADOS_FILTRABLES;
    }

    public function getPlanesActivosProperty()
    {
        return PlanSuscripcion::where('activo', true)->orderBy('precio_base_mensual')->get();
    }

    public function aprobar(int $id)
    {
        $distribuidora = Distribuidora::findOrFail($id);

        try {
            $cambio = app(AprobarDistribuidoraAction::class)->ejecutar($distribuidora);
        } catch (AprobacionDistribuidoraException $e) {
            $this->mensaje = $e->esNoPendiente()
                ? 'Solo se pueden aprobar distribuidoras pendientes.'
                : 'No hay planes configurados.';
            return;
        }

        $this->mensaje = $this->conAviso($cambio, "Distribuidora «{$distribuidora->nombre_comercial}» aprobada.");
    }

    /** TG-195: muestra los datos de la distribuidora para revisarla. */
    public function verDatos(int $id): void
    {
        $this->exigirAdminGeneral();

        $distribuidora = Distribuidora::findOrFail($id);

        $this->cancelarEdicion();
        $this->cancelarRechazo();
        $this->cancelarSuspension();
        $this->mostrarSuscripcion = false;
        $this->mostrandoFormularioCrear = false;
        $this->confirmarBorrado = false;
        $this->confirmarBaja = false;
        $this->distribuidoraDetalleId = $distribuidora->id;
        $this->mensaje = '';
    }

    public function cerrarDatos(): void
    {
        $this->distribuidoraDetalleId = null;
        $this->confirmarBorrado = false;
        $this->confirmarBaja = false;
    }

    /** Pide confirmación de la baja dentro del mismo modal. */
    public function pedirBaja(): void
    {
        $this->exigirAdminGeneral();
        $this->confirmarBaja = $this->distribuidoraDetalleId !== null;
    }

    public function olvidarBaja(): void
    {
        $this->confirmarBaja = false;
    }

    /** Términos 1.7: la baja suspende la cuenta y la borra sola a los 60 días. */
    public function registrarBaja(): void
    {
        $this->exigirAdminGeneral();

        if ($this->distribuidoraDetalleId === null || ! $this->confirmarBaja) {
            return;
        }

        $this->confirmarBaja = false;

        try {
            $distribuidora = app(RegistrarBajaDistribuidoraAction::class)->ejecutar(
                Distribuidora::findOrFail($this->distribuidoraDetalleId)
            );
        } catch (OperacionInvalidaException $e) {
            $this->mensaje = $e->getMessage();

            return;
        } catch (\Throwable $e) {
            $this->mensaje = MensajeError::paraUsuario($e, 'No se pudo registrar la baja. Intenta de nuevo.');

            return;
        }

        $this->mensaje = "Baja de «{$distribuidora->nombre_comercial}» registrada. Su información se borra sola en 60 días.";
    }

    /** Pide confirmación dentro del mismo modal. Todavía no borra. */
    public function pedirBorrado(): void
    {
        $this->exigirAdminGeneral();

        if ($this->distribuidoraDetalleId === null) {
            return;
        }

        $this->confirmarBorrado = true;
    }

    public function cancelarBorrado(): void
    {
        $this->confirmarBorrado = false;
    }

    /** Borra la distribuidora abierta en «Ver datos» y lo que es solo suyo. */
    public function eliminarDistribuidora(): void
    {
        $this->exigirAdminGeneral();

        if ($this->distribuidoraDetalleId === null || ! $this->confirmarBorrado) {
            return;
        }

        // Términos 1.7: una distribuidora que operó solo se borra a mano si ya pidió su baja.
        $aBorrar = Distribuidora::find($this->distribuidoraDetalleId);
        if ($aBorrar !== null && in_array($aBorrar->estado, ['activa', 'suspendida'], true) && $aBorrar->baja_solicitada_at === null) {
            $this->confirmarBorrado = false;
            $this->mensaje = 'Primero registra la baja de la distribuidora.';

            return;
        }

        try {
            $nombre = app(EliminarDistribuidoraAction::class)->ejecutar(
                Distribuidora::findOrFail($this->distribuidoraDetalleId)
            );
        } catch (ModelNotFoundException) {
            $this->cerrarDatos();
            $this->mensaje = 'Esa distribuidora ya no está.';

            return;
        } catch (\Throwable $e) {
            $this->mensaje = MensajeError::paraUsuario($e, 'No se pudo borrar la distribuidora. Intenta de nuevo.');

            return;
        }

        $this->cerrarDatos();
        $this->mensaje = "Distribuidora «{$nombre}» borrada del sistema.";
    }

    /** Datos del panel "Ver datos" (los mismos que da la API). */
    public function getDetalleProperty(): ?array
    {
        if ($this->distribuidoraDetalleId === null) {
            return null;
        }

        $distribuidora = Distribuidora::find($this->distribuidoraDetalleId);

        return $distribuidora ? app(DatosSolicitudDistribuidoraAction::class)->ejecutar($distribuidora) : null;
    }

    /** Solo el admin general edita distribuidoras (también en cada acción, no solo al montar). */
    private function exigirAdminGeneral(): void
    {
        setPermissionsTeamId(0);

        if (! Auth::check() || ! Auth::user()->hasRole('admin_general')) {
            abort(403, 'Solo admin general.');
        }
    }

    /** TG-194: abre el formulario para editar la distribuidora y su administrador. */
    public function abrirEdicion(int $id): void
    {
        $this->exigirAdminGeneral();

        $distribuidora = Distribuidora::findOrFail($id);
        $admin = app(ActualizarAdminDistribuidoraAction::class)->administradorDe($distribuidora);

        $this->resetValidation();
        $this->mensaje = '';
        $this->mostrarSuscripcion = false;
        $this->mostrandoFormularioCrear = false;
        $this->cerrarDatos();

        $this->distribuidoraEdicionId = $distribuidora->id;
        $this->distribuidoraEdicionNombre = $distribuidora->nombre_comercial;
        $this->editar_nombre_comercial = (string) $distribuidora->nombre_comercial;
        $this->editar_razon_social = (string) $distribuidora->razon_social;
        $this->editar_rfc = (string) $distribuidora->rfc;
        $this->editar_slug = (string) $distribuidora->slug;
        $this->editar_subdominio = (string) $distribuidora->subdominio;
        $this->editar_email_publico = (string) $distribuidora->email_publico;
        $this->editar_telefono_publico = (string) $distribuidora->telefono_publico;
        $this->editar_direccion_publica = (string) $distribuidora->direccion_publica;
        $this->editar_descripcion_publica = (string) $distribuidora->descripcion_publica;
        $this->editar_horario_publico = (string) $distribuidora->horario_publico;
        $this->editar_horarios_publicos = is_array($distribuidora->horarios_publicos) ? $distribuidora->horarios_publicos : [];

        $this->editarTieneAdmin = $admin !== null;
        $this->editar_admin_nombre = (string) $admin?->nombre;
        $this->editar_admin_email = (string) $admin?->email;
        $this->editar_admin_password = '';
        $this->editar_admin_password_confirmation = '';
    }

    public function cancelarEdicion(): void
    {
        $this->resetValidation();
        $this->distribuidoraEdicionId = null;
        $this->distribuidoraEdicionNombre = '';
        $this->editar_admin_password = '';
        $this->editar_admin_password_confirmation = '';
    }

    /** TG-194: guarda los datos de la distribuidora y, si tiene, de su administrador. */
    public function guardarEdicion(): void
    {
        $this->exigirAdminGeneral();
        $this->mensaje = '';
        $this->resetValidation();

        if ($this->distribuidoraEdicionId === null) {
            return;
        }

        try {
            $distribuidora = Distribuidora::findOrFail($this->distribuidoraEdicionId);

            $horarioEdicion = HorarioPublico::preparar($this->editar_horarios_publicos, $this->editar_horario_publico);

            $distribuidora = app(ActualizarDistribuidoraAction::class)->ejecutar($distribuidora, [
                'nombre_comercial' => $this->editar_nombre_comercial,
                'razon_social' => $this->editar_razon_social,
                'rfc' => $this->editar_rfc,
                'slug' => $this->editar_slug,
                'subdominio' => $this->editar_subdominio,
                'email_publico' => $this->editar_email_publico,
                'telefono_publico' => $this->editar_telefono_publico,
                'direccion_publica' => $this->editar_direccion_publica,
                'descripcion_publica' => $this->editar_descripcion_publica,
                'horario_publico' => $horarioEdicion['horario_publico'],
                'horarios_publicos' => $horarioEdicion['horarios_publicos'],
            ]);
        } catch (ValidationException $e) {
            $this->erroresAlCampo($e, 'editar_', 'editar_nombre_comercial');
            return;
        } catch (\Throwable $e) {
            // TG-224 (G3): el detalle técnico va al log, nunca a la pantalla.
            $this->addError('editar_nombre_comercial', MensajeError::paraUsuario($e, 'No se pudo guardar la distribuidora. Intenta de nuevo.'));
            return;
        }

        if ($this->editarTieneAdmin) {
            try {
                app(ActualizarAdminDistribuidoraAction::class)->ejecutar($distribuidora, [
                    'nombre' => $this->editar_admin_nombre,
                    'email' => $this->editar_admin_email,
                    'password' => $this->editar_admin_password,
                    'password_confirmation' => $this->editar_admin_password_confirmation,
                ]);
            } catch (ValidationException $e) {
                $this->editar_admin_password = '';
                $this->editar_admin_password_confirmation = '';
                $this->erroresAlCampo($e, 'editar_admin_', 'editar_admin_email');
                $this->mensaje = 'Los datos de la distribuidora se guardaron; revisa los de su administrador.';
                return;
            } catch (\Throwable $e) {
                $this->editar_admin_password = '';
                $this->editar_admin_password_confirmation = '';
                $this->addError('editar_admin_email', MensajeError::paraUsuario($e, 'No se pudo guardar el administrador. Intenta de nuevo.'));
                return;
            }
        }

        $this->cancelarEdicion();
        $this->mensaje = "Distribuidora «{$distribuidora->nombre_comercial}» actualizada.";
    }

    /** Pone cada error de la acción en su campo del formulario (con prefijo). */
    private function erroresAlCampo(ValidationException $e, string $prefijo, string $porDefecto): void
    {
        foreach ($e->errors() as $campo => $mensajes) {
            $propiedad = $prefijo . $campo;
            $this->addError(property_exists($this, $propiedad) ? $propiedad : $porDefecto, $mensajes[0]);
        }
    }

    /** TG-195: abre la ventana para escribir el motivo del rechazo. */
    public function abrirRechazo(int $id): void
    {
        $distribuidora = Distribuidora::findOrFail($id);

        if ($distribuidora->estado !== 'pendiente') {
            $this->mensaje = RechazarDistribuidoraAction::MENSAJE_NO_PENDIENTE;
            return;
        }

        $this->resetValidation();
        $this->mensaje = '';
        $this->mostrarSuscripcion = false;
        $this->mostrandoFormularioCrear = false;
        $this->distribuidoraRechazoId = $distribuidora->id;
        $this->distribuidoraRechazoNombre = $distribuidora->nombre_comercial;
        $this->motivo_rechazo = '';
    }

    public function cancelarRechazo(): void
    {
        $this->resetValidation('motivo_rechazo');
        $this->distribuidoraRechazoId = null;
        $this->distribuidoraRechazoNombre = '';
        $this->motivo_rechazo = '';
    }

    public function rechazar(): void
    {
        $this->mensaje = '';

        $this->validate([
            'motivo_rechazo' => ['required', 'string', 'max:' . RechazarDistribuidoraAction::LARGO_MAXIMO_MOTIVO],
        ], [
            'motivo_rechazo.required' => RechazarDistribuidoraAction::MENSAJE_MOTIVO_OBLIGATORIO,
            'motivo_rechazo.max' => RechazarDistribuidoraAction::MENSAJE_MOTIVO_LARGO,
        ]);

        try {
            $cambio = app(RechazarDistribuidoraAction::class)->ejecutar(
                Distribuidora::findOrFail($this->distribuidoraRechazoId),
                $this->motivo_rechazo,
            );
        } catch (ValidationException $e) {
            $this->addError('motivo_rechazo', collect($e->errors())->flatten()->first() ?? RechazarDistribuidoraAction::MENSAJE_MOTIVO_OBLIGATORIO);
            return;
        } catch (OperacionInvalidaException $e) {
            // Ya no está pendiente (otro admin la aprobó o rechazó antes).
            $this->cancelarRechazo();
            $this->mensaje = $e->getMessage();
            return;
        } catch (\Throwable $e) {
            // TG-224 (G3): el detalle técnico va al log, nunca a la pantalla.
            $this->addError('motivo_rechazo', MensajeError::paraUsuario($e, 'No se pudo rechazar la distribuidora. Intenta de nuevo.'));
            return;
        }

        $this->cancelarRechazo();
        $this->mensaje = $this->conAviso($cambio, "Distribuidora «{$cambio->distribuidora->nombre_comercial}» rechazada.");
    }

    /** Abre el modal para confirmar la suspensión. Todavía no cambia el estado. */
    public function pedirSuspension(int $id): void
    {
        $distribuidora = Distribuidora::findOrFail($id);

        if ($distribuidora->estado !== 'activa') {
            $this->mensaje = SuspenderDistribuidoraAction::MENSAJE_NO_ACTIVA;

            return;
        }

        $this->mensaje = '';
        $this->mostrarSuscripcion = false;
        $this->mostrandoFormularioCrear = false;
        $this->cancelarRechazo();
        $this->distribuidoraSuspensionId = $distribuidora->id;
        $this->distribuidoraSuspensionNombre = $distribuidora->nombre_comercial;
    }

    public function cancelarSuspension(): void
    {
        $this->distribuidoraSuspensionId = null;
        $this->distribuidoraSuspensionNombre = '';
    }

    /**
     * TG-196 (G5) — Suspende una distribuidora activa: conserva sus datos,
     * pero ni su personal ni sus revendedores y clientes pueden operar hasta
     * reactivarla. Se le avisa por correo.
     */
    public function suspender(int $id)
    {
        $this->cancelarSuspension();

        try {
            $cambio = app(SuspenderDistribuidoraAction::class)->ejecutar(Distribuidora::findOrFail($id));
        } catch (OperacionInvalidaException $e) {
            $this->mensaje = $e->getMessage();
            return;
        } catch (\Throwable $e) {
            $this->mensaje = MensajeError::paraUsuario($e, 'No se pudo suspender la distribuidora. Intenta de nuevo.');
            return;
        }

        $this->mensaje = $this->conAviso($cambio, "Distribuidora «{$cambio->distribuidora->nombre_comercial}» suspendida.");
    }

    /** TG-196 (G5) — Reactiva una distribuidora suspendida y le avisa por correo. */
    public function reactivar(int $id)
    {
        try {
            $cambio = app(ReactivarDistribuidoraAction::class)->ejecutar(Distribuidora::findOrFail($id));
        } catch (OperacionInvalidaException $e) {
            $this->mensaje = $e->getMessage();
            return;
        } catch (\Throwable $e) {
            $this->mensaje = MensajeError::paraUsuario($e, 'No se pudo reactivar la distribuidora. Intenta de nuevo.');
            return;
        }

        $this->mensaje = $this->conAviso($cambio, "Distribuidora «{$cambio->distribuidora->nombre_comercial}» reactivada.");
    }

    /** TG-196 (G5): si el correo no salió, el cambio quedó, pero se avisa al admin. */
    private function conAviso(CambioEstadoDistribuidora $cambio, string $mensaje): string
    {
        return $cambio->avisoEnviado
            ? $mensaje
            : $mensaje . ' No se pudo enviar el aviso por correo a la distribuidora.';
    }

    /** Mostrar u ocultar en el marketplace (E2-05). Misma regla que la API (TG-197). */
    public function toggleMarketplace(int $id)
    {
        $d = Distribuidora::findOrFail($id);

        try {
            $d = app(CambiarVisibilidadMarketplaceAction::class)->ejecutar($d, ! $d->marketplace_visible);
        } catch (OperacionInvalidaException $e) {
            $this->mensaje = $e->getMessage();
            return;
        } catch (\Throwable $e) {
            $this->mensaje = MensajeError::paraUsuario($e, 'No se pudo cambiar la visibilidad en el marketplace. Intenta de nuevo.');
            return;
        }

        $estado = $d->marketplace_visible ? 'visible' : 'oculta';
        $this->mensaje = "Marketplace: «{$d->nombre_comercial}» ahora está {$estado}.";
    }

    public function abrirSuscripcion(int $id)
    {
        $d = Distribuidora::with([
            'suscripciones' => function ($q) {
                $q->where('estado', 'activa')->latest('id');
            },
        ])->findOrFail($id);

        if (!in_array($d->estado, ['activa', 'suspendida'])) {
            $this->mensaje = 'Solo se puede asignar suscripción a distribuidoras activas o suspendidas.';
            return;
        }

        $this->distribuidoraSuscripcionId = $d->id;
        $this->distribuidoraSuscripcionNombre = $d->nombre_comercial;

        $activa = $d->suscripciones->first();

        if ($activa) {
            // Ya tiene plan: precargar datos para cambiar
            $this->plan_id = (string) $activa->plan_id;
            $this->lineas_extra_contratadas = (string) $activa->lineas_extra_contratadas;
            $this->meses = '1';
            $this->renovacion_automatica = (bool) $activa->renovacion_automatica;
        } else {
            // No tiene plan: formulario vacío
            $this->plan_id = '';
            $this->lineas_extra_contratadas = '0';
            $this->meses = '1';
            $this->renovacion_automatica = true;
        }

        $this->mostrarSuscripcion = true;
    }

    public function cancelarSuscripcion()
    {
        $this->mostrarSuscripcion = false;
        $this->distribuidoraSuscripcionId = null;
    }

    public function guardarSuscripcion()
    {
        $this->validate([
            'plan_id' => 'required|exists:planes_suscripcion,id',
            'lineas_extra_contratadas' => 'nullable|integer|min:0',
            'meses' => 'required|integer|min:1|max:24',
        ]);

        $distribuidora = Distribuidora::findOrFail($this->distribuidoraSuscripcionId);
        $plan = PlanSuscripcion::findOrFail($this->plan_id);

        // TG-224 (G3): misma acción que usa la API (antes estaba copiada aquí).
        try {
            app(AsignarSuscripcionAction::class)->ejecutar(
                $distribuidora,
                $plan,
                (int) $this->meses,
                (int) $this->lineas_extra_contratadas,
                (bool) $this->renovacion_automatica,
            );
        } catch (OperacionInvalidaException $e) {
            $this->mensaje = $e->getMessage();
            return;
        }

        $this->mensaje = "Suscripción «{$plan->nombre}» asignada a «{$distribuidora->nombre_comercial}».";
        $this->cancelarSuscripcion();
    }
};
?>

<div>
    <x-panel.encabezado titulo="Distribuidoras" class="mb-6">
            <p class="mt-1 text-sm text-fp-text-muted">Solicitudes, altas y estado de las tiendas</p>
        <x-slot:acciones>
            {{-- A22: ya no se esconde al abrir. Antes el formulario salia en
                 la propia pagina y el boton sobraba; ahora es un modal. --}}
            <button type="button" wire:click="abrirFormularioCrear"
                aria-haspopup="dialog" class="fp-btn fp-btn-primario">
                + Nueva distribuidora
            </button>
        </x-slot:acciones>
    </x-panel.encabezado>

    @php
        $resumen = $this->resumen;
    @endphp
    <div class="fp-escalonado mb-6 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4" data-metricas-admin>
        <x-panel.metrica titulo="Distribuidoras" :valor="$resumen['total']" detalle="Registradas en FootwearPoint"
            icono="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6" :progreso="100" />
        <x-panel.metrica titulo="Solicitudes pendientes" :valor="$resumen['pendiente']" tono="aviso" detalle="Esperan aprobación o rechazo"
            icono="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z" :progreso="$resumen['total'] ? $resumen['pendiente'] / $resumen['total'] * 100 : 0" />
        <x-panel.metrica titulo="Activas" :valor="$resumen['activa']" tono="exito" :detalle="$resumen['visibles'].' visibles en el marketplace'"
            icono="M5 13l4 4L19 7" :progreso="$resumen['total'] ? $resumen['activa'] / $resumen['total'] * 100 : 0" />
        <x-panel.metrica titulo="Suspendidas" :valor="$resumen['suspendida']" tono="peligro" detalle="Sin acceso hasta reactivarlas"
            icono="M18.364 5.636l-12.728 12.728M5.636 5.636a9 9 0 1012.728 12.728A9 9 0 005.636 5.636z" :progreso="$resumen['total'] ? $resumen['suspendida'] / $resumen['total'] * 100 : 0" />
    </div>

    @if ($mensaje)
        <x-panel.alerta tipo="exito" class="mb-4">
            {{ $mensaje }}
        </x-panel.alerta>
    @endif

    @if ($mostrandoFormularioCrear)
        {{-- TG-382 A22: antes esto era un formulario que se desplegaba encima
             de la tabla y la empujaba hacia abajo. Ahora es un modal, con los
             campos de x-ui.campo (etiqueta amarrada al control, error y borde
             rojo sin reescribirlos trece veces) y en dos columnas. Las
             validaciones no se tocan: son las mismas de crearDistribuidora(). --}}
        <x-panel.modal titulo="Nueva distribuidora" cerrar="cancelarCrear"
            formulario="crearDistribuidora" ancho="max-w-3xl" data-alta-distribuidora>

            <div class="grid grid-cols-1 gap-fp-bloque md:grid-cols-2">
                <x-ui.campo etiqueta="Nombre comercial" para="distribuidoras-index-nuevo-nombre-comercial"
                    error="nuevo_nombre_comercial" requerido class="md:col-span-2">
                    <x-ui.entrada id="distribuidoras-index-nuevo-nombre-comercial"
                        wire:model.live.debounce.400ms="nuevo_nombre_comercial" />
                </x-ui.campo>

                <x-ui.campo etiqueta="Razón social" para="distribuidoras-index-nuevo-razon-social" error="nuevo_razon_social">
                    <x-ui.entrada id="distribuidoras-index-nuevo-razon-social" wire:model="nuevo_razon_social" />
                </x-ui.campo>

                <x-ui.campo etiqueta="RFC" para="distribuidoras-index-nuevo-rfc" error="nuevo_rfc">
                    <x-ui.entrada id="distribuidoras-index-nuevo-rfc" wire:model="nuevo_rfc" class="uppercase" />
                </x-ui.campo>

                <x-ui.campo etiqueta="Slug" para="distribuidoras-index-nuevo-slug" error="nuevo_slug"
                    requerido ayuda="Es la URL interna de la tienda.">
                    <x-ui.entrada id="distribuidoras-index-nuevo-slug" wire:model="nuevo_slug" />
                </x-ui.campo>

                <x-ui.campo etiqueta="Subdominio" para="distribuidoras-index-nuevo-subdominio" error="nuevo_subdominio">
                    <x-ui.entrada id="distribuidoras-index-nuevo-subdominio" wire:model="nuevo_subdominio"
                        placeholder="calzados-ejemplo" />
                </x-ui.campo>

                <x-ui.campo etiqueta="Email público" para="distribuidoras-index-nuevo-email-publico" error="nuevo_email_publico">
                    <x-ui.entrada tipo="email" id="distribuidoras-index-nuevo-email-publico" wire:model="nuevo_email_publico" />
                </x-ui.campo>

                <x-ui.campo etiqueta="Teléfono público" para="distribuidoras-index-nuevo-telefono-publico" error="nuevo_telefono_publico">
                    <x-ui.entrada tipo="tel" id="distribuidoras-index-nuevo-telefono-publico" wire:model="nuevo_telefono_publico" />
                </x-ui.campo>

                <x-ui.campo etiqueta="Dirección pública" para="distribuidoras-index-nuevo-direccion-publica"
                    error="nuevo_direccion_publica" class="md:col-span-2">
                    <x-ui.entrada id="distribuidoras-index-nuevo-direccion-publica" wire:model="nuevo_direccion_publica" />
                </x-ui.campo>

                <x-ui.campo etiqueta="Descripción pública" para="distribuidoras-index-nuevo-descripcion-publica"
                    error="nuevo_descripcion_publica" class="md:col-span-2">
                    <textarea id="distribuidoras-index-nuevo-descripcion-publica"
                        wire:model="nuevo_descripcion_publica" rows="2" class="fp-control w-full"></textarea>
                </x-ui.campo>

                <x-ui.horario-publico
                    wire-grupos="nuevo_horarios_publicos"
                    wire-texto="nuevo_horario_publico"
                    :grupos="$nuevo_horarios_publicos"
                    :texto-libre="$nuevo_horario_publico"
                    error="nuevo_horario_publico" />
            </div>

            <fieldset class="mt-4 space-y-3">
                <legend class="mb-1 text-sm font-semibold text-slate-700">Estado inicial</legend>
                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-white p-3">
                    <input type="radio" wire:model="nuevo_estado_inicial" value="activa_visible" class="mt-1">
                    <span>
                        <span class="block text-sm font-medium text-slate-800">Activa y visible en el marketplace</span>
                        <span class="block text-xs text-slate-500">Entra al panel desde ya y aparece en el directorio. Se le abre un mes del plan Básico, sin cobrar el primer pago.</span>
                    </span>
                </label>
                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-white p-3">
                    <input type="radio" wire:model="nuevo_estado_inicial" value="activa_oculta" class="mt-1">
                    <span>
                        <span class="block text-sm font-medium text-slate-800">Activa, pero oculta en el marketplace</span>
                        <span class="block text-xs text-slate-500">Entra al panel y su tienda puede abrirse; no sale en el directorio. También recibe el mes del plan sin cobro inicial.</span>
                    </span>
                </label>
                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-white p-3">
                    <input type="radio" wire:model="nuevo_estado_inicial" value="pendiente" class="mt-1">
                    <span>
                        <span class="block text-sm font-medium text-slate-800">Pendiente de aprobación</span>
                        <span class="block text-xs text-slate-500">Nadie de esa distribuidora entra al panel ni a la app. No aparece en el marketplace ni abre tienda. Al aprobarla tendrá que pagar el plan antes de operar, y habrá que hacerla visible a mano si debe salir en el directorio.</span>
                    </span>
                </label>
                @error('nuevo_estado_inicial')
                    <p class="fp-campo-error" role="alert">{{ $message }}</p>
                @enderror
            </fieldset>

            <div class="mt-4 border-t border-slate-200 pt-4">
                <h4 class="mb-2 text-sm font-semibold text-slate-700">Administrador de la tienda</h4>

                <div class="grid grid-cols-1 gap-fp-bloque md:grid-cols-3">
                    <x-ui.campo etiqueta="Nombre" para="distribuidoras-index-admin-nombre" error="admin_nombre" requerido>
                        <x-ui.entrada id="distribuidoras-index-admin-nombre" wire:model="admin_nombre" />
                    </x-ui.campo>

                    <x-ui.campo etiqueta="Email login" para="distribuidoras-index-admin-email" error="admin_email" requerido>
                        <x-ui.entrada tipo="email" id="distribuidoras-index-admin-email" wire:model="admin_email" />
                    </x-ui.campo>

                    <x-ui.campo-password
                        class="md:col-span-3 grid grid-cols-1 gap-fp-bloque md:grid-cols-2"
                        id="distribuidoras-index-admin-password"
                        modelo="admin_password"
                        modelo-confirmacion="admin_password_confirmation"
                        etiqueta="Contraseña"
                        etiqueta-confirmacion="Confirmar contraseña"
                        error="admin_password"
                        error-confirmacion="admin_password_confirmation"
                        ayuda="Mínimo 8, con letras y números."
                        requerido />
                </div>
            </div>

            <x-slot:pie>
                <button type="button" wire:click="cancelarCrear" class="fp-btn fp-btn-secundario">Cancelar</button>
                <button class="fp-btn fp-btn-primario"
                    wire:loading.attr="disabled" wire:target="crearDistribuidora">
                    <span wire:loading.remove wire:target="crearDistribuidora">Crear distribuidora</span>
                    <span wire:loading wire:target="crearDistribuidora">Creando…</span>
                </button>
            </x-slot:pie>
        </x-panel.modal>
    @endif

    @if ($mostrarSuscripcion)
        <div class="fp-formulario fp-aparecer mb-6 p-5">
            <h3 class="mb-1 text-lg font-semibold text-fp-sidebar">Asignar plan</h3>
            <p class="text-sm text-slate-500 mb-4">{{ $distribuidoraSuscripcionNombre }}</p>

            <form wire:submit="guardarSuscripcion" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="fp-campo">
                    <label for="distribuidoras-index-plan-id" class="block text-sm font-medium mb-1 text-slate-700">Plan</label>
                    <select id="distribuidoras-index-plan-id" wire:model="plan_id" class="w-full rounded-lg">
                        <option value="">Selecciona un plan</option>
                        @foreach ($this->planesActivos as $plan)
                            <option value="{{ $plan->id }}">
                                {{ $plan->nombre }} — ${{ number_format($plan->precio_base_mensual, 2) }}
                                ({{ $plan->lineas_incluidas }} líneas)
                            </option>
                        @endforeach
                    </select>
                    @error('plan_id')
                        <p class="text-xs text-fp-danger mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="fp-campo">
                    <label for="distribuidoras-index-lineas-extra-contratadas" class="block text-sm font-medium mb-1 text-slate-700">Líneas extra</label>
                    <input id="distribuidoras-index-lineas-extra-contratadas" type="number" min="0" wire:model="lineas_extra_contratadas"
                        class="w-full rounded-lg">
                    @error('lineas_extra_contratadas')
                        <p class="text-xs text-fp-danger mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="fp-campo">
                    <label for="distribuidoras-index-meses" class="block text-sm font-medium mb-1 text-slate-700">Meses</label>
                    <input id="distribuidoras-index-meses" type="number" min="1" max="24" wire:model="meses"
                        class="w-full rounded-lg">
                    @error('meses')
                        <p class="text-xs text-fp-danger mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center gap-2 pt-6">
                    <input type="checkbox" wire:model="renovacion_automatica"
                        class="rounded text-fp-primary">
                    <span class="text-sm">Renovación automática</span>
                </div>

                <div class="md:col-span-2 flex gap-2">
                    <button type="submit" class="fp-btn fp-btn-primario">
                        Asignar
                    </button>
                    <button type="button" wire:click="cancelarSuscripcion"
                        class="fp-btn fp-btn-secundario">
                        Cancelar
                    </button>
                </div>
            </form>
        </div>
    @endif

    {{-- TG-195: revisar los datos antes de aprobar o rechazar --}}
    @php
        $detalle = $this->detalle;
        $fecha = fn (?string $iso) => $iso ? \Illuminate\Support\Carbon::parse($iso)->format('d/m/Y H:i') : null;
    @endphp
    @if ($detalle)
        @php
            $camposDetalle = [
                'Razón social' => $detalle['razon_social'],
                'RFC' => $detalle['rfc'],
                'Slug' => $detalle['slug'],
                'Subdominio' => $detalle['subdominio'],
                'Email público' => $detalle['email_publico'],
                'Teléfono público' => $detalle['telefono_publico'],
                'Dirección pública' => $detalle['direccion_publica'],
                'Horario público' => $detalle['horario_publico'],
                // TG-220: el plan que pidió en el formulario público.
                'Plan solicitado' => $detalle['plan_solicitado'],
                'Fecha de solicitud' => $fecha($detalle['fecha_solicitud']),
                'Fecha de aprobación' => $fecha($detalle['fecha_aprobacion']),
            ];
        @endphp
        <x-panel.modal titulo="Datos de la distribuidora" :subtitulo="'«'.$detalle['nombre_comercial'].'»'" ancho="max-w-3xl" cerrar="cerrarDatos">
        <div data-detalle-distribuidora>
            <div class="fp-logo-entrada -mx-6 mb-5 flex flex-col items-center gap-3 border-y border-slate-100 bg-fp-page px-6 py-6">
                @if ($detalle['logotipo_url'])
                    <span class="flex h-28 w-28 items-center justify-center overflow-hidden rounded-full bg-white shadow-md ring-1 ring-slate-200">
                        <img src="{{ $detalle['logotipo_url'] }}" alt="Logotipo de {{ $detalle['nombre_comercial'] }}" width="112" height="112" class="h-full w-full object-contain p-3">
                    </span>
                @else
                    <span data-sin-logotipo class="flex h-28 w-28 items-center justify-center rounded-full bg-fp-sidebar text-3xl font-semibold text-white shadow-md ring-4 ring-fp-primary/20">{{ mb_strtoupper(mb_substr($detalle['nombre_comercial'], 0, 1)) }}</span>
                @endif
                <x-panel.insignia :variante="['activa' => 'success', 'pendiente' => 'warning', 'suspendida' => 'danger'][$detalle['estado']] ?? 'neutral'" :viva="$detalle['estado'] === 'pendiente'" punto>{{ ucfirst($detalle['estado']) }}</x-panel.insignia>
            </div>

            <dl class="fp-datos-cascada grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-3 text-sm">
                @foreach ($camposDetalle as $etiqueta => $valor)
                    <div>
                        <dt class="text-slate-500">{{ $etiqueta }}</dt>
                        <dd class="text-slate-900">{{ $valor ?: '—' }}</dd>
                    </div>
                @endforeach
                <div class="md:col-span-2">
                    <dt class="text-slate-500">Descripción pública</dt>
                    <dd class="text-slate-900 whitespace-pre-line">{{ $detalle['descripcion_publica'] ?: '—' }}</dd>
                </div>
                <div class="md:col-span-2">
                    <dt class="text-slate-500">Administrador</dt>
                    <dd class="text-slate-900">
                        @forelse ($detalle['administradores'] as $admin)
                            <div class="flex flex-wrap items-center gap-2">
                                <span>{{ $admin['nombre'] }} · {{ $admin['email'] }}</span>
                                {{-- TG-220 (A11): avisa si nadie confirmó ese correo. --}}
                                @if ($admin['correo_confirmado'])
                                    <x-panel.insignia variante="success" punto>Correo confirmado</x-panel.insignia>
                                @else
                                    <x-panel.insignia variante="warning" punto>Correo sin confirmar</x-panel.insignia>
                                @endif
                            </div>
                        @empty
                            Sin administrador registrado
                        @endforelse
                    </dd>
                </div>
                @if ($detalle['estado'] === 'rechazada')
                    <div class="md:col-span-2">
                        <dt class="text-slate-500">Motivo del rechazo</dt>
                        <dd class="text-slate-900">{{ $detalle['motivo_rechazo'] ?: '—' }}</dd>
                    </div>
                @endif
            </dl>

            @if ($detalle['estado'] === 'pendiente')
                <div class="mt-5 flex gap-2">
                    <button type="button" wire:click="aprobar({{ $detalle['id'] }})"
                        class="fp-btn fp-btn-primario">
                        Aprobar
                    </button>
                    <button type="button" wire:click="abrirRechazo({{ $detalle['id'] }})"
                        class="fp-btn fp-btn-secundario text-fp-danger hover:!text-fp-danger hover:!border-fp-danger/40">
                        Rechazar
                    </button>
                </div>
            @endif

            <div class="mt-6 border-t border-slate-100 pt-5">
                @if ($detalle['baja_solicitada_at'])
                    <p class="mb-4 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950" data-baja-registrada>
                        Baja registrada el {{ \Illuminate\Support\Carbon::parse($detalle['baja_solicitada_at'])->format('d/m/Y') }}.
                        Su información se borra sola el <strong>{{ \Illuminate\Support\Carbon::parse($detalle['fecha_borrado'])->format('d/m/Y') }}</strong>.
                        Para cancelar la baja, usa «Cancelar baja».
                    </p>
                @endif
                @if ($confirmarBorrado)
                    <div class="fp-aparecer rounded-2xl border border-fp-danger/30 bg-fp-danger-soft p-4">
                        <p class="text-sm text-fp-sidebar">Esto borra «{{ $detalle['nombre_comercial'] }}» y todo lo que es solo suyo: pedidos, ventas, clientes, personal y sucursales. El catálogo compartido se queda. No se puede deshacer.</p>
                        <div class="mt-4 flex flex-wrap justify-end gap-2">
                            <button type="button" wire:click="cancelarBorrado" class="fp-btn fp-btn-secundario">Cancelar</button>
                            <button type="button" wire:click="eliminarDistribuidora" class="fp-btn fp-btn-peligro" data-borrar-distribuidora>Borrar definitivamente</button>
                        </div>
                    </div>
                @elseif ($confirmarBaja)
                    <div class="fp-aparecer rounded-2xl border border-amber-300 bg-amber-50 p-4">
                        <p class="text-sm text-fp-sidebar">«{{ $detalle['nombre_comercial'] }}» queda suspendida desde hoy y su información se borra sola en 60 días. Se avisa por correo a sus administradores. Mientras tanto puedes cancelar la baja.</p>
                        <div class="mt-4 flex flex-wrap justify-end gap-2">
                            <button type="button" wire:click="olvidarBaja" class="fp-btn fp-btn-secundario">Cancelar</button>
                            <button type="button" wire:click="registrarBaja" class="fp-btn fp-btn-peligro" data-registrar-baja>Registrar baja</button>
                        </div>
                    </div>
                @else
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap gap-2">
                            @if ($detalle['baja_solicitada_at'])
                                <button type="button" wire:click="reactivar({{ $detalle['id'] }})" class="fp-btn fp-btn-secundario" data-cancelar-baja>Cancelar baja</button>
                            @elseif (in_array($detalle['estado'], ['activa', 'suspendida'], true))
                                <button type="button" wire:click="pedirBaja" class="fp-btn fp-btn-peligro" data-registrar-baja>Registrar baja</button>
                            @endif
                            @if ($detalle['baja_solicitada_at'] || ! in_array($detalle['estado'], ['activa', 'suspendida'], true))
                                <button type="button" wire:click="pedirBorrado" class="fp-btn fp-btn-peligro" data-borrar-distribuidora>Borrar definitivamente</button>
                            @endif
                        </div>
                        <button type="button" wire:click="cerrarDatos" class="fp-btn fp-btn-secundario">Cerrar</button>
                    </div>
                @endif
            </div>
        </div>
        </x-panel.modal>
    @endif

    {{-- TG-194: editar distribuidora y su administrador --}}
    @if ($distribuidoraEdicionId)
        <x-panel.modal titulo="Editar distribuidora" :subtitulo="'«'.$distribuidoraEdicionNombre.'»'" ancho="max-w-3xl"
            formulario="guardarEdicion" cerrar="cancelarEdicion" class="space-y-4">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="fp-campo md:col-span-2">
                        <label for="editar_nombre_comercial" class="block text-sm font-medium mb-1 text-slate-700">Nombre comercial *</label>
                        <input id="editar_nombre_comercial" type="text" wire:model="editar_nombre_comercial" class="w-full rounded-lg text-sm">
                        @error('editar_nombre_comercial')
                            <p class="text-xs text-fp-danger mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="fp-campo">
                        <label for="editar_razon_social" class="block text-sm font-medium mb-1 text-slate-700">Razón social</label>
                        <input id="editar_razon_social" type="text" wire:model="editar_razon_social" class="w-full rounded-lg text-sm">
                        @error('editar_razon_social')
                            <p class="text-xs text-fp-danger mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="fp-campo">
                        <label for="editar_rfc" class="block text-sm font-medium mb-1 text-slate-700">RFC</label>
                        <input id="editar_rfc" type="text" wire:model="editar_rfc" class="w-full rounded-lg text-sm">
                        @error('editar_rfc')
                            <p class="text-xs text-fp-danger mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="fp-campo">
                        <label for="editar_slug" class="block text-sm font-medium mb-1 text-slate-700">Slug * (URL interna)</label>
                        <input id="editar_slug" type="text" wire:model="editar_slug" class="w-full rounded-lg text-sm">
                        @error('editar_slug')
                            <p class="text-xs text-fp-danger mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="fp-campo">
                        <label for="editar_subdominio" class="block text-sm font-medium mb-1 text-slate-700">Subdominio</label>
                        <input id="editar_subdominio" type="text" wire:model="editar_subdominio" class="w-full rounded-lg text-sm">
                        @error('editar_subdominio')
                            <p class="text-xs text-fp-danger mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="fp-campo">
                        <label for="editar_email_publico" class="block text-sm font-medium mb-1 text-slate-700">Email público</label>
                        <input id="editar_email_publico" type="email" wire:model="editar_email_publico" class="w-full rounded-lg text-sm">
                        @error('editar_email_publico')
                            <p class="text-xs text-fp-danger mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="fp-campo">
                        <label for="editar_telefono_publico" class="block text-sm font-medium mb-1 text-slate-700">Teléfono público</label>
                        <input id="editar_telefono_publico" type="text" wire:model="editar_telefono_publico" class="w-full rounded-lg text-sm">
                        @error('editar_telefono_publico')
                            <p class="text-xs text-fp-danger mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="fp-campo md:col-span-2">
                        <label for="editar_direccion_publica" class="block text-sm font-medium mb-1 text-slate-700">Dirección pública</label>
                        <input id="editar_direccion_publica" type="text" wire:model="editar_direccion_publica" class="w-full rounded-lg text-sm">
                        @error('editar_direccion_publica')
                            <p class="text-xs text-fp-danger mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="fp-campo md:col-span-2">
                        <label for="editar_descripcion_publica" class="block text-sm font-medium mb-1 text-slate-700">Descripción pública</label>
                        <textarea id="editar_descripcion_publica" wire:model="editar_descripcion_publica" rows="2" class="w-full rounded-lg text-sm"></textarea>
                        @error('editar_descripcion_publica')
                            <p class="text-xs text-fp-danger mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <x-ui.horario-publico
                        wire-grupos="editar_horarios_publicos"
                        wire-texto="editar_horario_publico"
                        :grupos="$editar_horarios_publicos"
                        :texto-libre="$editar_horario_publico"
                        error="editar_horario_publico" />
                </div>

                <div class="border-t border-slate-100 pt-4">
                    <h4 class="font-semibold text-slate-800 text-sm">Administrador de la distribuidora</h4>
                    @if ($editarTieneAdmin)
                        <div class="mt-3 grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="fp-campo">
                                <label for="editar_admin_nombre" class="block text-sm font-medium mb-1 text-slate-700">Nombre *</label>
                                <input id="editar_admin_nombre" type="text" wire:model="editar_admin_nombre" class="w-full rounded-lg text-sm">
                                @error('editar_admin_nombre')
                                    <p class="text-xs text-fp-danger mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="fp-campo">
                                <label for="editar_admin_email" class="block text-sm font-medium mb-1 text-slate-700">Correo *</label>
                                <input id="editar_admin_email" type="email" wire:model="editar_admin_email" class="w-full rounded-lg text-sm">
                                @error('editar_admin_email')
                                    <p class="text-xs text-fp-danger mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <x-ui.campo-password
                                class="sm:col-span-2 grid gap-4 sm:grid-cols-2"
                                id="editar_admin_password"
                                modelo="editar_admin_password"
                                modelo-confirmacion="editar_admin_password_confirmation"
                                etiqueta="Nueva contraseña"
                                etiqueta-confirmacion="Confirmar nueva contraseña"
                                error="editar_admin_password"
                                error-confirmacion="editar_admin_password_confirmation"
                                ayuda="Deja la contraseña vacía para no cambiarla. Si la cambias, mínimo 8 caracteres, con letras y números."
                            />
                        </div>
                                            @else
                        <x-panel.alerta tipo="aviso" class="mt-3">
                            {{ \App\Services\Distribuidora\ActualizarAdminDistribuidoraAction::MENSAJE_SIN_ADMIN }}
                        </x-panel.alerta>
                    @endif
                </div>

                <div class="flex justify-end gap-2">
                    <button type="button" wire:click="cancelarEdicion"
                        class="fp-btn fp-btn-secundario">
                        Cancelar
                    </button>
                    <button type="submit" class="fp-btn fp-btn-primario">
                        Guardar cambios
                    </button>
                </div>
        </x-panel.modal>
    @endif

    {{-- TG-195: rechazar con motivo --}}
    @if ($distribuidoraRechazoId)
        <x-panel.modal titulo="Rechazar distribuidora"
            :subtitulo="'«'.$distribuidoraRechazoNombre.'» no podrá usar FootwearPoint. El rechazo es definitivo.'"
            formulario="rechazar" cerrar="cancelarRechazo">

                <div class="mt-4" x-data="{ largo: {{ mb_strlen($motivo_rechazo) }} }">
                    <label for="motivo_rechazo" class="block text-sm font-medium mb-1 text-slate-700">Motivo del rechazo *</label>
                    <textarea id="motivo_rechazo" wire:model="motivo_rechazo" rows="4"
                        maxlength="{{ \App\Services\Distribuidora\RechazarDistribuidoraAction::LARGO_MAXIMO_MOTIVO }}"
                        x-on:input="largo = $el.value.length"
                        class="w-full rounded-lg text-sm"
                        placeholder="Por ejemplo: el RFC no coincide con la razón social."></textarea>
                    <div class="flex justify-between mt-1">
                        <div>
                            @error('motivo_rechazo')
                                <p class="text-xs text-fp-danger">{{ $message }}</p>
                            @enderror
                        </div>
                        <p class="text-xs text-slate-500">
                            <span x-text="largo">{{ mb_strlen($motivo_rechazo) }}</span>/{{ \App\Services\Distribuidora\RechazarDistribuidoraAction::LARGO_MAXIMO_MOTIVO }}
                        </p>
                    </div>
                </div>

                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" wire:click="cancelarRechazo"
                        class="fp-btn fp-btn-secundario">
                        Cancelar
                    </button>
                    <button type="submit" class="fp-btn fp-btn-peligro">
                        Rechazar
                    </button>
                </div>
        </x-panel.modal>
    @endif

    @if ($distribuidoraSuspensionId)
        <x-panel.modal titulo="Suspender distribuidora"
            :subtitulo="'«'.$distribuidoraSuspensionNombre.'»'"
            ancho="max-w-md" cerrar="cancelarSuspension">
            <p class="text-sm text-slate-600">
                Su personal, sus clientes mayoristas y sus clientes no podrán usar FootwearPoint hasta que la reactives. La información se conserva.
            </p>
            <x-slot:pie>
                <button type="button" wire:click="cancelarSuspension" class="fp-btn fp-btn-secundario">Cancelar</button>
                <button type="button" wire:click="suspender({{ $distribuidoraSuspensionId }})" class="fp-btn fp-btn-peligro">Suspender</button>
            </x-slot:pie>
        </x-panel.modal>
    @endif

    <div class="fp-pestanas mb-4" role="tablist" aria-label="Filtrar por estado">
        <button type="button" role="tab" wire:click="$set('filtroEstado', '')" aria-selected="{{ $filtroEstado === '' ? 'true' : 'false' }}"
            class="fp-pestana">
            Todas
        </button>
        @foreach ($this->estadosFiltrables as $estado)
            <button type="button" role="tab" wire:click="$set('filtroEstado', '{{ $estado }}')" aria-selected="{{ $filtroEstado === $estado ? 'true' : 'false' }}"
                class="fp-pestana">
                {{ ucfirst($estado) }}
            </button>
        @endforeach
    </div>

    <x-ui.buscador wire:model.live.debounce.300ms="buscar" placeholder="Nombre, razón social, RFC o correo…" etiqueta="Buscar distribuidoras" class="mb-4 w-full sm:w-96" data-buscador-distribuidoras />

    <div class="relative fp-tarjeta fp-tabla overflow-hidden">
        <x-ui.cargando />
        <table class="w-full text-sm">
            <thead class="bg-fp-page text-left text-[11px] uppercase tracking-wide text-slate-600">
                <tr>
                    <th class="text-left px-4 py-3 font-medium">ID</th>
                    <th class="text-left px-4 py-3 font-medium">Nombre</th>
                    <th class="text-left px-4 py-3 font-medium">Estado</th>
                    <th class="text-left px-4 py-3 font-medium">Marketplace</th>
                    <th class="text-left px-4 py-3 font-medium">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($this->distribuidoras as $d)
                    <tr>
                        <td class="px-4 py-3">{{ $d->id }}</td>
                        <td class="px-4 py-3">
                            <div class="font-medium">{{ $d->nombre_comercial }}</div>
                            <div class="text-xs text-slate-500">{{ $d->slug }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <x-panel.insignia :variante="['activa' => 'success', 'pendiente' => 'warning', 'suspendida' => 'danger'][$d->estado] ?? 'neutral'"
                                :viva="$d->estado === 'pendiente'" punto>{{ ucfirst($d->estado) }}</x-panel.insignia>
                            @if ($d->estado === 'rechazada' && $d->motivo_rechazo)
                                <div class="text-xs text-slate-500 mt-1 max-w-xs">Motivo: {{ $d->motivo_rechazo }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <button wire:click="toggleMarketplace({{ $d->id }})"
                                class="fp-accion {{ $d->marketplace_visible ? 'fp-accion-exito' : 'fp-accion-neutra' }}" aria-pressed="{{ $d->marketplace_visible ? 'true' : 'false' }}">
                                {{ $d->marketplace_visible ? 'Visible' : 'Oculta' }}
                            </button>
                        </td>
                        <td class="px-4 py-3"><div class="flex flex-wrap gap-1">
                            <button wire:click="verDatos({{ $d->id }})"
                                class="fp-accion">Ver datos</button>
                            <button wire:click="abrirEdicion({{ $d->id }})"
                                class="fp-accion fp-accion-primaria">Editar</button>
                            @if ($d->estado === 'pendiente')
                                <button wire:click="aprobar({{ $d->id }})"
                                    class="fp-accion fp-accion-exito">Aprobar</button>
                                <button wire:click="abrirRechazo({{ $d->id }})"
                                    class="fp-accion fp-accion-peligro">Rechazar</button>
                            @endif
                            @if ($d->estado === 'activa')
                                <button type="button" wire:click="pedirSuspension({{ $d->id }})"
                                    class="fp-btn fp-btn-peligro fp-btn-sm">Suspender</button>
                            @endif
                            @if ($d->estado === 'suspendida')
                                <button wire:click="reactivar({{ $d->id }})"
                                    class="fp-accion fp-accion-primaria">Reactivar</button>
                            @endif
                            @if (in_array($d->estado, ['activa', 'suspendida']))
                                @php
                                    $tienePlan = $d->suscripciones->where('estado', 'activa')->isNotEmpty();
                                @endphp
                                <button wire:click="abrirSuscripcion({{ $d->id }})"
                                    class="fp-accion">
                                    @if ($tienePlan)
                                        Cambiar plan
                                    @else
                                        Asignar plan
                                    @endif
                                </button>
                            @endif
                        </div></td>
                    </tr>
                @empty
                    <x-panel.vacio colspan="5" :mensaje="trim($buscar) !== '' ? 'Sin coincidencias.' : 'No hay distribuidoras con este filtro.'" />
                @endforelse
            </tbody>
        </table>
    </div>
</div>
