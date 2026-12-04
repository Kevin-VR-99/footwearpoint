<?php

use App\Models\AjustePlataforma;
use App\Services\Auditoria\RegistrarAuditoriaAction;
use App\Services\Correo\PlantillasCorreo;
use App\Services\Suscripcion\CalendarioVencimiento;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/*
| Correos del sistema (admin general).
|
| Arriba, los días de los avisos de la mensualidad (falta de pago y
| suspensión). Abajo, cada correo que manda FootwearPoint con su asunto y su
| texto editables. El original vive en config/correos.php y en
| CalendarioVencimiento; lo editado, en ajustes_plataforma.
*/
new #[Layout('layouts.admin')] #[Title('Correos — Admin')] class extends Component
{
    public string $mensaje = '';

    // Tiempos de la mensualidad
    public string $primer_aviso = '';
    public string $segundo_aviso = '';
    public string $dias_gracia = '';

    // Correo que se está editando
    #[Locked]
    public ?string $clave = null;
    public string $asunto = '';
    public string $cuerpo = '';

    public function mount()
    {
        if (! Auth::check()) {
            return $this->redirect(route('login'), navigate: true);
        }

        setPermissionsTeamId(0);

        if (! Auth::user()->hasRole('admin_general')) {
            abort(403, 'Solo admin general.');
        }

        $this->cargarTiempos();
    }

    public function getCorreosProperty(): array
    {
        $plantillas = app(PlantillasCorreo::class);
        $grupos = [];

        foreach ($plantillas->catalogo() as $clave => $definicion) {
            $grupos[$definicion['grupo']][$clave] = $definicion + ['actual' => $plantillas->texto($clave)];
        }

        return $grupos;
    }

    public function getDefinicionProperty(): ?array
    {
        return $this->clave ? app(PlantillasCorreo::class)->definicion($this->clave) : null;
    }

    public function getVistaPreviaProperty(): ?array
    {
        return $this->clave ? app(PlantillasCorreo::class)->vistaPrevia($this->clave, $this->asunto, $this->cuerpo) : null;
    }

    public function guardarTiempos(): void
    {
        $datos = $this->validate([
            'primer_aviso' => 'required|integer|min:2|max:30',
            'segundo_aviso' => 'required|integer|min:1|max:29|lt:primer_aviso',
            'dias_gracia' => 'required|integer|min:1|max:15',
        ], [
            'primer_aviso.*' => 'El primer aviso va de 2 a 30 días antes del vencimiento.',
            'segundo_aviso.lt' => 'El segundo aviso tiene que llegar después del primero (menos días antes del vencimiento).',
            'segundo_aviso.*' => 'El segundo aviso va de 1 a 29 días antes del vencimiento.',
            'dias_gracia.*' => 'Los días de gracia van de 1 a 15.',
        ]);

        $antes = $this->tiemposGuardados();

        foreach (CalendarioVencimiento::AJUSTES as $campo => $ajuste) {
            AjustePlataforma::guardar($ajuste, (string) (int) $datos[$campo]);
        }

        app(RegistrarAuditoriaAction::class)->ejecutar('suscripcion.tiempos_actualizados', 'ajustes_plataforma', null, $antes, $this->tiemposGuardados());
        $this->cargarTiempos();
        $this->mensaje = 'Tiempos de los avisos guardados. El comando diario ya usa estos días.';
    }

    public function restaurarTiempos(): void
    {
        $antes = $this->tiemposGuardados();
        AjustePlataforma::olvidar(...array_values(CalendarioVencimiento::AJUSTES));
        app(RegistrarAuditoriaAction::class)->ejecutar('suscripcion.tiempos_restaurados', 'ajustes_plataforma', null, $antes, $this->tiemposGuardados());
        $this->resetValidation();
        $this->cargarTiempos();
        $this->mensaje = sprintf('Se restauraron los días originales: avisos %d y %d días antes y %d días de gracia.',
            CalendarioVencimiento::PRIMER_AVISO, CalendarioVencimiento::SEGUNDO_AVISO, CalendarioVencimiento::DIAS_GRACIA);
    }

    public function editar(string $clave): void
    {
        if (! array_key_exists($clave, app(PlantillasCorreo::class)->catalogo())) {
            return;
        }

        $texto = app(PlantillasCorreo::class)->texto($clave);
        $this->clave = $clave;
        $this->asunto = $texto['asunto'];
        $this->cuerpo = $texto['cuerpo'];
        $this->mensaje = '';
        $this->resetValidation();
    }

    public function guardarCorreo(): void
    {
        if (! $this->clave) {
            return;
        }

        $plantillas = app(PlantillasCorreo::class);
        $errores = $plantillas->errores($this->clave, $this->asunto, $this->cuerpo);

        if ($errores !== []) {
            $this->resetValidation();
            foreach ($errores as $campo => $error) {
                $this->addError($campo, $error);
            }

            return;
        }

        $antes = $plantillas->texto($this->clave);
        $plantillas->guardar($this->clave, $this->asunto, $this->cuerpo);
        $despues = $plantillas->texto($this->clave);
        app(RegistrarAuditoriaAction::class)->ejecutar('correo.plantilla_actualizada', 'plantilla_correo', null,
            ['clave' => $this->clave, 'asunto' => $antes['asunto'], 'cuerpo' => $antes['cuerpo']],
            ['clave' => $this->clave, 'asunto' => $despues['asunto'], 'cuerpo' => $despues['cuerpo']]);

        $this->mensaje = 'Se guardó el correo «'.$plantillas->definicion($this->clave)['nombre'].'». Los siguientes envíos ya usan este texto.';
        $this->cerrar();
    }

    public function restaurarCorreo(): void
    {
        if (! $this->clave) {
            return;
        }

        $plantillas = app(PlantillasCorreo::class);
        $antes = $plantillas->texto($this->clave);
        $plantillas->restaurar($this->clave);
        app(RegistrarAuditoriaAction::class)->ejecutar('correo.plantilla_restaurada', 'plantilla_correo', null,
            ['clave' => $this->clave, 'asunto' => $antes['asunto'], 'cuerpo' => $antes['cuerpo']],
            ['clave' => $this->clave]);

        $this->mensaje = 'El correo «'.$plantillas->definicion($this->clave)['nombre'].'» volvió a su texto original.';
        $this->cerrar();
    }

    public function cerrar(): void
    {
        $this->clave = null;
        $this->asunto = '';
        $this->cuerpo = '';
        $this->resetValidation();
    }

    private function cargarTiempos(): void
    {
        $this->primer_aviso = (string) CalendarioVencimiento::diasPrimerAviso();
        $this->segundo_aviso = (string) CalendarioVencimiento::diasSegundoAviso();
        $this->dias_gracia = (string) CalendarioVencimiento::diasGracia();
    }

    private function tiemposGuardados(): array
    {
        return [
            'primer_aviso' => CalendarioVencimiento::diasPrimerAviso(),
            'segundo_aviso' => CalendarioVencimiento::diasSegundoAviso(),
            'dias_gracia' => CalendarioVencimiento::diasGracia(),
        ];
    }
};
?>

<div>
    <x-panel.encabezado titulo="Correos" class="mb-6"
        subtitulo="Los correos que manda FootwearPoint, su texto y cuándo salen los avisos de la mensualidad" />

    @if ($mensaje)
        <x-panel.alerta tipo="exito" class="mb-4">{{ $mensaje }}</x-panel.alerta>
    @endif

    {{-- Tiempos de los avisos de falta de pago y de la suspensión --}}
    <x-panel.seccion titulo="Tiempos de los avisos de la mensualidad" class="mb-6" id="tiempos"
        nota="Los usa el comando diario de vencimiento y el aviso de gracia del panel.">
        <form wire:submit="guardarTiempos" class="grid grid-cols-1 gap-4 p-4 sm:p-5 md:grid-cols-3" data-tiempos-correos>
            <div class="fp-campo">
                <label for="correos-primer-aviso" class="mb-1 block text-sm font-medium text-slate-700">Primer aviso (días antes del vencimiento)</label>
                <input id="correos-primer-aviso" type="number" min="2" max="30" wire:model="primer_aviso" class="w-full rounded-lg">
                @error('primer_aviso') <p class="mt-1 text-xs text-fp-danger">{{ $message }}</p> @enderror
            </div>
            <div class="fp-campo">
                <label for="correos-segundo-aviso" class="mb-1 block text-sm font-medium text-slate-700">Segundo aviso (días antes del vencimiento)</label>
                <input id="correos-segundo-aviso" type="number" min="1" max="29" wire:model="segundo_aviso" class="w-full rounded-lg">
                @error('segundo_aviso') <p class="mt-1 text-xs text-fp-danger">{{ $message }}</p> @enderror
            </div>
            <div class="fp-campo">
                <label for="correos-dias-gracia" class="mb-1 block text-sm font-medium text-slate-700">Días de gracia después del vencimiento</label>
                <input id="correos-dias-gracia" type="number" min="1" max="15" wire:model="dias_gracia" class="w-full rounded-lg">
                @error('dias_gracia') <p class="mt-1 text-xs text-fp-danger">{{ $message }}</p> @enderror
            </div>

            <div class="space-y-1 text-sm text-slate-600 md:col-span-3">
                <p>El día del vencimiento sale el aviso «vence hoy». Durante la gracia sale un aviso por día.
                    @php($gracia = (int) $dias_gracia)
                    @if ($gracia >= 1)
                        El día {{ $gracia + 1 }} después del vencimiento la distribuidora
                        {{ config('suscripcion.vencimiento') === 'suspender' ? 'se suspende por falta de pago' : 'recibe el aviso «sigue sin pagarse» (la suspensión automática está apagada)' }}.
                    @endif
                </p>
                @if ((int) $primer_aviso !== CalendarioVencimiento::PRIMER_AVISO || (int) $segundo_aviso !== CalendarioVencimiento::SEGUNDO_AVISO || $gracia !== CalendarioVencimiento::DIAS_GRACIA)
                    <x-panel.alerta tipo="aviso" class="mt-2" data-aviso-terminos>
                        Los Términos y condiciones publicados dicen {{ CalendarioVencimiento::PRIMER_AVISO }} y {{ CalendarioVencimiento::SEGUNDO_AVISO }} días antes y {{ CalendarioVencimiento::DIAS_GRACIA }} días de gracia.
                        Si usas otros días, hay que publicar una versión nueva de los Términos que diga lo mismo.
                    </x-panel.alerta>
                @endif
            </div>

            <div class="flex flex-wrap gap-2 md:col-span-3">
                <button type="submit" class="fp-btn fp-btn-primario">Guardar tiempos</button>
                <button type="button" wire:click="restaurarTiempos"
                    wire:confirm="¿Volver a los días originales (3 y 1 días antes, 5 días de gracia)?"
                    class="fp-btn fp-btn-secundario">Restaurar originales</button>
            </div>
        </form>
    </x-panel.seccion>

    {{-- Editor de un correo --}}
    @if ($clave)
        @php($definicion = $this->definicion)
        @php($previa = $this->vistaPrevia)
        <div class="fp-formulario fp-aparecer mb-6 p-5" data-editor-correo="{{ $clave }}" wire:key="editor-{{ $clave }}"
            x-data x-init="$el.scrollIntoView({ behavior: 'smooth', block: 'start' })">
            <h3 class="text-lg font-semibold text-fp-sidebar">{{ $definicion['nombre'] }}</h3>
            <p class="mb-4 text-sm text-slate-500">{{ $definicion['cuando'] }}</p>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <form wire:submit="guardarCorreo" class="space-y-4">
                    <div class="fp-campo">
                        <label for="correos-asunto" class="mb-1 block text-sm font-medium text-slate-700">Asunto</label>
                        <input id="correos-asunto" type="text" maxlength="{{ \App\Services\Correo\PlantillasCorreo::MAX_ASUNTO }}"
                            wire:model.live.debounce.400ms="asunto" class="w-full rounded-lg">
                        @error('asunto') <p class="mt-1 text-xs text-fp-danger">{{ $message }}</p> @enderror
                    </div>
                    <div class="fp-campo">
                        <label for="correos-cuerpo" class="mb-1 block text-sm font-medium text-slate-700">Texto del correo</label>
                        <textarea id="correos-cuerpo" rows="12" maxlength="{{ \App\Services\Correo\PlantillasCorreo::MAX_CUERPO }}"
                            wire:model.live.debounce.400ms="cuerpo" class="w-full rounded-lg font-mono text-sm"></textarea>
                        @error('cuerpo') <p class="mt-1 text-xs text-fp-danger">{{ $message }}</p> @enderror
                        <p class="mt-1 text-xs text-slate-500">El saludo («Hola…:») y la firma se agregan solos. Una línea en blanco separa párrafos. **texto** sale en negritas. No se acepta HTML.</p>
                    </div>

                    <div class="rounded-lg bg-slate-50 p-3 text-sm">
                        @if (! empty($definicion['variables']))
                            <p class="font-medium text-slate-700">Datos que puedes usar</p>
                            <ul class="mt-1 space-y-0.5 text-slate-600">
                                @foreach ($definicion['variables'] as $nombre => [$descripcion, $ejemplo])
                                    <li><code class="rounded bg-white px-1 text-fp-primary">{{ '{'.$nombre.'}' }}</code> {{ $descripcion }}</li>
                                @endforeach
                            </ul>
                            <p class="mt-1 text-xs text-slate-500">Si un dato no aplica en un envío, el párrafo que lo usa no sale.</p>
                        @endif
                        @if (! empty($definicion['bloques']))
                            <p class="mt-3 font-medium text-slate-700">Partes fijas (no se pueden quitar; déjalas en su propio párrafo)</p>
                            <ul class="mt-1 space-y-0.5 text-slate-600">
                                @foreach ($definicion['bloques'] as $nombre => $descripcion)
                                    <li><code class="rounded bg-white px-1 text-fp-primary">{{ '{'.$nombre.'}' }}</code> {{ $descripcion }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button type="submit" class="fp-btn fp-btn-primario">Guardar correo</button>
                        <button type="button" wire:click="restaurarCorreo"
                            wire:confirm="¿Volver al texto original de este correo? Se pierde lo que cambiaste."
                            class="fp-btn fp-btn-secundario">Restaurar texto original</button>
                        <button type="button" wire:click="cerrar" class="fp-btn fp-btn-secundario">Cancelar</button>
                    </div>
                </form>

                <div>
                    <p class="mb-2 text-sm font-medium text-slate-700">Vista previa <span class="font-normal text-slate-500">(con datos de ejemplo)</span></p>
                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white" data-vista-previa-correo>
                        <div class="border-b border-slate-100 bg-slate-50 px-4 py-2 text-sm">
                            <span class="text-slate-500">Asunto:</span> <strong>{{ $previa['asunto'] }}</strong>
                        </div>
                        <div class="px-4 py-3" style="font-family: Arial, Helvetica, sans-serif; color: #1f2937; font-size: 14px; line-height: 1.5;">
                            <p class="mb-3">Hola Juan Pérez:</p>
                            <div class="space-y-3">{{ $previa['cuerpo'] }}</div>
                            <p class="mt-3" style="color: #6b7280; font-size: 12px;">Este es un aviso automático de FootwearPoint.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Lista de correos --}}
    @foreach ($this->correos as $grupo => $correos)
        <x-panel.seccion :titulo="$grupo" class="mb-6">
            <div class="fp-tabla overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-fp-page text-left text-[11px] uppercase tracking-wide text-slate-600">
                        <tr>
                            <th class="px-4 py-3 font-medium">Correo</th>
                            <th class="px-4 py-3 font-medium">Cuándo se envía</th>
                            <th class="px-4 py-3 font-medium">Asunto</th>
                            <th class="px-4 py-3 font-medium">Texto</th>
                            <th class="px-4 py-3 font-medium"><span class="sr-only">Acciones</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($correos as $claveCorreo => $correo)
                            <tr wire:key="correo-{{ $claveCorreo }}" data-correo="{{ $claveCorreo }}">
                                <td class="px-4 py-3 font-medium text-slate-800">{{ $correo['nombre'] }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $correo['cuando'] }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $correo['actual']['asunto'] }}</td>
                                <td class="px-4 py-3">
                                    <x-panel.insignia :variante="$correo['actual']['editado'] ? 'info' : 'neutral'" punto>
                                        {{ $correo['actual']['editado'] ? 'Editado' : 'Original' }}
                                    </x-panel.insignia>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <button type="button" wire:click="editar('{{ $claveCorreo }}')" class="fp-accion fp-accion-primaria">Editar</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-panel.seccion>
    @endforeach
</div>
