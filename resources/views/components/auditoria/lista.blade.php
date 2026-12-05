@props([
    'registros',
    'areas',
    'acciones',
    'entidades',
    'usuarios',
    // TG-333: el admin general ve sesiones de todas las distribuidoras.
    'conDistribuidora' => false,
    'detalleId' => null,
])

@php
    use App\Support\Auditoria\EtiquetasAuditoria;

    $columnas = $conDistribuidora ? 7 : 6;
@endphp

{{-- TG-267 (U7): filtros y listado compartidos por la auditoría de la distribuidora y la del admin general. --}}
<x-panel.tarjeta titulo="Filtros" class="fp-aparecer mb-5">
    <x-slot:acciones>
        <button type="button" wire:click="limpiarFiltros" wire:loading.attr="disabled" wire:target="limpiarFiltros"
            class="fp-btn fp-btn-sm fp-btn-secundario">
            Limpiar filtros
        </button>
    </x-slot:acciones>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="fp-campo fp-campo-apilado sm:col-span-2">
            <span class="fp-campo-etiqueta">Buscar</span>
            <x-ui.buscador wire:model.live.debounce.300ms="buscar"
                placeholder="Buscar por usuario, acción o IP…" etiqueta="Buscar en la auditoría" />
        </div>

        <x-ui.campo etiqueta="Área" para="lista-filtro-area">
            <x-ui.selector id="lista-filtro-area" wire:model.live="filtro_area" vacio="Todas">
                @foreach ($areas as $area)
                    <option value="{{ $area }}">{{ $area }}</option>
                @endforeach
            </x-ui.selector>
        </x-ui.campo>

        <x-ui.campo etiqueta="Acción" para="lista-filtro-accion">
            <x-ui.selector id="lista-filtro-accion" wire:model.live="filtro_accion" vacio="Todas">
                @foreach ($acciones as $accion)
                    <option value="{{ $accion }}">{{ EtiquetasAuditoria::etiqueta($accion) }}</option>
                @endforeach
            </x-ui.selector>
        </x-ui.campo>

        <x-ui.campo etiqueta="Entidad" para="lista-filtro-entidad">
            <x-ui.selector id="lista-filtro-entidad" wire:model.live="filtro_entidad" vacio="Todas">
                @foreach ($entidades as $entidad)
                    <option value="{{ $entidad }}">{{ EtiquetasAuditoria::entidad($entidad) }}</option>
                @endforeach
            </x-ui.selector>
        </x-ui.campo>

        <x-ui.campo etiqueta="Usuario" para="lista-filtro-usuario">
            <x-ui.selector id="lista-filtro-usuario" wire:model.live="filtro_usuario" vacio="Todos">
                @foreach ($usuarios as $usuario)
                    <option value="{{ $usuario->id }}">{{ $usuario->nombreVisible() ?: $usuario->email }}</option>
                @endforeach
            </x-ui.selector>
        </x-ui.campo>

        <x-ui.campo etiqueta="Desde" para="lista-filtro-desde">
            <x-ui.entrada tipo="date" id="lista-filtro-desde" wire:model.live="filtro_desde" />
        </x-ui.campo>

        <x-ui.campo etiqueta="Hasta" para="lista-filtro-hasta">
            <x-ui.entrada tipo="date" id="lista-filtro-hasta" wire:model.live="filtro_hasta" />
        </x-ui.campo>
    </div>
</x-panel.tarjeta>

<div class="relative fp-tarjeta fp-aparecer overflow-hidden">
    <x-ui.cargando objetivo="buscar,filtro_accion,filtro_area,filtro_desde,filtro_hasta,filtro_entidad,filtro_usuario,limpiarFiltros,toggleDetalle,gotoPage,nextPage,previousPage" />

    {{-- Móvil: tarjetas apiladas --}}
    <div class="divide-y divide-slate-100 md:hidden">
        @forelse ($registros as $row)
            @php
                $area = EtiquetasAuditoria::area($row->accion);
                $abierto = $detalleId === $row->id;
            @endphp
            <article class="p-4" wire:key="aud-movil-{{ $row->id }}">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <x-panel.insignia :variante="EtiquetasAuditoria::varianteArea($area)" punto>{{ $area }}</x-panel.insignia>
                        <h3 class="mt-1.5 text-sm font-semibold text-fp-sidebar">{{ EtiquetasAuditoria::etiqueta($row->accion) }}</h3>
                        <p class="mt-0.5 font-mono text-[11px] text-slate-500">{{ $row->accion }}</p>
                    </div>
                    <div class="shrink-0 text-right tabular-nums">
                        <p class="text-xs font-medium text-slate-700">{{ optional($row->created_at)->format('d/m/Y') ?? '—' }}</p>
                        @if ($row->created_at)
                            <p class="text-[11px] text-fp-text-muted">{{ $row->created_at->format('H:i:s') }}</p>
                        @endif
                    </div>
                </div>

                <dl class="mt-3 grid grid-cols-2 gap-x-3 gap-y-2 text-xs">
                    <div>
                        <dt class="text-fp-text-muted">Usuario</dt>
                        <dd class="font-medium text-slate-800">{{ $row->usuario?->nombreVisible() ?? '—' }}</dd>
                        @if ($row->usuario?->email)
                            <dd class="truncate text-slate-500">{{ $row->usuario->email }}</dd>
                        @endif
                    </div>

                    @if ($conDistribuidora)
                        <div>
                            <dt class="text-fp-text-muted">Distribuidora</dt>
                            <dd class="mt-0.5">
                                @if ($row->distribuidora_id)
                                    <span class="font-medium text-slate-700" data-distribuidora-auditoria>{{ $row->distribuidora?->nombre_comercial ?: $row->distribuidora?->razon_social }}</span>
                                @else
                                    <x-panel.insignia variante="neutral">Plataforma</x-panel.insignia>
                                @endif
                            </dd>
                        </div>
                    @endif

                    <div>
                        <dt class="text-fp-text-muted">Entidad</dt>
                        <dd class="font-medium text-slate-700">
                            {{ EtiquetasAuditoria::entidad($row->entidad_tipo) }}
                            @if ($row->entidad_id)
                                <span class="text-slate-500">#{{ $row->entidad_id }}</span>
                            @endif
                        </dd>
                    </div>

                    <div>
                        <dt class="text-fp-text-muted">IP</dt>
                        <dd class="tabular-nums text-slate-600">{{ $row->ip_origen ?? '—' }}</dd>
                    </div>
                </dl>

                <div class="mt-3 flex justify-end">
                    <button type="button" wire:click="toggleDetalle({{ $row->id }})"
                        class="fp-accion fp-accion-primaria" aria-expanded="{{ $abierto ? 'true' : 'false' }}">
                        {{ $abierto ? 'Ocultar' : 'Detalle' }}
                    </button>
                </div>

                @if ($abierto)
                    <div class="fp-desvanecer mt-3 rounded-xl border border-slate-200/80 bg-fp-page/70 p-3">
                        <x-auditoria.detalle :registro="$row" />
                    </div>
                @endif
            </article>
        @empty
            <x-panel.vacio mensaje="No hay registros de auditoría con estos filtros." icono="M9 12l2 2 4-4M12 3l7 3v6c0 4.5-3 8-7 9-4-1-7-4.5-7-9V6l7-3z" />
        @endforelse
    </div>

    {{-- Escritorio: tabla --}}
    <div class="hidden overflow-x-auto md:block">
        <table class="fp-tabla min-w-full text-sm">
            <thead class="bg-fp-page text-left text-[11px] uppercase tracking-wide text-slate-600">
                <tr>
                    <th class="px-4 py-3 font-medium">Fecha</th>
                    <th class="px-4 py-3 font-medium">Usuario</th>
                    @if ($conDistribuidora)
                        <th class="px-4 py-3 font-medium">Distribuidora</th>
                    @endif
                    <th class="px-4 py-3 font-medium">Acción</th>
                    <th class="px-4 py-3 font-medium">Entidad</th>
                    <th class="px-4 py-3 font-medium">IP</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">Detalle</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($registros as $row)
                    @php
                        $area = EtiquetasAuditoria::area($row->accion);
                        $abierto = $detalleId === $row->id;
                    @endphp
                    <tr class="hover:bg-slate-50/80" wire:key="aud-{{ $row->id }}">
                        <td class="whitespace-nowrap px-4 py-3 tabular-nums">
                            <div class="font-medium text-slate-800">{{ optional($row->created_at)->format('d/m/Y') ?? '—' }}</div>
                            @if ($row->created_at)
                                <div class="text-xs text-fp-text-muted">{{ $row->created_at->format('H:i:s') }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-slate-800">{{ $row->usuario?->nombreVisible() ?? '—' }}</div>
                            @if ($row->usuario?->email)
                                <div class="text-xs text-slate-500">{{ $row->usuario->email }}</div>
                            @endif
                        </td>
                        @if ($conDistribuidora)
                            <td class="px-4 py-3">
                                @if ($row->distribuidora_id)
                                    <span class="text-slate-700" data-distribuidora-auditoria>{{ $row->distribuidora?->nombre_comercial ?: $row->distribuidora?->razon_social }}</span>
                                @else
                                    <x-panel.insignia variante="neutral">Plataforma</x-panel.insignia>
                                @endif
                            </td>
                        @endif
                        <td class="px-4 py-3">
                            <x-panel.insignia :variante="EtiquetasAuditoria::varianteArea($area)" punto>{{ $area }}</x-panel.insignia>
                            <div class="mt-1 font-medium text-fp-sidebar">{{ EtiquetasAuditoria::etiqueta($row->accion) }}</div>
                            <div class="mt-0.5 font-mono text-[11px] text-slate-500">{{ $row->accion }}</div>
                        </td>
                        <td class="px-4 py-3 text-slate-700">
                            {{ EtiquetasAuditoria::entidad($row->entidad_tipo) }}
                            @if ($row->entidad_id)
                                <span class="text-slate-500">#{{ $row->entidad_id }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-xs tabular-nums text-slate-500">{{ $row->ip_origen ?? '—' }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right">
                            <button type="button" wire:click="toggleDetalle({{ $row->id }})"
                                class="fp-accion fp-accion-primaria" aria-expanded="{{ $abierto ? 'true' : 'false' }}">
                                {{ $abierto ? 'Ocultar' : 'Detalle' }}
                            </button>
                        </td>
                    </tr>
                    @if ($abierto)
                        <tr class="fp-desvanecer bg-fp-page/70" wire:key="aud-det-{{ $row->id }}">
                            <td colspan="{{ $columnas }}" class="px-5 py-4">
                                <x-auditoria.detalle :registro="$row" />
                            </td>
                        </tr>
                    @endif
                @empty
                    <x-panel.vacio :colspan="$columnas" mensaje="No hay registros de auditoría con estos filtros." icono="M9 12l2 2 4-4M12 3l7 3v6c0 4.5-3 8-7 9-4-1-7-4.5-7-9V6l7-3z" />
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($registros->hasPages())
        <div class="border-t border-slate-100 px-4 py-3">
            {{ $registros->links() }}
        </div>
    @endif
</div>
