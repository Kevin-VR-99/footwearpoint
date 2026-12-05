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

        app(RegistrarAuditoriaAction::class)->sinDistribuidora('suscripcion.tiempos_actualizados', 'ajustes_plataforma', null, $antes, $this->tiemposGuardados());
        $this->cargarTiempos();
        $this->mensaje = 'Tiempos de los avisos guardados. El comando diario ya usa estos días.';
    }

    public function restaurarTiempos(): void
    {
        $antes = $this->tiemposGuardados();
        AjustePlataforma::olvidar(...array_values(CalendarioVencimiento::AJUSTES));
        app(RegistrarAuditoriaAction::class)->sinDistribuidora('suscripcion.tiempos_restaurados', 'ajustes_plataforma', null, $antes, $this->tiemposGuardados());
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
        app(RegistrarAuditoriaAction::class)->sinDistribuidora('correo.plantilla_actualizada', 'plantilla_correo', null,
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
        app(RegistrarAuditoriaAction::class)->sinDistribuidora('correo.plantilla_restaurada', 'plantilla_correo', null,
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
    <x-panel.encabezado eyebrow="Plataforma" titulo="Correos" class="mb-6"
        subtitulo="Los correos que manda FootwearPoint, su texto y cuándo salen los avisos de la mensualidad." />

    @if ($mensaje)
        <x-panel.alerta tipo="exito" class="mb-6 flex items-center gap-2.5">
            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
            <span>{{ $mensaje }}</span>
        </x-panel.alerta>
    @endif

    {{-- Tiempos de los avisos de falta de pago y de la suspensión --}}
    <x-panel.seccion titulo="Tiempos de los avisos de la mensualidad" class="relative mb-6" id="tiempos"
        nota="Los usa el comando diario de vencimiento y el aviso de gracia del panel.">
        <x-ui.cargando objetivo="guardarTiempos,restaurarTiempos" texto="Guardando tiempos…" />

        <form wire:submit="guardarTiempos" class="space-y-5 p-4 sm:p-5" data-tiempos-correos>
            <div class="grid grid-cols-1 items-start gap-4 md:grid-cols-3">
                <x-ui.campo etiqueta="Primer aviso (días antes)" para="correos-primer-aviso" error="primer_aviso"
                    ayuda="Entre 2 y 30 días antes del vencimiento.">
                    <x-ui.entrada tipo="number" id="correos-primer-aviso" min="2" max="30" wire:model="primer_aviso"
                        class="tabular-nums" :aria-invalid="$errors->has('primer_aviso') ? 'true' : null" />
                </x-ui.campo>

                <x-ui.campo etiqueta="Segundo aviso (días antes)" para="correos-segundo-aviso" error="segundo_aviso"
                    ayuda="Entre 1 y 29 días antes (menor al primero).">
                    <x-ui.entrada tipo="number" id="correos-segundo-aviso" min="1" max="29" wire:model="segundo_aviso"
                        class="tabular-nums" :aria-invalid="$errors->has('segundo_aviso') ? 'true' : null" />
                </x-ui.campo>

                <x-ui.campo etiqueta="Días de gracia (después)" para="correos-dias-gracia" error="dias_gracia"
                    ayuda="Entre 1 y 15 días después del vencimiento.">
                    <x-ui.entrada tipo="number" id="correos-dias-gracia" min="1" max="15" wire:model="dias_gracia"
                        class="tabular-nums" :aria-invalid="$errors->has('dias_gracia') ? 'true' : null" />
                </x-ui.campo>
            </div>

            <div class="rounded-xl border border-slate-200/80 bg-fp-page/70 px-4 py-3 text-sm text-slate-600">
                <div class="flex items-start gap-2.5">
                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-fp-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <div class="min-w-0 flex-1 space-y-2">
                        <p>
                            El día del vencimiento sale el aviso «vence hoy». Durante la gracia sale un aviso por día.
                            @php($gracia = (int) $dias_gracia)
                            @if ($gracia >= 1)
                                El día {{ $gracia + 1 }} después del vencimiento la distribuidora
                                {{ config('suscripcion.vencimiento') === 'suspender' ? 'se suspende por falta de pago' : 'recibe el aviso «sigue sin pagarse» (la suspensión automática está apagada)' }}.
                            @endif
                        </p>

                        @if ((int) $primer_aviso !== CalendarioVencimiento::PRIMER_AVISO || (int) $segundo_aviso !== CalendarioVencimiento::SEGUNDO_AVISO || $gracia !== CalendarioVencimiento::DIAS_GRACIA)
                            <x-panel.alerta tipo="aviso" data-aviso-terminos>
                                Los Términos y condiciones publicados dicen {{ CalendarioVencimiento::PRIMER_AVISO }} y {{ CalendarioVencimiento::SEGUNDO_AVISO }} días antes y {{ CalendarioVencimiento::DIAS_GRACIA }} días de gracia.
                                Si usas otros días, hay que publicar una versión nueva de los Términos que diga lo mismo.
                            </x-panel.alerta>
                        @else
                            <p class="text-xs text-fp-text-muted">
                                Coincide con los Términos y condiciones publicados ({{ CalendarioVencimiento::PRIMER_AVISO }} y {{ CalendarioVencimiento::SEGUNDO_AVISO }} días antes; {{ CalendarioVencimiento::DIAS_GRACIA }} días de gracia). Si cambias estos días, deberás actualizar los Términos.
                            </p>
                        @endif
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 border-t border-slate-100 pt-4">
                <button type="submit" class="fp-btn fp-btn-primario" wire:loading.attr="disabled" wire:target="guardarTiempos,restaurarTiempos">
                    <span wire:loading.remove wire:target="guardarTiempos">Guardar tiempos</span>
                    <span wire:loading wire:target="guardarTiempos">Guardando…</span>
                </button>
                <button type="button" wire:click="restaurarTiempos"
                    wire:confirm="¿Volver a los días originales (3 y 1 días antes, 5 días de gracia)?"
                    wire:loading.attr="disabled" wire:target="guardarTiempos,restaurarTiempos"
                    class="fp-btn fp-btn-secundario">Restaurar originales</button>
            </div>
        </form>
    </x-panel.seccion>

    {{-- Editor de un correo --}}
    @if ($clave)
        @php($definicion = $this->definicion)
        @php($previa = $this->vistaPrevia)
        @php($estaEditado = $this->correos[$definicion['grupo']][$clave]['actual']['editado'] ?? false)
        <section class="fp-formulario fp-aparecer mb-6 scroll-mt-24" data-editor-correo="{{ $clave }}" wire:key="editor-{{ $clave }}"
            x-data="{
                ultimoCampo: 'cuerpo',
                insertado: '',
                timer: null,
                insertar(marcador, soloCuerpo = false) {
                    const destino = (!soloCuerpo && this.ultimoCampo === 'asunto') ? this.$refs.asunto : this.$refs.cuerpo;
                    if (!destino) return;
                    const inicio = destino.selectionStart ?? destino.value.length;
                    const fin = destino.selectionEnd ?? destino.value.length;
                    const antes = destino.value.slice(0, inicio);
                    const despues = destino.value.slice(fin);
                    const texto = soloCuerpo
                        ? ((antes && !antes.endsWith('\n\n') ? (antes.endsWith('\n') ? '\n' : '\n\n') : '') + marcador + (despues && !despues.startsWith('\n\n') ? (despues.startsWith('\n') ? '\n' : '\n\n') : ''))
                        : marcador;
                    destino.value = antes + texto + despues;
                    const pos = inicio + texto.length;
                    destino.focus();
                    destino.setSelectionRange(pos, pos);
                    destino.dispatchEvent(new Event('input', { bubbles: true }));
                    this.insertado = marcador;
                    clearTimeout(this.timer);
                    this.timer = setTimeout(() => { this.insertado = ''; }, 1600);
                }
            }"
            x-init="$el.scrollIntoView({ behavior: 'smooth', block: 'start' })">
            <x-ui.cargando objetivo="guardarCorreo,restaurarCorreo,cerrar" texto="Actualizando correo…" />

            <header class="flex items-start justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-[11px] font-semibold uppercase tracking-[0.14em] text-fp-primary">{{ $definicion['grupo'] }}</span>
                        <x-panel.insignia :variante="$estaEditado ? 'info' : 'neutral'" punto>
                            {{ $estaEditado ? 'Personalizado' : 'Texto original' }}
                        </x-panel.insignia>
                    </div>
                    <h2 class="mt-1 text-lg font-bold tracking-tight text-fp-sidebar">{{ $definicion['nombre'] }}</h2>
                    <p class="mt-0.5 text-sm text-fp-text-muted">{{ $definicion['cuando'] }}</p>
                </div>

                <button type="button" wire:click="cerrar"
                    class="rounded-xl p-2 text-fp-text-muted transition hover:bg-fp-page hover:text-fp-sidebar focus:outline-none focus-visible:ring-2 focus-visible:ring-fp-primary/40"
                    aria-label="Cerrar editor">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </header>

            <div class="grid grid-cols-1 gap-6 p-5 sm:p-6 lg:grid-cols-12">
                <form wire:submit="guardarCorreo" class="space-y-5 lg:col-span-7">
                    <x-ui.campo etiqueta="Asunto" para="correos-asunto" error="asunto"
                        ayuda="Va en un solo renglón (máximo {{ \App\Services\Correo\PlantillasCorreo::MAX_ASUNTO }} caracteres).">
                        <x-ui.entrada id="correos-asunto" x-ref="asunto" @focus="ultimoCampo = 'asunto'"
                            maxlength="{{ \App\Services\Correo\PlantillasCorreo::MAX_ASUNTO }}"
                            wire:model.live.debounce.400ms="asunto"
                            :aria-invalid="$errors->has('asunto') ? 'true' : null" />
                    </x-ui.campo>

                    <x-ui.campo etiqueta="Texto del correo" para="correos-cuerpo" error="cuerpo"
                        ayuda="El saludo («Hola…:») y la firma se agregan solos. Una línea en blanco separa párrafos. **texto** sale en negritas. No se acepta HTML.">
                        <textarea id="correos-cuerpo" x-ref="cuerpo" @focus="ultimoCampo = 'cuerpo'" rows="11"
                            maxlength="{{ \App\Services\Correo\PlantillasCorreo::MAX_CUERPO }}"
                            wire:model.live.debounce.400ms="cuerpo"
                            @if ($errors->has('cuerpo')) aria-invalid="true" @endif
                            class="fp-control w-full font-mono text-sm leading-relaxed"></textarea>
                    </x-ui.campo>

                    @if (! empty($definicion['variables']) || ! empty($definicion['bloques']))
                        <div class="space-y-3 rounded-xl border border-slate-200/80 bg-fp-page/70 p-4 text-sm">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-600">Marcadores disponibles</p>
                                <span x-show="insertado" x-cloak class="rounded-full bg-fp-badge-success-bg px-2.5 py-0.5 text-xs font-medium text-fp-badge-success-fg">
                                    Insertado <code x-text="insertado" class="font-mono"></code>
                                </span>
                            </div>

                            @if (! empty($definicion['variables']))
                                <div>
                                    <p class="text-xs text-fp-text-muted">Haz clic para insertar en el asunto o el texto. Si un dato no aplica en un envío, el párrafo que lo usa no sale.</p>
                                    <div class="mt-2 flex flex-wrap gap-2">
                                        @foreach ($definicion['variables'] as $nombre => [$descripcion, $ejemplo])
                                            <button type="button" @click="insertar('{{ '{'.$nombre.'}' }}')"
                                                title="Insertar {{ '{'.$nombre.'}' }}: {{ $descripcion }}"
                                                class="fp-chip inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-left text-xs shadow-sm hover:border-fp-primary/50 hover:bg-fp-primary/5 focus:outline-none focus-visible:ring-2 focus-visible:ring-fp-primary/40">
                                                <code class="font-mono font-semibold text-fp-primary">{{ '{'.$nombre.'}' }}</code>
                                                <span class="text-slate-600">{{ $descripcion }}</span>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            @if (! empty($definicion['bloques']))
                                <div @class(['border-t border-slate-200/80 pt-3' => ! empty($definicion['variables'])])>
                                    <p class="text-xs font-medium text-slate-700">Partes fijas (no se pueden quitar; déjalas en su propio párrafo)</p>
                                    <div class="mt-2 flex flex-wrap gap-2">
                                        @foreach ($definicion['bloques'] as $nombre => $descripcion)
                                            <button type="button" @click="insertar('{{ '{'.$nombre.'}' }}', true)"
                                                title="Insertar {{ '{'.$nombre.'}' }} en su propio párrafo: {{ $descripcion }}"
                                                class="fp-chip inline-flex items-center gap-1.5 rounded-lg border border-fp-badge-info-fg/20 bg-white px-2.5 py-1.5 text-left text-xs shadow-sm hover:border-fp-primary/50 hover:bg-fp-primary/5 focus:outline-none focus-visible:ring-2 focus-visible:ring-fp-primary/40">
                                                <code class="font-mono font-semibold text-fp-sidebar">{{ '{'.$nombre.'}' }}</code>
                                                <span class="text-slate-600">{{ $descripcion }}</span>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif

                    <div class="flex flex-wrap items-center gap-2.5 border-t border-slate-100 pt-4">
                        <button type="submit" class="fp-btn fp-btn-primario" wire:loading.attr="disabled" wire:target="guardarCorreo,restaurarCorreo">
                            <span wire:loading.remove wire:target="guardarCorreo">Guardar correo</span>
                            <span wire:loading wire:target="guardarCorreo">Guardando…</span>
                        </button>
                        <button type="button" wire:click="restaurarCorreo"
                            wire:confirm="¿Volver al texto original de este correo? Se pierde lo que cambiaste."
                            wire:loading.attr="disabled" wire:target="guardarCorreo,restaurarCorreo"
                            class="fp-btn fp-btn-secundario">Restaurar texto original</button>
                        <button type="button" wire:click="cerrar" class="fp-btn fp-btn-fantasma sm:ml-auto">Cancelar</button>
                    </div>
                </form>

                <div class="lg:sticky lg:top-24 lg:col-span-5 lg:self-start">
                    <div class="mb-2 flex items-center justify-between gap-2">
                        <p class="text-sm font-semibold text-fp-sidebar">
                            Vista previa <span class="font-normal text-fp-text-muted">(datos de ejemplo)</span>
                        </p>
                        <span wire:loading wire:target="asunto,cuerpo" class="text-xs text-fp-text-muted">Actualizando…</span>
                    </div>
                    <div class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-sm transition-opacity"
                        wire:loading.class="opacity-70" wire:target="asunto,cuerpo" data-vista-previa-correo>
                        <div class="border-b border-slate-100 bg-fp-page/80 px-4 py-3 text-sm">
                            <p class="text-xs text-fp-text-muted">Asunto</p>
                            <p class="mt-0.5 font-semibold text-fp-sidebar">{{ $previa['asunto'] }}</p>
                        </div>
                        <div class="px-4 py-4" style="font-family: Arial, Helvetica, sans-serif; color: #1f2937; font-size: 14px; line-height: 1.55;">
                            <p class="mb-3">Hola Juan Pérez:</p>
                            <div class="space-y-3">{{ $previa['cuerpo'] }}</div>
                            <p class="mt-4 border-t border-slate-100 pt-3" style="color: #6b7280; font-size: 12px;">Este es un aviso automático de FootwearPoint.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- Lista de correos agrupada por categoría --}}
    <div class="space-y-6">
        @foreach ($this->correos as $grupo => $correos)
            @php($personalizados = collect($correos)->filter(fn ($c) => $c['actual']['editado'])->count())
            <x-panel.seccion :titulo="$grupo">
                <x-slot:acciones>
                    <div class="flex items-center gap-2 text-xs">
                        @if ($personalizados > 0)
                            <x-panel.insignia variante="info" punto>
                                {{ $personalizados }} {{ $personalizados === 1 ? 'personalizado' : 'personalizados' }}
                            </x-panel.insignia>
                        @endif
                        <span class="text-fp-text-muted">{{ count($correos) }} {{ count($correos) === 1 ? 'correo' : 'correos' }}</span>
                    </div>
                </x-slot:acciones>

                <ul class="divide-y divide-slate-100" role="list">
                    @foreach ($correos as $claveCorreo => $correo)
                        @php($editando = $clave === $claveCorreo)
                        @php($editado = (bool) $correo['actual']['editado'])
                        <li wire:key="correo-{{ $claveCorreo }}" data-correo="{{ $claveCorreo }}"
                            @class([
                                'flex flex-col gap-3 px-4 py-4 transition-colors sm:flex-row sm:items-center sm:justify-between sm:px-5',
                                'bg-fp-primary/5 ring-1 ring-inset ring-fp-primary/20' => $editando,
                                'hover:bg-fp-page/70' => ! $editando,
                            ])>
                            <div class="min-w-0 flex-1 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h4 class="text-sm font-semibold text-fp-sidebar">{{ $correo['nombre'] }}</h4>
                                    <x-panel.insignia :variante="$editado ? 'info' : 'neutral'" punto>
                                        {{ $editado ? 'Personalizado' : 'Texto original' }}
                                    </x-panel.insignia>
                                    @if ($editando)
                                        <x-panel.insignia variante="exito" viva>Editando</x-panel.insignia>
                                    @endif
                                </div>
                                <p class="text-sm text-slate-600">{{ $correo['cuando'] }}</p>
                                <p class="truncate text-xs text-fp-text-muted">
                                    <span class="font-medium text-slate-500">Asunto:</span> {{ $correo['actual']['asunto'] }}
                                </p>
                            </div>

                            <div class="flex shrink-0 items-center justify-end">
                                <button type="button" wire:click="editar('{{ $claveCorreo }}')"
                                    wire:loading.attr="disabled" wire:target="editar('{{ $claveCorreo }}')"
                                    @class([
                                        'fp-btn fp-btn-sm',
                                        'fp-btn-contorno' => $editando,
                                        'fp-btn-secundario' => ! $editando,
                                    ])>
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 3.487a2.121 2.121 0 113 3L7.5 18.85 3 20l1.15-4.5L16.862 3.487z" />
                                    </svg>
                                    <span>{{ $editando ? 'Editando' : 'Editar' }}</span>
                                </button>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </x-panel.seccion>
        @endforeach
    </div>
</div>
