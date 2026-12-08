import 'dart:convert';
import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:footwearpoint/providers/auth_provider.dart';
import 'package:footwearpoint/screens/pedido_detalle_screen.dart';
import 'package:footwearpoint/services/api_service.dart';
import 'package:footwearpoint/services/fotos.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:image_picker/image_picker.dart';
import 'package:provider/provider.dart';

/// Cámara y almacenamiento: el comprobante de transferencia se toma con la
/// cámara o se elige de la galería, y la foto de la cámara se copia a la galería.
/// La cámara y la galería se cambian por dobles: aquí no hay teléfono.

http.Response _json(Object cuerpo, int codigo) => http.Response(
  jsonEncode(cuerpo),
  codigo,
  headers: {'content-type': 'application/json; charset=utf-8'},
);

final _pedido = {
  'id': 5,
  'folio': 'PED-005',
  'tipo': 'revendedor',
  'estado': 'colocado',
  'total': 1600.0,
  'pagado': 0.0,
  'pagado_con_vales': 0.0,
  'saldo': 1600.0,
  'lineas': <Object>[],
  'pagos': <Object>[],
  'transferencia': {
    'banco': 'BBVA',
    'clabe': '012180001234567891',
    'titular': 'Calzados Ramírez',
    'monto': 1600.0,
    'concepto': 'PED-005',
    'aviso': 'El pago cuenta cuando la distribuidora lo confirma.',
  },
};

void main() {
  late List<http.Request> subidas;
  late List<ImageSource> origenes;
  late List<String> copias;

  final abrirOriginal = Fotos.abrir;
  final guardarOriginal = Fotos.guardarEnGaleria;

  setUp(() {
    FlutterSecureStorage.setMockInitialValues(<String, String>{'token_sanctum': '1|token'});
    subidas = [];
    origenes = [];
    copias = [];
    Fotos.abrir = (origen, {ladoMaximo}) async {
      origenes.add(origen);
      return FotoElegida(bytes: const [1, 2, 3], nombre: 'recibo.jpg', deCamara: origen == ImageSource.camera);
    };
    Fotos.guardarEnGaleria = (bytes, nombre) async => copias.add(nombre);
  });

  tearDown(() {
    Fotos.abrir = abrirOriginal;
    Fotos.guardarEnGaleria = guardarOriginal;
  });

  Future<void> abrirPedido(WidgetTester tester) async {
    final cliente = MockClient((peticion) async {
      if (peticion.url.path.endsWith('/comprobante-transferencia')) {
        subidas.add(peticion);
        return _json({'message': 'Comprobante recibido.'}, 200);
      }
      if (peticion.url.path.endsWith('/pedidos/5')) return _json({'data': _pedido}, 200);
      return _json({'message': 'No encontrado.'}, 404);
    });
    await tester.pumpWidget(
      ChangeNotifierProvider(
        create: (_) => AuthProvider(api: ApiService(cliente: cliente)),
        child: const MaterialApp(home: PedidoDetalleScreen(pedidoId: 5)),
      ),
    );
    await tester.pumpAndSettle();
    await tester.ensureVisible(find.text('Subir comprobante'));
    await tester.tap(find.text('Subir comprobante'));
    await tester.pumpAndSettle();
  }

  Future<void> elegir(WidgetTester tester, String opcion) async {
    await tester.tap(find.text(opcion));
    await tester.pumpAndSettle();
  }

  testWidgets('ofrece tomar la foto o elegirla de la galería', (tester) async {
    await abrirPedido(tester);

    expect(find.text('Tomar foto'), findsOneWidget);
    expect(find.text('Elegir de la galería'), findsOneWidget);
  });

  testWidgets('con la cámara sube el comprobante y guarda una copia en la galería', (tester) async {
    await abrirPedido(tester);
    await elegir(tester, 'Tomar foto');

    expect(origenes, [ImageSource.camera]);
    expect(utf8.decode(subidas.single.bodyBytes, allowMalformed: true), contains('name="comprobante"; filename="recibo.jpg"'));
    expect(copias, ['recibo.jpg']);
    expect(find.textContaining('Guardamos una copia en tu galería.'), findsOneWidget);
  });

  testWidgets('de la galería lo sube sin copiarlo otra vez', (tester) async {
    await abrirPedido(tester);
    await elegir(tester, 'Elegir de la galería');

    expect(origenes, [ImageSource.gallery]);
    expect(subidas, hasLength(1));
    expect(copias, isEmpty);
  });

  testWidgets('si niega el permiso de la cámara no sube nada y dice dónde activarlo', (tester) async {
    Fotos.abrir = (origen, {ladoMaximo}) async => throw PlatformException(code: 'camera_access_denied');

    await abrirPedido(tester);
    await elegir(tester, 'Tomar foto');

    expect(subidas, isEmpty);
    expect(find.textContaining('Sin permiso para la cámara'), findsOneWidget);
  });

  testWidgets('si no se puede guardar la copia, el comprobante sí queda subido', (tester) async {
    Fotos.guardarEnGaleria = (bytes, nombre) async => throw Exception('almacenamiento negado');

    await abrirPedido(tester);
    await elegir(tester, 'Tomar foto');

    expect(subidas, hasLength(1));
    expect(find.textContaining('Comprobante recibido'), findsOneWidget);
    expect(find.textContaining('No se pudo guardar la copia'), findsOneWidget);
  });

  test('el manifiesto declara los permisos de cámara y almacenamiento', () {
    final manifiesto = File('android/app/src/main/AndroidManifest.xml').readAsStringSync();

    expect(manifiesto, contains('android.permission.CAMERA'));
    expect(manifiesto, contains('android:name="android.hardware.camera" android:required="false"'));
    expect(manifiesto, contains('android.permission.WRITE_EXTERNAL_STORAGE'));
    expect(manifiesto, contains('android:maxSdkVersion="29"'));
  });
}
