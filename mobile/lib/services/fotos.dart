import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:gal/gal.dart';
import 'package:image_picker/image_picker.dart';

/// Una foto ya leída, lista para subirse.
class FotoElegida {
  const FotoElegida({required this.bytes, required this.nombre, this.deCamara = false});

  final List<int> bytes;
  final String nombre;

  /// Recién tomada con la cámara: solo existe en la caché de la app.
  final bool deCamara;
}

/// Cámara y galería del teléfono. Las pruebas cambian [abrir] y
/// [guardarEnGaleria] para no tocar la cámara ni la galería de verdad.
class Fotos {
  static Future<FotoElegida?> Function(ImageSource origen, {double? ladoMaximo}) abrir = _abrir;
  static Future<void> Function(List<int> bytes, String nombre) guardarEnGaleria = _guardar;

  /// Pregunta cámara o galería y regresa la foto, o null si cancela.
  /// Lanza [PlatformException] si el permiso de la cámara se niega.
  static Future<FotoElegida?> elegir(BuildContext context, {double? ladoMaximo}) async {
    final origen = await showModalBottomSheet<ImageSource>(
      context: context,
      builder: (hoja) => SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            ListTile(
              leading: const Icon(Icons.photo_camera_outlined),
              title: const Text('Tomar foto'),
              onTap: () => Navigator.pop(hoja, ImageSource.camera),
            ),
            ListTile(
              leading: const Icon(Icons.photo_library_outlined),
              title: const Text('Elegir de la galería'),
              onTap: () => Navigator.pop(hoja, ImageSource.gallery),
            ),
          ],
        ),
      ),
    );
    if (origen == null) return null;
    return abrir(origen, ladoMaximo: ladoMaximo);
  }

  /// Texto para quien negó un permiso o no tiene cámara.
  static String mensajeDeError(Object error) {
    final codigo = error is PlatformException ? error.code : '';
    if (codigo == 'camera_access_denied') {
      return 'Sin permiso para la cámara. Actívalo en Ajustes > Apps > Footwear Point > Permisos.';
    }
    if (codigo == 'no_available_camera') return 'Este teléfono no tiene cámara disponible.';
    return 'No se pudo abrir la cámara o la galería.';
  }

  static Future<FotoElegida?> _abrir(ImageSource origen, {double? ladoMaximo}) async {
    // La cámara pide su permiso al abrirse porque CAMERA está en el manifiesto;
    // la galería usa el selector de fotos de Android y no pide ninguno.
    final archivo = await ImagePicker().pickImage(
      source: origen,
      maxWidth: ladoMaximo,
      maxHeight: ladoMaximo,
      imageQuality: 85,
    );
    if (archivo == null) return null;
    return FotoElegida(
      bytes: await archivo.readAsBytes(),
      nombre: archivo.name,
      deCamara: origen == ImageSource.camera,
    );
  }

  /// Copia en el álbum "Footwear Point". En Android 10 o menos gal pide el
  /// permiso de almacenamiento; en 11+ escribe por MediaStore sin pedir nada.
  /// Lanza [GalException] si se niega.
  static Future<void> _guardar(List<int> bytes, String nombre) =>
      Gal.putImageBytes(Uint8List.fromList(bytes), album: 'Footwear Point', name: nombre.split('.').first);
}
