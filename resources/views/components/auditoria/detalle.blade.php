@props(['registro'])

@php
    use App\Support\Auditoria\EtiquetasAuditoria;

    $detalle = EtiquetasAuditoria::filasDetalle($registro->datos_previos, $registro->datos_nuevos);
    $tieneJson = ! empty($registro->datos_previos) || ! empty($registro->datos_nuevos);
    $columnas = match ($detalle['modo']) {
        'alta' => ['despues' => 'Después'],
        'baja' => ['antes' => 'Antes'],
        default => ['antes' => 'Antes', 'despues' => 'Después'],
    };
@endphp

<div x-data="{ tecnico: false }" data-detalle-auditoria="{{ $registro->id }}">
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

    @if ($tieneJson)
        <div class="mt-3">
            <button type="button" @click="tecnico = !tecnico"
                class="fp-enlace rounded text-xs font-medium focus:outline-none focus-visible:ring-2 focus-visible:ring-fp-primary/40"
                :aria-expanded="tecnico.toString()">
                <span x-text="tecnico ? 'Ocultar datos técnicos' : 'Ver datos técnicos'">Ver datos técnicos</span>
            </button>

            <div x-show="tecnico" x-cloak class="mt-3 grid gap-3 md:grid-cols-2">
                <div>
                    <p class="mb-1 text-[11px] font-semibold uppercase tracking-wide text-slate-500">Antes</p>
                    <pre class="overflow-x-auto rounded-lg border border-slate-200 bg-white p-3 text-xs text-slate-700">{{ $registro->datos_previos ? json_encode($registro->datos_previos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : '—' }}</pre>
                </div>
                <div>
                    <p class="mb-1 text-[11px] font-semibold uppercase tracking-wide text-slate-500">Después</p>
                    <pre class="overflow-x-auto rounded-lg border border-slate-200 bg-white p-3 text-xs text-slate-700">{{ $registro->datos_nuevos ? json_encode($registro->datos_nuevos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : '—' }}</pre>
                </div>
            </div>
        </div>
    @endif
</div>
