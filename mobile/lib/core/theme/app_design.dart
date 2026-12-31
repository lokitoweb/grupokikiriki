import 'package:flutter/material.dart';

import '../config/app_config.dart';
import 'app_theme.dart';

/// Cabecera de Inicio y Mi perfil: tarjeta, franja de lado a lado o sin fondo.
enum HeroKind { card, full, plain }

/// Tablero de marcaciones: casillas, línea de tiempo o lista.
enum PunchKind { tiles, line, list }

/// Accesos de Inicio: tarjetas con filo, cuatro en fila, dos por fila o lista.
enum QuickKind { cards, row, compact, list }

/// Plantillas de la app por dentro: el Super Admin elige una en Marca y app y cambia sin instalar otra
/// versión. Las claves son las de TenantSetting::APP_DESIGNS. Cambian la apariencia, nunca lo que cada
/// rol ve o puede hacer. Para agregar una: su línea aquí, sus colores en [_Palette.of] y su clave en el panel.
enum AppDesign {
  fuego('PlusJakartaSans', HeroKind.full, PunchKind.line, QuickKind.row),
  noche('Outfit', HeroKind.card, PunchKind.tiles, QuickKind.compact),
  casa('Lexend', HeroKind.plain, PunchKind.list, QuickKind.row),
  dorado('Barlow', HeroKind.full, PunchKind.line, QuickKind.compact),
  blanco('Manrope', HeroKind.plain, PunchKind.line, QuickKind.list),
  carbon('Montserrat', HeroKind.card, PunchKind.tiles, QuickKind.row),

  /// El diseño original: usa el color Primario del panel y la letra del celular ([AppTheme]).
  clasico(null, HeroKind.card, PunchKind.tiles, QuickKind.cards);

  const AppDesign(this.font, this.hero, this.punch, this.quick);

  final String? font;
  final HeroKind hero;
  final PunchKind punch;
  final QuickKind quick;

  /// Sin elegir o desconocida (app más antigua que el servidor): la principal.
  static AppDesign of(String? key) => values.firstWhere((d) => d.name == key, orElse: () => fuego);

  /// La que se ve oscura mientras la persona no elija otra cosa en Apariencia.
  bool get dark => this == noche;
}

/// Lo que cada plantilla define además del [ColorScheme]. Se lee con `context.style`.
class AppStyle extends ThemeExtension<AppStyle> {
  const AppStyle({
    required this.design,
    required this.hero,
    required this.radius,
    required this.action,
    required this.onAction,
    required this.success,
    required this.warning,
    required this.info,
    required this.heroColors,
    required this.onHero,
    required this.avatar,
    required this.gold,
    this.onBar,
  });

  final AppDesign design;
  final HeroKind hero;
  final double radius;

  /// Relleno del botón principal (en oscuro el acento es dorado, pero el botón sigue rojo).
  final Color action;
  final Color onAction;

  /// Estados: bien, por revisar e informativo. El error es `colorScheme.error`.
  final Color success;
  final Color warning;
  final Color info;

  final List<Color> heroColors;
  final Color onHero;
  final Color avatar;
  final Color gold;

  /// Botones de texto dentro de la barra superior (null: los del tema).
  final Color? onBar;

  bool get classic => design == AppDesign.clasico;

  /// Sombra de las tarjetas: con el color de la marca en el diseño clásico, neutra en los demás.
  Color get shadow => classic ? action : Colors.black;

  static AppStyle classicFor(ColorScheme scheme) {
    final dark = scheme.brightness == Brightness.dark;
    return AppStyle(
      design: AppDesign.clasico,
      hero: HeroKind.card,
      radius: AppTheme.radius,
      action: scheme.primary,
      onAction: scheme.onPrimary,
      success: dark ? AppTheme.successGlow : Colors.green.shade700,
      warning: dark ? Colors.orange.shade300 : Colors.orange.shade800,
      info: dark ? Colors.blue.shade200 : AppTheme.skyDeep,
      heroColors: const [],
      onHero: Colors.white,
      avatar: scheme.primaryContainer,
      gold: AppTheme.success,
    );
  }

  @override
  AppStyle copyWith() => this;

  @override
  AppStyle lerp(covariant AppStyle? other, double t) => t < 0.5 ? this : (other ?? this);
}

extension AppStyleContext on BuildContext {
  AppStyle get style {
    final theme = Theme.of(this);
    return theme.extension<AppStyle>() ?? AppStyle.classicFor(theme.colorScheme);
  }

  /// Esquina de un recuadro: la suya en el diseño clásico; en los demás, casi recta y siempre igual.
  BorderRadius corner(double classic) {
    final s = style;
    return BorderRadius.circular(s.classic || classic < s.radius ? classic : s.radius);
  }
}

/// Superficies y textos de cada plantilla; los rojos y dorados salen del panel.
class _Palette {
  const _Palette(this.background, this.card, this.ink, this.muted, this.line, this.fill, this.bar, this.nav);

  final Color background, card, ink, muted, line, fill, bar, nav;

  static const _night = _Palette(Color(0xFF141110), Color(0xFF1F1B19), Color(0xFFF7F1EA), Color(0xFFB8ABA1),
      Color(0xFF3A322D), Color(0xFF2B2522), Color(0xFF141110), Color(0xFF1A1614));

  static _Palette of(AppDesign design, Brightness brightness, Color gold) => brightness == Brightness.dark
      ? _night
      : switch (design) {
          AppDesign.casa => const _Palette(Color(0xFFFBF4E9), Color(0xFFFFFCF6), Color(0xFF33201A), Color(0xFF6F594C),
              Color(0xFFEADCC8), Color(0xFFF3E8D8), Color(0xFFFBF4E9), Color(0xFFFFFCF6)),
          AppDesign.dorado => _Palette(const Color(0xFFFAF8F2), Colors.white, const Color(0xFF26190B), const Color(0xFF675A46),
              const Color(0xFFECE4D2), const Color(0xFFF3EEE1), gold, Colors.white),
          AppDesign.blanco => const _Palette(Colors.white, Colors.white, Color(0xFF1B1B1D), Color(0xFF626268),
              Color(0xFFE7E7EA), Color(0xFFF3F3F5), Colors.white, Colors.white),
          AppDesign.carbon => const _Palette(Color(0xFFF2F1F0), Colors.white, Color(0xFF1E1B1A), Color(0xFF625B58),
              Color(0xFFE4E1DF), Color(0xFFEDEBE9), Color(0xFF1E1A19), Color(0xFF1E1A19)),
          _ => const _Palette(Color(0xFFF7F5F3), Colors.white, Color(0xFF231815), Color(0xFF6A5D58),
              Color(0xFFECE6E1), Color(0xFFF1EDEA), Colors.white, Colors.white),
        };
}

double contrast(Color a, Color b) {
  final x = a.computeLuminance(), y = b.computeLuminance();
  return x > y ? (x + 0.05) / (y + 0.05) : (y + 0.05) / (x + 0.05);
}

/// [color] aclarado u oscurecido lo justo para leerse sobre [background] (AA, 4.5:1), sea cual sea
/// el color que se elija en el panel.
Color readableOn(Color color, Color background) {
  final toward = background.computeLuminance() > 0.4 ? Colors.black : Colors.white;
  for (var t = 0.0; t < 1; t += 0.05) {
    final c = Color.lerp(color, toward, t)!;
    if (contrast(c, background) >= 4.5) return c;
  }
  return toward;
}

/// Tema de una plantilla. El [AppDesign.clasico] lo arma [AppTheme].
ThemeData designTheme(BrandingConfig branding, AppDesign design, Brightness brightness) {
  final dark = brightness == Brightness.dark;
  final brandRed = AppTheme.parseHex(branding.loginColor) ?? AppTheme.defaultLogin;
  final gold = AppTheme.parseHex(branding.secondaryColor) ?? AppTheme.defaultGold;
  final red = design == AppDesign.casa && !dark ? Color.lerp(brandRed, Colors.black, 0.12)! : brandRed;
  final p = _Palette.of(design, brightness, gold);

  final soft = Color.lerp(p.card, dark || design == AppDesign.dorado ? gold : red, dark ? 0.13 : (design == AppDesign.dorado ? 0.2 : 0.09))!;
  final accent = readableOn(dark ? gold : red, soft);
  final onRed = AppTheme.foregroundOn(red);
  final success = dark ? const Color(0xFF6BDB93) : const Color(0xFF13713A);
  final warning = dark ? const Color(0xFFFFC46B) : const Color(0xFF8F4C00);
  final error = dark ? const Color(0xFFFF9AA5) : const Color(0xFF9B1030);
  Color tint(Color c) => Color.lerp(p.card, c, dark ? 0.16 : 0.11)!;

  final scheme = ColorScheme.fromSeed(seedColor: red, brightness: brightness).copyWith(
    primary: accent,
    onPrimary: AppTheme.foregroundOn(accent),
    primaryContainer: soft,
    onPrimaryContainer: accent,
    secondary: gold,
    onSecondary: AppTheme.foregroundOn(gold),
    secondaryContainer: p.fill,
    onSecondaryContainer: p.ink,
    tertiary: warning,
    onTertiary: AppTheme.foregroundOn(warning),
    tertiaryContainer: tint(warning),
    onTertiaryContainer: warning,
    error: error,
    onError: dark ? const Color(0xFF3D0A14) : Colors.white,
    errorContainer: tint(error),
    onErrorContainer: error,
    surface: p.background,
    onSurface: p.ink,
    onSurfaceVariant: p.muted,
    surfaceContainerLowest: p.card,
    surfaceContainerLow: p.card,
    surfaceContainer: p.card,
    surfaceContainerHigh: p.card,
    surfaceContainerHighest: p.fill,
    outline: Color.lerp(p.line, p.ink, 0.3),
    outlineVariant: p.line,
    inverseSurface: dark ? const Color(0xFFF1EAE2) : p.ink,
    onInverseSurface: dark ? const Color(0xFF231815) : Colors.white,
    surfaceTint: Colors.transparent,
  );

  const radius = 6.0;
  final corner = BorderRadius.circular(radius);
  final shape = RoundedRectangleBorder(borderRadius: corner);
  final bar = AppTheme.parseHex(branding.navbarColor) ?? p.bar;
  final nav = AppTheme.parseHex(branding.navbarColor) ?? p.nav;
  final onBar = AppTheme.foregroundOn(bar) == Colors.white ? Colors.white : p.ink.withValues(alpha: 1);
  final onNav = AppTheme.foregroundOn(nav) == Colors.white ? Colors.white : p.ink;
  final navAccent = readableOn(AppTheme.foregroundOn(nav) == Colors.white ? gold : red, nav);
  final barAccent = bar == p.card || bar == p.background ? accent : (dark ? gold : onBar);
  final line = Color.lerp(p.line, p.ink, 0.12)!;
  OutlineInputBorder border(Color c, [double w = 1]) => OutlineInputBorder(borderRadius: corner, borderSide: BorderSide(color: c, width: w));
  TextStyle text(double size, FontWeight weight, [Color? color]) =>
      TextStyle(fontFamily: design.font, fontSize: size, fontWeight: weight, color: color);

  final hero = dark && design.hero == HeroKind.full ? HeroKind.card : design.hero;
  final night = dark || design == AppDesign.carbon;
  final style = AppStyle(
    design: design,
    hero: hero,
    radius: radius,
    action: red,
    onAction: onRed,
    success: success,
    warning: warning,
    info: dark ? const Color(0xFFA9BBCD) : const Color(0xFF4A5A6A),
    heroColors: dark
        ? [Color.lerp(p.card, red, 0.2)!, p.card]
        : switch (design) {
            AppDesign.dorado => [gold, gold],
            AppDesign.carbon => const [Color(0xFF2E2725), Color(0xFF1E1A19)],
            _ => [red, Color.lerp(red, Colors.black, 0.28)!],
          },
    onHero: hero == HeroKind.plain || dark ? p.ink : AppTheme.foregroundOn(design == AppDesign.dorado ? gold : (night ? const Color(0xFF1E1A19) : red)),
    avatar: night ? gold : (hero == HeroKind.plain || design == AppDesign.dorado ? red : Colors.white),
    gold: gold,
    onBar: barAccent,
  );

  return ThemeData(
    colorScheme: scheme,
    useMaterial3: true,
    brightness: brightness,
    fontFamily: design.font,
    // Estas letras no necesitan el espaciado de Roboto; los títulos van firmes
    textTheme: TextTheme(
      headlineSmall: text(23, FontWeight.w700).copyWith(letterSpacing: 0),
      titleLarge: text(20, FontWeight.w700).copyWith(letterSpacing: 0),
      titleMedium: text(16, FontWeight.w700).copyWith(letterSpacing: 0),
      titleSmall: text(14, FontWeight.w700).copyWith(letterSpacing: 0),
      bodyLarge: text(15.5, FontWeight.w400).copyWith(letterSpacing: 0),
      bodyMedium: text(14, FontWeight.w400).copyWith(letterSpacing: 0),
      bodySmall: text(12.5, FontWeight.w400).copyWith(letterSpacing: 0),
      labelLarge: text(14, FontWeight.w600).copyWith(letterSpacing: 0),
      labelMedium: text(12, FontWeight.w600).copyWith(letterSpacing: 0),
      labelSmall: text(11, FontWeight.w600).copyWith(letterSpacing: 0),
    ),
    scaffoldBackgroundColor: p.background,
    canvasColor: p.card,
    visualDensity: VisualDensity.standard,
    extensions: [style],
    appBarTheme: AppBarTheme(
      backgroundColor: bar,
      foregroundColor: onBar,
      surfaceTintColor: Colors.transparent,
      elevation: 0,
      scrolledUnderElevation: hero == HeroKind.full ? 0 : 1,
      shadowColor: Colors.black26,
      centerTitle: true,
      systemOverlayStyle: AppTheme.overlayOn(bar),
      titleTextStyle: text(18, FontWeight.w700, onBar),
      actionsIconTheme: IconThemeData(color: onBar),
    ),
    cardTheme: CardThemeData(
      margin: EdgeInsets.zero,
      elevation: dark || hero == HeroKind.plain ? 0 : 1,
      shadowColor: Colors.black26,
      surfaceTintColor: Colors.transparent,
      color: p.card,
      shape: shape.copyWith(side: BorderSide(color: p.line)),
      clipBehavior: Clip.antiAlias,
    ),
    listTileTheme: ListTileThemeData(
      shape: shape,
      iconColor: accent,
      titleTextStyle: text(15, FontWeight.w600, p.ink),
      subtitleTextStyle: text(13, FontWeight.w400, p.muted).copyWith(height: 1.35),
    ),
    inputDecorationTheme: InputDecorationTheme(
      filled: true,
      fillColor: p.card,
      border: border(line),
      enabledBorder: border(line),
      disabledBorder: border(p.line),
      focusedBorder: border(accent, 1.6),
      errorBorder: border(error),
      focusedErrorBorder: border(error, 1.6),
      contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
    ),
    filledButtonTheme: FilledButtonThemeData(
      style: FilledButton.styleFrom(
        backgroundColor: red,
        foregroundColor: onRed,
        disabledBackgroundColor: p.fill,
        disabledForegroundColor: p.muted,
        minimumSize: const Size(64, 50),
        shape: shape,
        textStyle: text(16, FontWeight.w700),
      ),
    ),
    outlinedButtonTheme: OutlinedButtonThemeData(
      style: OutlinedButton.styleFrom(
        foregroundColor: p.ink,
        minimumSize: const Size(64, 48),
        shape: shape,
        side: BorderSide(color: line, width: 1.2),
        textStyle: text(15, FontWeight.w600),
      ),
    ),
    textButtonTheme: TextButtonThemeData(style: TextButton.styleFrom(shape: shape, textStyle: text(14.5, FontWeight.w700))),
    floatingActionButtonTheme: FloatingActionButtonThemeData(
      backgroundColor: red,
      foregroundColor: onRed,
      shape: shape,
      extendedTextStyle: text(15, FontWeight.w700),
    ),
    segmentedButtonTheme: SegmentedButtonThemeData(
      style: SegmentedButton.styleFrom(
        shape: shape,
        side: BorderSide(color: line),
        foregroundColor: p.ink,
        selectedBackgroundColor: red,
        selectedForegroundColor: onRed,
        textStyle: text(13, FontWeight.w600),
      ),
    ),
    switchTheme: SwitchThemeData(
      thumbColor: WidgetStateProperty.resolveWith((s) => s.contains(WidgetState.selected) ? onRed : null),
      trackColor: WidgetStateProperty.resolveWith((s) => s.contains(WidgetState.selected) ? red : null),
    ),
    progressIndicatorTheme: ProgressIndicatorThemeData(color: accent, linearTrackColor: p.fill),
    badgeTheme: BadgeThemeData(backgroundColor: red, textColor: onRed),
    chipTheme: ChipThemeData(
      shape: RoundedRectangleBorder(borderRadius: corner, side: BorderSide(color: p.line)),
      backgroundColor: p.card,
      selectedColor: soft,
      labelStyle: text(13, FontWeight.w600, p.ink),
    ),
    tabBarTheme: TabBarThemeData(
      labelColor: barAccent,
      unselectedLabelColor: onBar.withValues(alpha: 0.72),
      indicatorColor: barAccent,
      dividerColor: p.line,
      labelStyle: text(14, FontWeight.w700),
      unselectedLabelStyle: text(14, FontWeight.w600),
    ),
    dialogTheme: DialogThemeData(
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(radius + 2)),
      backgroundColor: p.card,
      surfaceTintColor: Colors.transparent,
      titleTextStyle: text(19, FontWeight.w700, p.ink),
      contentTextStyle: text(14.5, FontWeight.w400, p.ink).copyWith(height: 1.4),
      actionsPadding: const EdgeInsets.fromLTRB(20, 4, 20, 20),
    ),
    datePickerTheme: DatePickerThemeData(
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(radius + 2)),
      backgroundColor: p.card,
      rangePickerBackgroundColor: p.background,
      rangeSelectionBackgroundColor: soft,
    ),
    timePickerTheme: TimePickerThemeData(
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(radius + 2)),
      backgroundColor: p.card,
    ),
    navigationBarTheme: NavigationBarThemeData(
      height: 66,
      backgroundColor: nav,
      surfaceTintColor: Colors.transparent,
      elevation: 8,
      shadowColor: Colors.black,
      indicatorColor: Colors.transparent,
      overlayColor: const WidgetStatePropertyAll(Colors.transparent),
      iconTheme: WidgetStateProperty.resolveWith(
          (s) => IconThemeData(color: s.contains(WidgetState.selected) ? navAccent : onNav.withValues(alpha: 0.68))),
      labelTextStyle: WidgetStateProperty.resolveWith(
          (s) => text(11.5, FontWeight.w600, s.contains(WidgetState.selected) ? navAccent : onNav.withValues(alpha: 0.72))),
    ),
    snackBarTheme: SnackBarThemeData(behavior: SnackBarBehavior.floating, shape: shape),
    bottomSheetTheme: BottomSheetThemeData(
      showDragHandle: true,
      backgroundColor: p.card,
      surfaceTintColor: Colors.transparent,
      constraints: const BoxConstraints(maxWidth: 640),
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(12))),
    ),
    dividerTheme: DividerThemeData(color: p.line, space: 1),
  );
}
