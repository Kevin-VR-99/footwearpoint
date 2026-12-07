<?php

namespace App\Support\Auditoria;

use App\Models\Auditoria;
use App\Models\ClienteDirecto;
use App\Models\Revendedor;
use App\Models\Usuario;
use App\Services\Auditoria\RegistrarAuditoriaAction;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * TG-267 (U7): nombres en español de lo que guarda la auditoría.
 *
 * En la tabla la acción se queda con su nombre interno (por ejemplo
 * "stock.entrada"); aquí se traduce para mostrarla, y se agrupa por área
 * según la primera parte del nombre.
 */
final class EtiquetasAuditoria
{
    public const ETIQUETAS = [
        // Pedidos
        'pedido.cambio_estado'            => 'Cambio de estado de pedido',
        'pedido.pospuesto_por_anticipo'   => 'Pedido pospuesto por falta de anticipo',
        'pedido.no_surtido'               => 'Producto marcado como no surtido',
        'pedido.no_surtido_resuelto'      => 'No surtido resuelto',
        'pedido.reembolso_anticipo'       => 'Reembolso de anticipo registrado',
        // Pagos
        'pago.anticipo'                   => 'Pago de anticipo registrado',
        'pago.saldo_pedido'               => 'Pago de saldo de pedido registrado',
        'pago.total_revendedor'           => 'Pago total de mayorista registrado',
        'pago.venta_directa'              => 'Pago de venta directa registrado',
        'pago.reembolso_anticipo'         => 'Reembolso de anticipo registrado',
        'pago.reembolso_venta'            => 'Reembolso de venta registrado',
        'pago.suscripcion'                => 'Pago de suscripción registrado',
        'pago.mercado_pago.preferencia'   => 'Cobro con Mercado Pago creado',
        'pago.mercado_pago.aplicado'      => 'Pago con Mercado Pago aplicado',
        'pago.mercado_pago.reemplazado'   => 'Cobro con Mercado Pago reemplazado',
        'pago.mercado_pago.vencido'       => 'Cobro con Mercado Pago vencido',
        'mercado_pago.conectado'          => 'Mercado Pago conectado',
        'mercado_pago.desconectado'       => 'Mercado Pago desconectado',
        // Suscripción
        'suscripcion.renovada'            => 'Suscripción renovada',
        'suscripcion.extras_recalculadas' => 'Líneas extra de la suscripción recalculadas',
        'suscripcion.vencida'             => 'Suscripción vencida',
        'suscripcion.tiempos_actualizados' => 'Tiempos de avisos de mensualidad modificados',
        'suscripcion.tiempos_restaurados' => 'Tiempos de avisos de mensualidad restaurados',
        // Correos
        'correo.plantilla_actualizada'    => 'Plantilla de correo modificada',
        'correo.plantilla_restaurada'     => 'Plantilla de correo restaurada',
        // Configuración
        'linea_extra.activada'            => 'Línea activada',
        'linea_extra.desactivada'         => 'Línea desactivada',
        'linea_extra.contratada'          => 'Línea extra contratada',
        'revendedor_extra.contratado'     => 'Revendedor extra contratado',
        'distribuidora.subdominio_actualizado' => 'Subdominio de la tienda actualizado',
        'distribuidora.datos_actualizados' => 'Datos de la distribuidora modificados',
        'distribuidora.admin_actualizado' => 'Administrador de la distribuidora modificado',
        'datos_bancarios.actualizados'    => 'Datos bancarios modificados',
        'datos_bancarios.disponibilidad'  => 'Disponibilidad de transferencias cambiada',
        // TG-334: admin general
        'distribuidora.creada'            => 'Distribuidora dada de alta',
        'distribuidora.aprobada'          => 'Distribuidora aprobada',
        'distribuidora.rechazada'         => 'Distribuidora rechazada',
        'distribuidora.suspendida'        => 'Distribuidora suspendida',
        'distribuidora.suspendida_falta_pago' => 'Distribuidora suspendida por falta de pago',
        'distribuidora.reactivada'        => 'Distribuidora reactivada',
        'distribuidora.reactivada_por_pago' => 'Distribuidora reactivada por pago',
        'distribuidora.baja_registrada'   => 'Baja de la distribuidora registrada',
        'distribuidora.borrada_definitivamente' => 'Distribuidora borrada definitivamente',
        'distribuidora.marketplace_visibilidad' => 'Visibilidad en el marketplace cambiada',
        'distribuidora.categorias_directorio' => 'Categorías del directorio de la distribuidora cambiadas',
        'suscripcion.asignada'            => 'Suscripción asignada',
        'plan.creado'                     => 'Plan creado',
        'plan.actualizado'                => 'Plan modificado',
        'plan.activado'                   => 'Plan activado',
        'plan.desactivado'                => 'Plan desactivado',
        'categoria_directorio.creada'     => 'Categoría del directorio creada',
        'categoria_directorio.actualizada' => 'Categoría del directorio modificada',
        'categoria_directorio.activada'   => 'Categoría del directorio activada',
        'categoria_directorio.desactivada' => 'Categoría del directorio desactivada',
        // TG-334: distribuidora
        'distribuidora.perfil_actualizado' => 'Perfil de la distribuidora modificado',
        'cliente_directo.creado'          => 'Cliente directo dado de alta',
        'cliente_directo.actualizado'     => 'Cliente directo modificado',
        'cliente_directo.telefono_depurado' => 'Teléfono de cliente directo depurado',
        'cliente_directo.eliminado_definitivamente' => 'Cliente directo eliminado definitivamente',
        'cliente_mayorista.creado'        => 'Cliente mayorista dado de alta',
        'cliente_mayorista.actualizado'   => 'Cliente mayorista modificado',
        'clientes.importados'             => 'Clientes importados',
        'revendedor.eliminado_definitivamente' => 'Mayorista eliminado definitivamente',
        'configuracion.actualizada'       => 'Configuración general modificada',
        'ciclo.configuracion_creada'      => 'Configuración de ciclo creada',
        'ciclo.configuracion_actualizada' => 'Configuración de ciclo modificada',
        'ciclo.configuracion_eliminada'   => 'Configuración de ciclo eliminada',
        'oferta.descuento_linea'          => 'Descuento de mayoreo por línea cambiado',
        'oferta.descuento_mayorista'      => 'Descuento general de mayoreo cambiado',
        // Sesiones (TG-333)
        'sesion.inicio_panel'             => 'Inicio de sesión (panel)',
        'sesion.inicio_recordado'         => 'Inicio de sesión (recordado)',
        'sesion.cierre_panel'             => 'Cierre de sesión (panel)',
        'sesion.inicio_app'               => 'Inicio de sesión (app)',
        'sesion.cierre_app'               => 'Cierre de sesión (app)',
        // Personal (TG-336)
        'personal.creado'                 => 'Personal dado de alta',
        'personal.actualizado'            => 'Datos del personal modificados',
        'personal.correo_solicitado'      => 'Cambio de correo del personal solicitado',
        'personal.correo_cambiado'        => 'Correo del personal cambiado',
        'personal.rol_cambiado'           => 'Rol del personal cambiado',
        'personal.desactivado'            => 'Cuenta de personal desactivada',
        'personal.reactivado'             => 'Cuenta de personal reactivada',
        'personal.borrado'                => 'Cuenta de personal borrada',
        'empleado.permisos_actualizados'  => 'Permisos de empleado modificados',
        'empleado.actualizado'            => 'Datos de empleado modificados',
        'empleado.eliminado_definitivamente' => 'Empleado eliminado definitivamente',
        'acceso.baja'                     => 'Acceso dado de baja',
        'acceso.reactivado'               => 'Acceso reactivado',
        'perfil.correo_cambiado'          => 'Correo de perfil cambiado',
        'perfil.telefono_cambiado'        => 'Teléfono de perfil cambiado',
        // Seguridad
        'password.enlace_restablecimiento' => 'Enlace para restablecer contraseña enviado',
        'password.temporal_generada'      => 'Contraseña temporal generada',
        // Stock, inventario, caja y mostrador
        'stock.entrada'                   => 'Entrada de stock',
        'stock.ajuste'                    => 'Ajuste de stock',
        'stock.importacion'               => 'Importación de stock',
        'stock.minimo'                    => 'Stock mínimo modificado',
        'inventario.conteo_iniciado'      => 'Conteo de inventario iniciado',
        'inventario.conteo_aplicado'      => 'Conteo de inventario aplicado',
        'inventario.conteo_cancelado'     => 'Conteo de inventario cancelado',
        'caja.abierta'                    => 'Caja abierta',
        'caja.ingreso'                    => 'Ingreso en caja',
        'caja.retiro'                     => 'Retiro de caja',
        'caja.cerrada'                    => 'Caja cerrada',
        'venta_mostrador.registrada'      => 'Venta de mostrador',
        'venta_mostrador.anulada'         => 'Venta de mostrador anulada',
        // Cambios, vales y cobranza
        'cambio.solicitado'               => 'Solicitud de cambio registrada',
        'cambio.estado_cambiado'          => 'Estado de solicitud de cambio actualizado',
        'vale.emitido'                    => 'Vale emitido',
        'cobro.recordatorio'              => 'Recordatorio de cobro enviado',
        // Reembolsos automáticos en Mercado Pago
        'mercado_pago.reembolso_solicitado' => 'Reembolso en Mercado Pago solicitado',
        'mercado_pago.reembolso_aprobado'  => 'Reembolso en Mercado Pago aprobado',
        'mercado_pago.reembolso_fallido'   => 'Reembolso en Mercado Pago fallido',
        'mercado_pago.reembolso_reintentado' => 'Reembolso en Mercado Pago reintentado',
        // Precios de la distribuidora
        'oferta.precio_mayorista_actualizado' => 'Precio de mayoreo cambiado',
        'oferta.precio_mayorista_restablecido' => 'Precio de mayoreo restablecido',
        'oferta.producto_ocultado'        => 'Producto ocultado',
        'oferta.producto_mostrado'        => 'Producto vuelto a mostrar',
        // Catálogo
        'catalogo.linea.creada'           => 'Línea creada',
        'catalogo.linea.actualizada'      => 'Línea modificada',
        'catalogo.linea.eliminada'        => 'Línea eliminada',
        'catalogo.marca.creada'           => 'Marca creada',
        'catalogo.marca.actualizada'      => 'Marca modificada',
        'catalogo.marca.eliminada'        => 'Marca eliminada',
        'catalogo.temporada.creada'       => 'Temporada creada',
        'catalogo.temporada.actualizada'  => 'Temporada modificada',
        'catalogo.temporada.eliminada'    => 'Temporada eliminada',
        'catalogo.temporada_global.creada' => 'Temporada global creada',
        'catalogo.temporada.creada_automaticamente' => 'Temporada creada automáticamente',
        'catalogo.categoria.creada'       => 'Categoría creada',
        'catalogo.categoria.actualizada'  => 'Categoría modificada',
        'catalogo.color.creado'           => 'Color creado',
        'catalogo.color.actualizado'      => 'Color modificado',
        'catalogo.color.eliminado'        => 'Color eliminado',
        'catalogo.producto.creado'        => 'Producto creado',
        'catalogo.producto.actualizado'   => 'Producto modificado',
        'catalogo.producto.eliminado'     => 'Producto eliminado',
        'catalogo.publicacion.creada'     => 'Producto publicado en temporada',
        'catalogo.publicacion.actualizada' => 'Publicación modificada (precio o estado)',
        'catalogo.variante.creada'        => 'Variante creada',
        'catalogo.variante.actualizada'   => 'Variante modificada',
        'catalogo.disponibilidad.creada'  => 'Disponibilidad de variante registrada',
        'catalogo.disponibilidad.actualizada' => 'Disponibilidad de variante cambiada',
        'catalogo.imagen.agregada'        => 'Imagen de producto agregada',
        'catalogo.imagen.principal'       => 'Imagen principal cambiada',
        'catalogo.imagen.eliminada'       => 'Imagen de producto eliminada',
        'importacion_catalogo.cargada'    => 'Catálogo para importar subido',
        'importacion_catalogo.eliminada'  => 'Catálogo para importar eliminado',
        'importacion_catalogo.procesada'  => 'Catálogo leído por la IA',
        'importacion_catalogo.relleno_en_lote' => 'Campo completado en lote',
        'importacion_catalogo.colores_asignados' => 'Colores del catálogo asignados',
        'importacion_catalogo.aprobada'   => 'Importación de catálogo aprobada',
        // Mantenimiento. TG-274 quito el registro de uso y con el este
        // comando, pero la etiqueta se queda: en produccion hay filas de
        // auditoria con esta accion, y sin ella se verian como 'actividad.
        // limpieza' en crudo hasta que la purga de 12 meses se las lleve.
        'actividad.limpieza'              => 'Limpieza de registros de actividad',
    ];

    /** Primera parte del nombre de la acción => área. */
    public const AREAS = [
        'pedido'               => 'Pedidos',
        'pago'                 => 'Pagos',
        'mercado_pago'         => 'Pagos',
        'suscripcion'          => 'Suscripción',
        'correo'               => 'Correos',
        'stock'                => 'Stock',
        'inventario'           => 'Inventario',
        'caja'                 => 'Caja',
        'venta_mostrador'      => 'Ventas de mostrador',
        'cambio'               => 'Cambios',
        'vale'                 => 'Vales',
        'cobro'                => 'Cobranza',
        'oferta'               => 'Precios',
        'catalogo'             => 'Catálogo',
        'importacion_catalogo' => 'Catálogo',
        'password'             => 'Seguridad',
        'sesion'               => 'Sesiones',
        'personal'             => 'Personal',
        'empleado'             => 'Personal',
        'acceso'               => 'Personal',
        'perfil'               => 'Personal',
        'linea_extra'          => 'Configuración',
        'revendedor_extra'     => 'Suscripción',
        'distribuidora'        => 'Configuración',
        'configuracion'        => 'Configuración',
        'datos_bancarios'      => 'Configuración',
        'ciclo'                => 'Configuración',
        'plan'                 => 'Planes',
        'categoria_directorio' => 'Directorio',
        'cliente_directo'      => 'Clientes',
        'cliente_mayorista'    => 'Clientes',
        'clientes'             => 'Clientes',
        'revendedor'           => 'Clientes',
        'actividad'            => 'Actividad',
    ];

    public const ENTIDADES = [
        'actividad'                       => 'Actividad',
        'ajustes_plataforma'              => 'Ajustes de plataforma',
        'caja_sesion'                     => 'Sesión de caja',
        'campana'                         => 'Campaña',
        'categoria_directorio'            => 'Categoría del directorio',
        'categoria_producto'              => 'Categoría de producto',
        'cliente_directo'                 => 'Cliente directo',
        'color'                           => 'Color',
        'configuracion_ciclo'             => 'Configuración de ciclo',
        'configuracion_distribuidora'     => 'Configuración de distribuidora',
        'conteo_inventario'               => 'Conteo de inventario',
        'disponibilidad_variante_campana' => 'Disponibilidad de variante',
        'distribuidora'                   => 'Distribuidora',
        'distribuidora_linea'             => 'Línea de distribuidora',
        'distribuidora_staff'             => 'Personal de distribuidora',
        'importacion_catalogo'            => 'Importación de catálogo',
        'linea'                           => 'Línea',
        'marca'                           => 'Marca',
        'pago'                            => 'Pago',
        'pedido'                          => 'Pedido',
        'pedido_detalle'                  => 'Detalle de pedido',
        'plan_suscripcion'                => 'Plan de suscripción',
        'plantilla_correo'                => 'Plantilla de correo',
        'producto'                        => 'Producto',
        'producto_campana'                => 'Publicación de producto',
        'producto_imagen'                 => 'Imagen de producto',
        'reembolso_mercado_pago'          => 'Reembolso de Mercado Pago',
        'revendedor'                      => 'Mayorista',
        'revendedor_distribuidora'        => 'Afiliación de mayorista',
        'solicitud_cambio'                => 'Solicitud de cambio',
        'stock_local'                     => 'Stock local',
        'suscripcion'                     => 'Suscripción',
        'temporada'                       => 'Temporada',
        'usuario'                         => 'Usuario',
        'vale'                            => 'Vale',
        'variante'                        => 'Variante',
        'venta_directa'                   => 'Venta de mostrador',
    ];

    private const CAMPOS = [
        'acepta_transferencias'        => 'Acepta transferencias',
        'asunto'                       => 'Asunto',
        'borrada_en'                   => 'Borrada el',
        'borrada_por'                  => 'Borrada por',
        'cantidad_disponible'          => 'Cantidad disponible',
        'clave'                        => 'Plantilla',
        'codigo_hex'                   => 'Color hexadecimal',
        'conteos'                      => 'Totales al borrar',
        'cuerpo'                       => 'Texto del correo',
        'dias_gracia'                  => 'Días de gracia',
        'distribuidora_id'             => 'Distribuidora',
        'fecha_fin'                    => 'Fecha de vencimiento',
        'fecha_inicio'                 => 'Fecha de inicio',
        'fecha_pago'                   => 'Fecha de pago',
        'finos'                        => 'Permisos específicos',
        'ip_origen'                    => 'IP de origen',
        'lineas_extra_contratadas'     => 'Líneas extra contratadas',
        'lineas_incluidas'             => 'Líneas incluidas',
        'metodo_pago'                  => 'Método de pago',
        'modulo'                       => 'Módulos',
        'nombre_comercial'             => 'Nombre comercial',
        'pedido_id'                    => 'Pedido',
        'plan_id'                      => 'Plan',
        'precio_base_mensual'          => 'Precio base mensual',
        'precio_linea_extra'           => 'Precio de línea extra',
        'precio_mayorista'             => 'Precio mayorista',
        'precio_publico'               => 'Precio público',
        'precio_revendedor_extra'      => 'Precio de revendedor extra',
        'primer_aviso'                 => 'Primer aviso',
        'producto_campana_id'          => 'Publicación',
        'producto_id'                  => 'Producto',
        'razon_social'                 => 'Razón social',
        'renovacion_automatica'        => 'Renovación automática',
        'baja_solicitada_at'           => 'Baja solicitada el',
        'revendedores_extra_contratados' => 'Revendedores extra contratados',
        'revendedores_incluidos'       => 'Revendedores incluidos',
        'segundo_aviso'                => 'Segundo aviso',
        'stock_minimo'                 => 'Stock mínimo',
        'sucursal_id'                  => 'Sucursal',
        'suscripcion_id'               => 'Suscripción',
        'telefono'                     => 'Teléfono',
        'usuario_id'                   => 'Usuario',
        'variante_id'                  => 'Variante',
        'visible_marketplace'          => 'Visible en marketplace',
    ];

    public static function etiqueta(string $accion): string
    {
        return self::ETIQUETAS[$accion] ?? Str::ucfirst(str_replace(['.', '_'], ' ', $accion));
    }

    public static function area(string $accion): string
    {
        return self::AREAS[Str::before($accion, '.')] ?? 'Otros';
    }

    public static function varianteArea(string $area): string
    {
        return match ($area) {
            'Pedidos', 'Ventas de mostrador', 'Cambios', 'Correos' => 'info',
            'Pagos', 'Suscripción', 'Planes', 'Vales' => 'exito',
            'Stock', 'Inventario', 'Caja', 'Precios', 'Cobranza' => 'aviso',
            'Seguridad', 'Sesiones' => 'peligro',
            default => 'neutral',
        };
    }

    public static function entidad(?string $entidadTipo): string
    {
        if ($entidadTipo === null || $entidadTipo === '') {
            return '—';
        }

        return self::ENTIDADES[$entidadTipo] ?? Str::ucfirst(str_replace('_', ' ', $entidadTipo));
    }

    public static function nombreCampo(string $clave): string
    {
        return self::CAMPOS[$clave] ?? Str::ucfirst(str_replace('_', ' ', $clave));
    }

    public static function formatearEscalar(mixed $valor): string
    {
        if ($valor === null || $valor === '' || $valor === []) {
            return '—';
        }

        if (is_bool($valor)) {
            return $valor ? 'Sí' : 'No';
        }

        if (is_int($valor) || is_float($valor)) {
            return (string) $valor;
        }

        $texto = (string) $valor;

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $texto)) {
            try {
                return Carbon::createFromFormat('Y-m-d', $texto)->format('d/m/Y');
            } catch (Throwable) {
                return $texto;
            }
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}/', $texto)) {
            try {
                return Carbon::parse($texto)->timezone(config('app.timezone'))->format('d/m/Y H:i');
            } catch (Throwable) {
                return $texto;
            }
        }

        return $texto;
    }

    /** @return list<array{etiqueta: ?string, valor: string}> */
    public static function aListaSimple(array $arreglo): array
    {
        $items = [];
        $esLista = array_is_list($arreglo);

        foreach ($arreglo as $clave => $valor) {
            if (is_array($valor)) {
                $partes = [];
                foreach (self::aListaSimple($valor) as $sub) {
                    $partes[] = $sub['etiqueta'] !== null ? $sub['etiqueta'].': '.$sub['valor'] : $sub['valor'];
                }
                $texto = $partes !== [] ? implode(' · ', $partes) : '—';
            } else {
                $texto = self::formatearEscalar($valor);
            }

            $items[] = [
                'etiqueta' => $esLista ? null : self::nombreCampo((string) $clave),
                'valor'    => $texto,
            ];
        }

        return $items;
    }

    /**
     * Arma filas Campo / Antes / Después para la vista legible del detalle.
     *
     * @return array{modo: 'ninguno'|'alta'|'baja'|'cambio', filas: list<array{campo: string, antes: mixed, despues: mixed, cambio: bool}>}
     */
    public static function filasDetalle(?array $previos, ?array $nuevos): array
    {
        $previos = $previos ?? [];
        $nuevos = $nuevos ?? [];

        if ($previos === [] && $nuevos === []) {
            return ['modo' => 'ninguno', 'filas' => []];
        }

        $modo = match (true) {
            $previos === [] => 'alta',
            $nuevos === []  => 'baja',
            default         => 'cambio',
        };

        $claves = array_values(array_unique(array_merge(array_keys($previos), array_keys($nuevos))));
        $filas = [];

        foreach ($claves as $clave) {
            $antes = array_key_exists($clave, $previos) ? $previos[$clave] : null;
            $despues = array_key_exists($clave, $nuevos) ? $nuevos[$clave] : null;

            $filas[] = [
                'campo'   => self::nombreCampo((string) $clave),
                'antes'   => $antes,
                'despues' => $despues,
                'cambio'  => $modo === 'cambio' ? $antes !== $despues : true,
            ];
        }

        return ['modo' => $modo, 'filas' => $filas];
    }

    /** Las primeras partes de nombre que caen en un área. */
    public static function prefijosDe(string $area): array
    {
        return array_keys(array_filter(self::AREAS, fn ($nombre) => $nombre === $area));
    }

    /** Áreas de las acciones dadas, sin repetir y en orden. */
    public static function areasDe(Collection $acciones): Collection
    {
        return $acciones->map(fn ($accion) => self::area($accion))->unique()->sort()->values();
    }

    public static function fechaCorta(mixed $fecha): string
    {
        $cdmx = self::aCdmx($fecha);

        return $cdmx !== null ? $cdmx->isoFormat('DD/MM/YYYY h:mm a') : '—';
    }

    public static function fechaCompleta(mixed $fecha): string
    {
        $cdmx = self::aCdmx($fecha);

        if ($cdmx === null) {
            return '—';
        }

        $articulo = $cdmx->format('g') === '1' ? 'a la' : 'a las';

        return $cdmx->isoFormat('dddd D [de] MMMM [de] YYYY').' '.$articulo.' '.$cdmx->isoFormat('h:mm a').' (hora CDMX)';
    }

    public static function rolUsuario(Auditoria $auditoria): ?string
    {
        if ($auditoria->usuario_id === null) {
            return null;
        }

        $roles = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_has_roles.model_type', (new Usuario)->getMorphClass())
            ->where('model_has_roles.model_id', $auditoria->usuario_id)
            ->get(['roles.name', 'model_has_roles.team_id']);

        $rol = $auditoria->distribuidora_id !== null
            ? $roles->firstWhere('team_id', (int) $auditoria->distribuidora_id)?->name
            : null;

        $rol ??= $roles->firstWhere('team_id', 0)?->name ?? $roles->first()?->name;

        if ($rol !== null) {
            return match ($rol) {
                'admin_general' => 'admin general',
                'admin_distribuidora' => 'admin de distribuidora',
                'empleado' => 'empleado',
                default => str_replace('_', ' ', $rol),
            };
        }

        $contacto = $auditoria->usuario?->contacto();

        return match (true) {
            $contacto instanceof Revendedor => 'mayorista',
            $contacto instanceof ClienteDirecto => 'cliente directo',
            default => null,
        };
    }

    public static function canalSesion(Auditoria $auditoria): ?string
    {
        if (! str_starts_with((string) $auditoria->accion, 'sesion.')) {
            return null;
        }

        $canal = RegistrarAuditoriaAction::limpiar($auditoria->datos_nuevos)['canal'] ?? null;

        if (! is_string($canal) || $canal === '') {
            return null;
        }

        return match ($canal) {
            'panel' => 'Panel web',
            'app' => 'App móvil',
            default => $canal,
        };
    }

    public static function jsonCompleto(Auditoria $auditoria): string
    {
        $usuario = null;
        if ($auditoria->usuario !== null) {
            $usuario = [
                'id' => $auditoria->usuario->id,
                'nombre' => $auditoria->usuario->nombreVisible() ?: null,
                'correo' => $auditoria->usuario->email,
                'rol' => self::rolUsuario($auditoria),
            ];
        }

        $distribuidora = null;
        if ($auditoria->distribuidora_id !== null) {
            $distribuidora = [
                'id' => (int) $auditoria->distribuidora_id,
                'nombre' => $auditoria->distribuidora?->nombre_comercial
                    ?: ($auditoria->distribuidora?->razon_social ?: null),
            ];
        }

        $fecha = $auditoria->created_at !== null
            ? $auditoria->created_at->copy()->timezone('America/Mexico_City')->format('Y-m-d H:i:s')
            : null;

        $payload = [
            'id' => $auditoria->id,
            'fecha' => $fecha,
            'zona_horaria' => 'America/Mexico_City',
            'usuario' => $usuario,
            'distribuidora' => $distribuidora,
            'accion' => $auditoria->accion,
            'accion_etiqueta' => self::etiqueta($auditoria->accion),
            'entidad' => [
                'tipo' => $auditoria->entidad_tipo,
                'id' => $auditoria->entidad_id,
            ],
            'ip_origen' => filled($auditoria->ip_origen) ? $auditoria->ip_origen : null,
            'datos_previos' => RegistrarAuditoriaAction::limpiar($auditoria->datos_previos),
            'datos_nuevos' => RegistrarAuditoriaAction::limpiar($auditoria->datos_nuevos),
        ];

        return json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public static function descripcion(Auditoria $auditoria): string
    {
        if ($auditoria->usuario === null) {
            $actor = 'El sistema (tarea automática)';
        } else {
            $nombre = $auditoria->usuario->nombreVisible() ?: ($auditoria->usuario->email ?: 'Usuario #'.$auditoria->usuario_id);
            $rol = self::rolUsuario($auditoria);
            $actor = $rol !== null ? "{$nombre} ({$rol})" : $nombre;
        }

        $previos = RegistrarAuditoriaAction::limpiar($auditoria->datos_previos);
        $nuevos = RegistrarAuditoriaAction::limpiar($auditoria->datos_nuevos);
        $detalle = self::filasDetalle($previos, $nuevos);

        $accion = $auditoria->accion;
        $esSesion = str_starts_with($accion, 'sesion.');
        $esCreacion = (bool) preg_match('/(?:^|[._])(cread[oa]|creada_automaticamente|agregad[oa])$/', $accion);
        $esEliminacion = (bool) preg_match('/(?:^|[._])(eliminad[oa](?:_definitivamente)?|borrad[oa](?:_definitivamente)?)$/', $accion);
        $esEdicion = ! $esSesion && ! $esCreacion && ! $esEliminacion
            && (bool) preg_match('/(?:^|[._])(actualizad[oa]s?|modificad[oa]|cambiado)$/', $accion);

        $objeto = self::objetoEntidad($auditoria, $previos ?? [], $nuevos ?? []);

        if ($esSesion) {
            $accionTexto = match ($accion) {
                'sesion.inicio_panel' => 'inició sesión en el panel',
                'sesion.inicio_recordado' => 'inició sesión en el panel (recordado)',
                'sesion.cierre_panel' => 'cerró sesión en el panel',
                'sesion.inicio_app' => 'inició sesión en la app',
                'sesion.cierre_app' => 'cerró sesión en la app',
                default => 'registró «'.self::etiqueta($accion).'»',
            };
        } else {
            $accionTexto = match (true) {
                $esCreacion && $objeto !== '' => "creó {$objeto}",
                $esEliminacion && $objeto !== '' => "eliminó {$objeto}",
                $esEdicion && $objeto !== '' => "editó {$objeto}",
                $objeto !== '' => 'registró «'.self::etiqueta($accion)."» sobre {$objeto}",
                default => 'registró «'.self::etiqueta($accion).'»',
            };
        }

        $fechaTexto = $auditoria->created_at !== null
            ? 'el '.self::fechaCompleta($auditoria->created_at)
            : 'en fecha no registrada';

        $ipTexto = filled($auditoria->ip_origen)
            ? 'desde la IP '.$auditoria->ip_origen
            : 'sin IP (proceso interno)';

        $texto = "{$actor} {$accionTexto} {$fechaTexto}, {$ipTexto}.";

        if (! $esCreacion && ! $esEliminacion && $detalle['modo'] === 'cambio') {
            $cambiados = array_values(array_map(
                fn (array $fila) => $fila['campo'],
                array_filter($detalle['filas'], fn (array $fila) => $fila['cambio'])
            ));

            $total = count($cambiados);

            if ($total > 0) {
                $lista = $total === 1
                    ? $cambiados[0]
                    : implode(', ', array_slice($cambiados, 0, -1)).' y '.$cambiados[$total - 1];
                $palabra = $total === 1 ? 'campo' : 'campos';
                $texto .= " Cambió {$total} {$palabra}: {$lista}.";
            }
        }

        return $texto;
    }

    private static function aCdmx(mixed $fecha): ?CarbonInterface
    {
        if ($fecha === null || $fecha === '') {
            return null;
        }

        try {
            $carbon = $fecha instanceof CarbonInterface ? $fecha->copy() : Carbon::parse($fecha);

            return $carbon->timezone('America/Mexico_City')->locale('es');
        } catch (Throwable) {
            return null;
        }
    }

    private static function objetoEntidad(Auditoria $auditoria, array $previos, array $nuevos): string
    {
        if ($auditoria->entidad_tipo === null || $auditoria->entidad_tipo === '') {
            return '';
        }

        $nombreEntidad = mb_strtolower(self::entidad($auditoria->entidad_tipo));
        $partes = [self::articuloEntidad($auditoria->entidad_tipo).' '.$nombreEntidad];

        $referencia = null;
        if ($auditoria->entidad_tipo === 'plantilla_correo') {
            $clave = $nuevos['clave'] ?? $previos['clave'] ?? null;
            if (is_string($clave) && $clave !== '') {
                $referencia = config("correos.plantillas.{$clave}.nombre") ?? Str::ucfirst(str_replace('_', ' ', $clave));
            }
        } else {
            $candidato = $nuevos['nombre_comercial'] ?? $nuevos['nombre'] ?? $previos['nombre_comercial'] ?? $previos['nombre'] ?? null;
            if (is_string($candidato) && trim($candidato) !== '') {
                $referencia = trim($candidato);
            }
        }

        if ($referencia !== null) {
            $partes[] = "«{$referencia}»";
        }

        if ($auditoria->entidad_id !== null) {
            $partes[] = '#'.$auditoria->entidad_id;
        }

        return implode(' ', $partes);
    }

    private static function articuloEntidad(string $entidadTipo): string
    {
        if ($entidadTipo === 'ajustes_plataforma') {
            return 'los';
        }

        $femeninos = [
            'actividad',
            'caja_sesion',
            'campana',
            'categoria_directorio',
            'categoria_producto',
            'configuracion_ciclo',
            'configuracion_distribuidora',
            'disponibilidad_variante_campana',
            'distribuidora',
            'distribuidora_linea',
            'importacion_catalogo',
            'linea',
            'marca',
            'plantilla_correo',
            'producto_campana',
            'producto_imagen',
            'revendedor_distribuidora',
            'solicitud_cambio',
            'suscripcion',
            'temporada',
            'variante',
            'venta_directa',
        ];

        return in_array($entidadTipo, $femeninos, true) ? 'la' : 'el';
    }
}
