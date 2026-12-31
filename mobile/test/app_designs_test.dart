// Plantillas de la app por dentro: se leen con cualquier color del panel, entran en celulares chicos con letra
// grande y no pierden ninguna función (mismas marcaciones y mismos accesos en todas).
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:tunesa_mobile/core/config/app_config.dart';
import 'package:tunesa_mobile/core/theme/app_design.dart';
import 'package:tunesa_mobile/core/theme/app_theme.dart';
import 'package:tunesa_mobile/core/widgets/app_dialog.dart';
import 'package:tunesa_mobile/core/widgets/brand_hero.dart';
import 'package:tunesa_mobile/features/attendance/domain/models.dart';
import 'package:tunesa_mobile/features/attendance/presentation/punch_board.dart';

void main() {
  test('sin elegir o desconocida es Fuego; el clásico conserva el color Primario', () {
    expect([AppDesign.of(null), AppDesign.of('otro'), AppDesign.of('casa')], [AppDesign.fuego, AppDesign.fuego, AppDesign.casa]);
    expect(BrandingConfig.fromJson(const BrandingConfig(appDesign: 'carbon').toJson()).appDesign, 'carbon');

    const classic = BrandingConfig(primaryColor: '#3C729E', loginColor: '#AA0000', appDesign: 'clasico');
    expect(AppTheme.fromBranding(classic, Brightness.light).colorScheme.primary, const Color(0xFF3C729E));
    expect(AppTheme.fromBranding(const BrandingConfig(loginColor: '#D71920'), Brightness.light).extension<AppStyle>()!.action, const Color(0xFFD71920));
  });

  test('los textos se leen con cualquier color elegido en el panel', () {
    for (final (red, gold) in [('#D71920', '#F59E0B'), ('#FFE600', '#FFFFFF'), ('#101010', '#000000'), ('#3C729E', '#10B981')]) {
      for (final design in AppDesign.values.where((d) => d != AppDesign.clasico)) {
        for (final brightness in Brightness.values) {
          final theme = AppTheme.fromBranding(BrandingConfig(loginColor: red, secondaryColor: gold, appDesign: design.name), brightness);
          final s = theme.colorScheme;
          final style = theme.extension<AppStyle>()!;
          final card = theme.cardTheme.color!;
          final nav = theme.navigationBarTheme;
          for (final (name, fg, bg) in [
            ('texto', s.onSurface, s.surface),
            ('texto suave', s.onSurfaceVariant, s.surface),
            ('texto suave en tarjeta', s.onSurfaceVariant, card),
            ('acento', s.primary, card),
            ('acento suave', s.onPrimaryContainer, s.primaryContainer),
            ('bien', style.success, card),
            ('por revisar', style.warning, card),
            ('error', s.error, card),
            ('barra', theme.appBarTheme.foregroundColor!, theme.appBarTheme.backgroundColor!),
            ('menú', nav.labelTextStyle!.resolve({WidgetState.selected})!.color!, nav.backgroundColor!),
          ]) {
            expect(contrast(fg, bg), greaterThanOrEqualTo(4.5), reason: '$name en ${design.name} ${brightness.name} con $red y $gold');
          }
        }
      }
    }
  });

  for (final (width, scale) in [(320.0, 1.0), (360.0, 1.5), (800.0, 1.0)]) {
    testWidgets('cabecera, marcaciones y ventanas entran y funcionan en ${width.toInt()} dp, letra x$scale', (tester) async {
      tester.view.physicalSize = Size(width, 1200);
      tester.view.devicePixelRatio = 1;
      tester.platformDispatcher.textScaleFactorTestValue = scale;
      addTearDown(tester.view.reset);
      addTearDown(tester.platformDispatcher.clearAllTestValues);

      for (final design in AppDesign.values) {
        for (final brightness in Brightness.values) {
          final opened = <ClockAction>[];
          await tester.pumpWidget(MaterialApp(
            key: ValueKey('$design$brightness'),
            theme: AppTheme.fromBranding(BrandingConfig(appDesign: design.name), brightness),
            home: Scaffold(
              body: ListView(padding: const EdgeInsets.all(16), children: [
                const BrandHero(child: Text('Buenas noches, María de los Ángeles')),
                PunchBoard(status: const TodayStatus(actions: [ClockAction.breakStart, ClockAction.clockOut]), onPunch: opened.add),
                Builder(
                  builder: (context) => TextButton(
                    onPressed: () => showDialog<void>(
                      context: context,
                      builder: (c) => AppDialog(
                        icon: const Icon(Icons.logout_rounded),
                        title: const Text('¿Cerrar sesión en este dispositivo?'),
                        content: const TextField(decoration: InputDecoration(labelText: 'Motivo')),
                        actions: [
                          TextButton(onPressed: () => Navigator.pop(c), child: const Text('Cancelar')),
                          FilledButton(onPressed: () => Navigator.pop(c), child: const Text('Sí, cerrar sesión')),
                        ],
                      ),
                    ),
                    child: const Text('Abrir'),
                  ),
                ),
              ]),
            ),
          ));
          await tester.pumpAndSettle();
          final reason = '${design.name} ${brightness.name}';

          // Las cuatro marcaciones están en todas las plantillas; se abre la disponible y no la bloqueada
          for (final action in ClockAction.values) {
            expect(find.byKey(Key('punch-${action.apiName}')), findsOneWidget, reason: reason);
          }
          await tester.tap(find.byKey(const Key('punch-clock_in')));
          await tester.tap(find.byKey(const Key('punch-clock_out')));
          expect(opened, [ClockAction.clockOut], reason: reason);
          // Dos marcaciones posibles a la vez: un botón para cada una
          if (design.punch != PunchKind.tiles) {
            await tester.tap(find.byKey(const Key('punch-now-break_start')));
            expect(opened.last, ClockAction.breakStart, reason: reason);
          }

          await tester.pumpAndSettle();
          await tester.ensureVisible(find.text('Abrir'));
          await tester.tap(find.text('Abrir'));
          await tester.pumpAndSettle();
          await tester.tap(find.text('Cancelar'));
          await tester.pumpAndSettle();
          expect(tester.takeException(), isNull, reason: reason);
        }
      }
    });
  }
}
