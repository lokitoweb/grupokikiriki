import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:tunesa_mobile/core/config/app_config.dart';
import 'package:tunesa_mobile/core/providers.dart';
import 'package:tunesa_mobile/core/theme/app_theme.dart';
import 'package:tunesa_mobile/features/auth/presentation/login_designs.dart';

void main() {
  test('modo noche: fondo carbón, tarjetas elevadas y texto secundario legible', () {
    final t = AppTheme.dark();
    expect(t.scaffoldBackgroundColor, AppTheme.nightBackground);
    expect(t.cardTheme.color, AppTheme.nightCard);
    expect(t.colorScheme.onSurfaceVariant, AppTheme.nightTextMuted);
    // El texto secundario cumple AA (4.5:1) sobre las tarjetas
    final l1 = AppTheme.nightTextMuted.computeLuminance(), l2 = AppTheme.nightCard.computeLuminance();
    expect((l1 + 0.05) / (l2 + 0.05), greaterThan(4.5));
  });

  test('el login usa su propio color y el diseño clásico de la app el primario', () {
    const branding = BrandingConfig(primaryColor: '#3C729E', loginColor: '#AA0000', appDesign: 'clasico');
    expect(loginTheme(branding, LoginDesign.brasa).colorScheme.primary, const Color(0xFFAA0000));
    expect(AppTheme.fromBranding(branding, Brightness.light).colorScheme.primary, const Color(0xFF3C729E));
    expect(loginTheme(const BrandingConfig(), LoginDesign.of('otro')).colorScheme.secondary, AppTheme.defaultGold);
  });

  testWidgets('los seis diseños del login entran en un celular chico y con letra grande', (tester) async {
    tester.view.physicalSize = const Size(320, 568);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.reset);
    SharedPreferences.setMockInitialValues({});
    final prefs = await SharedPreferences.getInstance();
    for (final design in LoginDesign.values) {
      await tester.pumpWidget(ProviderScope(
        overrides: [sharedPreferencesProvider.overrideWithValue(prefs)],
        child: MaterialApp(
          theme: loginTheme(const BrandingConfig(), design),
          home: MediaQuery.withClampedTextScaling(
            minScaleFactor: 1.6,
            child: LoginLayout(
              design: design,
              red: AppTheme.defaultLogin,
              form: LoginButton(design: design, loading: false, onPressed: () {}),
            ),
          ),
        ),
      ));
      await tester.pump(const Duration(seconds: 1));
      expect(tester.takeException(), isNull, reason: design.name);
      expect(find.text('Ingresar'), findsOneWidget);
    }
  });

  test('el modo claro no cambia', () {
    final t = AppTheme.light();
    expect(t.cardTheme.color, Colors.white);
    expect(t.colorScheme.primary, AppTheme.defaultPrimary);
  });
}
