import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:tunesa_mobile/app.dart';
import 'package:tunesa_mobile/core/providers.dart';
import 'package:tunesa_mobile/core/widgets/brand_logo.dart';
import 'package:tunesa_mobile/features/auth/presentation/login_designs.dart';
import 'package:tunesa_mobile/features/auth/data/auth_repository.dart';
import 'package:tunesa_mobile/features/auth/presentation/auth_controller.dart';

/// Registra el correo con que se pidió ayuda (sin red)
class _FakeAuth extends AuthRepository {
  _FakeAuth(super.api, super.storage);

  String? askedFor;

  @override
  Future<String> requestPasswordHelp(String email) async {
    askedFor = email;
    return 'RR. HH. recibió tu pedido.';
  }
}

Future<void> _pumpApp(WidgetTester tester, Map<String, Object> prefsValues, {List overrides = const []}) async {
  SharedPreferences.setMockInitialValues(prefsValues);
  final prefs = await SharedPreferences.getInstance();
  await tester.pumpWidget(ProviderScope(
    overrides: [sharedPreferencesProvider.overrideWithValue(prefs), ...overrides],
    child: const TunesaApp(),
  ));
  await tester.pumpAndSettle();
}

void main() {
  // Letra real de Android: la de prueba es mucho más ancha y parte los textos en dos líneas
  setUpAll(() async {
    final fonts = '${Platform.environment['FLUTTER_ROOT']}/bin/cache/artifacts/material_fonts';
    final roboto = FontLoader('Roboto');
    for (final name in ['regular', 'medium', 'bold']) {
      roboto.addFont(File('$fonts/roboto-$name.ttf').readAsBytes().then(ByteData.sublistView));
    }
    await roboto.load();
  });

  testWidgets('sin empresa conocida muestra el login directo, sin pedir código de empresa', (tester) async {
    await _pumpApp(tester, {});
    expect(find.text('Ingresar'), findsOneWidget);
    expect(find.text('Código de empresa'), findsNothing);
    expect(find.text('Entrar con otra empresa'), findsNothing);
  });

  testWidgets('con empresa y sin sesión muestra el login con su marca', (tester) async {
    await _pumpApp(tester, {
      'tenant_slug': 'empresa-demo',
      'tenant_branding': '{"slug":"empresa-demo","company_name":"Empresa Demo SAC","primary_color":"#0F766E"}',
    });
    // Solo el acceso: el logo ya identifica a la empresa y el servidor la reconoce por el correo
    expect(find.text('¡Bienvenido!'), findsOneWidget);
    expect(find.text('Ingresar'), findsOneWidget);
    expect(find.text('Empresa Demo SAC'), findsNothing);
    expect(find.text('Entrar con otra empresa'), findsNothing);
  });

  for (final design in LoginDesign.values) {
    testWidgets('el login ${design.name} entra completo, sin deslizar, en cualquier celular', (tester) async {
      tester.view.devicePixelRatio = 1;
      // Barra de estado y botones del sistema, como en un celular real
      tester.view.padding = tester.view.viewPadding = const FakeViewPadding(top: 30, bottom: 48);
      addTearDown(tester.view.reset);
      tester.view.physicalSize = const Size(360, 780);
      await _pumpApp(tester, {
        'tenant_slug': 'x',
        'tenant_branding': '{"slug":"x","company_name":"X","login_design":"${design.name}"}',
      });
      for (final size in const [Size(320, 568), Size(360, 640), Size(360, 740), Size(360, 780), Size(412, 915), Size(430, 932), Size(800, 1280)]) {
        for (final scale in [1.0, 1.15]) {
          tester.view.physicalSize = size;
          tester.platformDispatcher.textScaleFactorTestValue = scale;
          addTearDown(tester.platformDispatcher.clearTextScaleFactorTestValue);
          await tester.pumpAndSettle();
          final reason = '${design.name} $size letra $scale';
          expect(tester.state<ScrollableState>(find.byType(Scrollable).first).position.maxScrollExtent, 0, reason: reason);
          expect(tester.getRect(find.byType(LoginButton)).bottom, lessThanOrEqualTo(size.height - 48), reason: reason);
          expect(tester.getRect(find.byType(BrandLogo)).bottom, lessThan(tester.getRect(find.text('¡Bienvenido!')).top), reason: reason);
          expect(tester.getSize(find.byType(BrandLogo)).height, greaterThan(48), reason: reason);
        }
      }
      // Con el teclado abierto se desliza hasta el botón, sin errores de dibujo
      tester.view.physicalSize = const Size(360, 780);
      tester.view.viewInsets = const FakeViewPadding(bottom: 320);
      await tester.pumpAndSettle();
      await tester.ensureVisible(find.text('Ingresar'));
      expect(tester.takeException(), isNull);
    });
  }

  testWidgets('el login valida el formulario antes de llamar a la API', (tester) async {
    await _pumpApp(tester, {
      'tenant_slug': 'empresa-demo',
      'tenant_branding': '{"slug":"empresa-demo","company_name":"Empresa Demo SAC"}',
    });
    await tester.tap(find.text('Ingresar'));
    await tester.pump();
    expect(find.text('Ingresa un correo válido'), findsOneWidget);
    expect(find.text('Mínimo 6 caracteres'), findsOneWidget);
  });

  testWidgets('el login no expone cambio de empresa ni servidor (la empresa sale del correo)', (tester) async {
    await _pumpApp(tester, {});
    expect(find.textContaining('Otra empresa'), findsNothing);
    expect(find.textContaining('servidor'), findsNothing);
    // El logo es solo imagen: mantenerlo presionado o tocarlo no abre nada
    await tester.longPress(find.byType(OfficialLogo), warnIfMissed: false);
    await tester.tap(find.byType(OfficialLogo), warnIfMissed: false);
    await tester.pump(const Duration(milliseconds: 400));
    expect(find.byType(Dialog), findsNothing);
    expect(find.text('Conectar con tu empresa'), findsNothing);
  });

  testWidgets('el color de marca define el tema', (tester) async {
    await _pumpApp(tester, {
      'tenant_slug': 'empresa-demo',
      'tenant_branding': '{"slug":"empresa-demo","company_name":"X","primary_color":"#0F766E"}',
    });
    final context = tester.element(find.byType(Scaffold).first);
    expect(Theme.of(context).colorScheme.primary, isNot(equals(const Color(0xFF1E40AF))));
  });

  testWidgets('olvidé mi contraseña avisa a RR. HH. con el correo escrito', (tester) async {
    _FakeAuth? fake;
    await _pumpApp(tester, {
      'tenant_slug': 'empresa-demo',
      'tenant_branding': '{"slug":"empresa-demo","company_name":"Empresa Demo SAC"}',
    }, overrides: [
      authRepositoryProvider.overrideWith((ref) => fake = _FakeAuth(ref.watch(apiClientProvider), ref.watch(sessionStorageProvider))),
    ]);
    await tester.enterText(find.widgetWithText(TextFormField, 'Correo'), 'ana@empresa.pe');
    await tester.tap(find.text('¿Olvidaste tu contraseña?'));
    await tester.pumpAndSettle();
    expect(find.text('ana@empresa.pe'), findsWidgets);
    await tester.tap(find.byKey(const Key('password-help-send')));
    await tester.pumpAndSettle();
    expect(fake?.askedFor, 'ana@empresa.pe');
    expect(find.byKey(const Key('password-help-done')), findsOneWidget);
  });

  testWidgets('el login muestra el logo administrado y, sin él, el del kit de marca sin deformarlo', (tester) async {
    tester.view.physicalSize = const Size(320 * 3, 640 * 3); // teléfono angosto
    tester.view.devicePixelRatio = 3;
    addTearDown(tester.view.reset);
    await _pumpApp(tester, {});
    expect(find.byType(BrandLogo), findsOneWidget); // el de Marca y app (plataforma)
    final logo = tester.widget<Image>(find.descendant(of: find.byType(OfficialLogo), matching: find.byType(Image)));
    expect((logo.image as AssetImage).assetName, OfficialLogo.asset);
    expect(logo.fit, BoxFit.contain);
    expect(tester.takeException(), isNull); // sin desbordes
  });
}
