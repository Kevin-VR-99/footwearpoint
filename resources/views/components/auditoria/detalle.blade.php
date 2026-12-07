@props(['registro', 'conDistribuidora' => false])

@php
    use App\Services\Auditoria\RegistrarAuditoriaAction;
    use App\Support\Auditoria\EtiquetasAuditoria;
    use Illuminate\Support\Str;

    $previos = RegistrarAuditoriaAction::limpiar($registro->datos_previos);
    $nuevos = RegistrarAuditoriaAction::limpiar($registro->datos_nuevos);
    $detalle = EtiquetasAuditoria::filasDetalle($previos, $nuevos);
    $tieneJson = ! empty($previos) || ! empty($nuevos);
    $columnas = match ($detalle['modo']) {
        'alta' => ['despues' => 'Después'],
        'baja' => ['antes' => 'Antes'],
        default => ['antes' => 'Antes', 'despues' => 'Después'],
    };
    $rol = EtiquetasAuditoria::rolUsuario($registro);
    $canal = EtiquetasAuditoria::canalSesion($registro);
@endphp

<div x-data="{ tecnico: false }" data-detalle-auditoria="{{ $registro->id }}" class="space-y-4">
    {{-- a. ¿Qué pasó? --}}
    <section class="rounded-xl border border-slate-200/80 bg-white p-3.5">
        <h4 class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">¿Qué pasó?</h4>
        <p class="mt-1 text-sm leading-relaxed text-slate-800">{{ EtiquetasAuditoria::descripcion($registro) }}</p>
    </section>

    {{-- b. Datos del movimiento --}}
    <section class="rounded-xl border border-slate-200/80 bg-white p-3.5">
        <h4 class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Datos del movimiento</h4>
        <dl class="mt-2 grid grid-cols-1 gap-x-4 gap-y-2.5 text-xs sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <dt class="text-fp-text-muted">Usuario y rol</dt>
                <dd class="mt-0.5 font-medium text-slate-800">
                    @if ($registro->usuario)
                        {{ $registro->usuario->nombreVisible() ?: $registro->usuario->email }}
                        @if ($rol !== null)
                            <span class="font-normal text-slate-500">({{ Str::ucfirst($rol) }})</span>
                        @endif
                        @if ($registro->usuario->email)
                            <div class="font-normal text-slate-500">{{ $registro->usuario->email }}</div>
                        @endif
                    @else
                        El sistema (tarea automática)
                    @endif
                </dd>
            </div>

            <div>
                <dt class="text-fp-text-muted">Acción</dt>
                <dd class="mt-0.5 font-medium text-slate-800">
                    {{ EtiquetasAuditoria::etiqueta($registro->accion) }}
                    <div class="font-mono text-[11px] font-normal text-slate-500">{{ $registro->accion }}</div>
                </dd>
            </div>

            <div>
                <dt class="text-fp-text-muted">Sobre qué fue</dt>
                <dd class="mt-0.5 font-medium text-slate-800">
                    {{ EtiquetasAuditoria::entidad($registro->entidad_tipo) }}
                    @if ($registro->entidad_id !== null)
                        <span class="text-slate-500">#{{ $registro->entidad_id }}</span>
                    @endif
                </dd>
            </div>

            <div>
                <dt class="text-fp-text-muted">Distribuidora</dt>
                <dd class="mt-0.5">
                    @if ($registro->distribuidora_id)
                        <span class="font-medium text-slate-800" data-distribuidora-auditoria>{{ $registro->distribuidora?->nombre_comercial ?: ($registro->distribuidora?->razon_social ?: 'Distribuidora #'.$registro->distribuidora_id) }}</span>
                    @else
                        <x-panel.insignia variante="neutral">Plataforma</x-panel.insignia>
                    @endif
                </dd>
            </div>

            <div>
                <dt class="text-fp-text-muted">Fecha</dt>
                <dd class="mt-0.5 font-medium text-slate-800">{{ EtiquetasAuditoria::fechaCompleta($registro->created_at) }}</dd>
            </div>

            <div>
                <dt class="text-fp-text-muted">IP</dt>
                <dd class="mt-0.5 font-medium tabular-nums text-slate-800">{{ filled($registro->ip_origen) ? $registro->ip_origen : 'Sin IP' }}</dd>
            </div>

            @if ($canal !== null)
                <div>
                    <dt class="text-fp-text-muted">Canal</dt>
                    <dd class="mt-0.5 font-medium text-slate-800">{{ $canal }}</dd>
                </div>
            @endif
        </dl>
    </section>

    {{-- c. Cambios realizados (no aplica a sesiones: el canal va arriba) --}}
    @if (! str_starts_with((string) $registro->accion, 'sesion.'))
    <section>
        <h4 class="mb-2 text-[11px] font-semibold uppercase tracking-wide text-slate-500">Cambios realizados</h4>
        @if ($detalle['modo'] === 'ninguno')
            <p class="text-xs text-fp-text-muted">Sin datos adicionales registrados.</p>
        @else
            <div class="overflow-x-auto rounded-xl border border-slate-200/80 bg-white">
                <table class="w-full text-xs sm:text-sm">
                    <thead class="bg-fp-page text-left text-[11px] uppercase tracking-wide text-slate-600">
                        <tr>
                            <th class="px-3.5 py-2.5 font-medium">Campo</th>
                            @foreach ($columnas as $etiquetaColumna)
                                <th class="px-3.5 py-2.5 font-medium">{{ $etiquetaColumna }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($detalle['filas'] as $fila)
                            <tr>
                                <td class="w-44 align-top px-3.5 py-2.5 font-medium text-slate-700">
                                    {{ $fila['campo'] }}
                                </td>
                                @foreach ($columnas as $claveColumna => $etiquetaColumna)
                                    @php
                                        $valor = $fila[$claveColumna];
                                        $esLista = is_array($valor) && $valor !== [];
                                        $esAntes = $claveColumna === 'antes';
                                        $resaltar = $fila['cambio'] && ($esLista || EtiquetasAuditoria::formatearEscalar($valor) !== '—');
                                        $clasesTono = match (true) {
                                            $resaltar && $esAntes => 'bg-fp-danger-soft text-fp-badge-danger-fg line-through',
                                            $resaltar && ! $esAntes => 'bg-fp-badge-success-bg text-fp-badge-success-fg font-medium',
                                            default => 'text-slate-700',
                                        };
                                    @endphp
                                    <td class="align-top px-3.5 py-2.5">
                                        @if ($esLista)
                                            <ul @class([
                                                'space-y-1 text-xs',
                                                'rounded-lg border px-2.5 py-1.5' => $resaltar,
                                                'border-fp-danger/20' => $resaltar && $esAntes,
                                                'border-fp-badge-success-fg/20' => $resaltar && ! $esAntes,
                                                $clasesTono,
                                            ])>
                                                @foreach (EtiquetasAuditoria::aListaSimple($valor) as $item)
                                                    <li>
                                                        @if ($item['etiqueta'] !== null)
                                                            <span class="font-medium">{{ $item['etiqueta'] }}:</span>
                                                        @endif
                                                        <span>{{ $item['valor'] }}</span>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @else
                                            @php($texto = EtiquetasAuditoria::formatearEscalar($valor))
                                            @if ($texto === '—')
                                                <span class="text-fp-text-muted">—</span>
                                            @else
                                                <span @class([
                                                    'inline-block max-w-md whitespace-pre-line break-words',
                                                    'rounded-md px-2 py-0.5' => $resaltar,
                                                    $clasesTono,
                                                ])>{{ $texto }}</span>
                                            @endif
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
    @endif

    {{-- d. ¿Dónde se guarda? y e. ¿De dónde sale la IP? (solo admin general) --}}
    @if ($conDistribuidora)
        <div class="grid gap-3 md:grid-cols-2">
            <section class="rounded-xl border border-slate-200/80 bg-white p-3.5">
                <h4 class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">¿Dónde se guarda?</h4>
                <p class="mt-1 text-xs leading-relaxed text-slate-600">
                    Se guarda en la tabla auditorias de la base de datos, como el registro #{{ $registro->id }}. El antes y el después quedan en formato JSON, en las columnas datos_previos y datos_nuevos. No se guardan contraseñas, tokens ni llaves de Mercado Pago; de la CLABE solo quedan los últimos 4 dígitos.
                </p>
            </section>

            <section class="rounded-xl border border-slate-200/80 bg-white p-3.5">
                <h4 class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">¿De dónde sale la IP?</h4>
                <p class="mt-1 text-xs leading-relaxed text-slate-600">
                    Es la de la petición web, que llega por el proxy de Railway. Las tareas automáticas y los comandos programados no tienen IP.
                </p>
            </section>
        </div>
    @endif

    {{-- f. Ver JSON técnico --}}
    @if ($tieneJson)
        <div>
            <button type="button" @click="tecnico = !tecnico"
                class="fp-enlace rounded text-xs font-medium focus:outline-none focus-visible:ring-2 focus-visible:ring-fp-primary/40"
                :aria-expanded="tecnico.toString()">
                <span x-text="tecnico ? 'Ocultar JSON técnico' : 'Ver JSON técnico'">Ver JSON técnico</span>
            </button>

            <div x-show="tecnico" x-cloak class="mt-3 grid gap-3 md:grid-cols-2">
                <div>
                    <p class="mb-1 text-[11px] font-semibold uppercase tracking-wide text-slate-500">Antes</p>
                    <pre class="overflow-x-auto rounded-lg border border-slate-200 bg-white p-3 text-xs text-slate-700">{{ $previos ? json_encode($previos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : '—' }}</pre>
                </div>
                <div>
                    <p class="mb-1 text-[11px] font-semibold uppercase tracking-wide text-slate-500">Después</p>
                    <pre class="overflow-x-auto rounded-lg border border-slate-200 bg-white p-3 text-xs text-slate-700">{{ $nuevos ? json_encode($nuevos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : '—' }}</pre>
                </div>
            </div>
        </div>
    @endif
</div>
