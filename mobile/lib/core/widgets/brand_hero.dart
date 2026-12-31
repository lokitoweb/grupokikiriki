import 'package:flutter/material.dart';

import '../theme/app_design.dart';
import '../theme/app_theme.dart';

/// Tarjeta destacada: saludo de Inicio y cabecera de Mi perfil.
/// Claro: azul de la marca en degradado profundo con un brillo verde.
/// En las plantillas ([AppDesign]) toma la cabecera de cada una.
/// Oscuro: superficie carbón con borde fino y un velo muy tenue de la marca,
/// para no chocar con el fondo de la app.
class BrandHero extends StatelessWidget {
  const BrandHero({super.key, required this.child, this.padding = const EdgeInsets.all(20)});

  final Widget child;
  final EdgeInsetsGeometry padding;

  /// Aro del avatar dentro del hero: blanco en claro, color de marca en oscuro.
  static Color ringColor(BuildContext context) {
    final style = context.style;
    if (!style.classic) return style.avatar;
    final theme = Theme.of(context);
    return theme.brightness == Brightness.dark ? theme.colorScheme.primary.withValues(alpha: 0.7) : Colors.white;
  }

  @override
  Widget build(BuildContext context) {
    if (!context.style.classic) return _DesignHero(padding: padding, child: child);
    final scheme = Theme.of(context).colorScheme;
    final dark = Theme.of(context).brightness == Brightness.dark;
    final deep = Color.lerp(scheme.primary, Colors.black, 0.35)!;

    return Container(
      clipBehavior: Clip.antiAlias,
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(AppTheme.radius),
        gradient: dark
            ? LinearGradient(
                colors: [Color.lerp(AppTheme.nightRaised, scheme.primary, 0.12)!, AppTheme.nightRaised],
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              )
            : LinearGradient(colors: [scheme.primary, deep], begin: Alignment.topLeft, end: Alignment.bottomRight),
        border: dark ? Border.all(color: AppTheme.nightBorder) : null,
        boxShadow: dark ? null : [BoxShadow(color: scheme.primary.withValues(alpha: 0.25), blurRadius: 18, offset: const Offset(0, 8))],
      ),
      child: Stack(children: [
        Positioned(
          right: -40,
          top: -50,
          child: Container(
            width: 160,
            height: 160,
            decoration: BoxDecoration(
              shape: BoxShape.circle,
              color: dark ? scheme.primary.withValues(alpha: 0.08) : AppTheme.success.withValues(alpha: 0.22),
            ),
          ),
        ),
        Positioned(
          right: 40,
          bottom: -60,
          child: Container(
            width: 110,
            height: 110,
            decoration: BoxDecoration(shape: BoxShape.circle, color: Colors.white.withValues(alpha: dark ? 0.03 : 0.07)),
          ),
        ),
        Padding(padding: padding, child: child),
      ]),
    );
  }
}

class _DesignHero extends StatelessWidget {
  const _DesignHero({required this.child, required this.padding});

  final Widget child;
  final EdgeInsetsGeometry padding;

  @override
  Widget build(BuildContext context) {
    final s = context.style;
    final content = DefaultTextStyle.merge(style: TextStyle(color: s.onHero), child: child);
    final gradient = LinearGradient(colors: s.heroColors);

    return switch (s.hero) {
      HeroKind.plain => Padding(padding: const EdgeInsets.symmetric(vertical: 4), child: content),
      HeroKind.card => Container(
          padding: padding,
          clipBehavior: Clip.antiAlias,
          decoration: BoxDecoration(gradient: gradient, borderRadius: BorderRadius.circular(s.radius)),
          // Filo dorado: al costado en oscuro, abajo en las barras negras
          foregroundDecoration: BoxDecoration(
            border: s.design == AppDesign.carbon
                ? Border(bottom: BorderSide(color: s.gold, width: 3))
                : Border(left: BorderSide(color: s.gold, width: 4)),
          ),
          child: content,
        ),
      // De lado a lado: el color se pinta fuera de la tarjeta (los márgenes de la lista) y baja un poco
      // detrás de lo que sigue, sin mover nada de su sitio
      HeroKind.full => LayoutBuilder(
          builder: (context, box) => CustomPaint(
            painter: _FullHero(
              gradient: gradient,
              gold: s.design == AppDesign.fuego ? s.gold : null,
              side: (MediaQuery.sizeOf(context).width - box.maxWidth) / 2,
            ),
            // En «Fuego» el texto se detiene antes de la franja dorada
            child: Padding(padding: EdgeInsets.fromLTRB(0, 2, s.design == AppDesign.fuego ? 44 : 0, 6), child: content),
          ),
        ),
    };
  }
}

class _FullHero extends CustomPainter {
  const _FullHero({required this.gradient, required this.gold, required this.side});

  final Gradient gradient;
  final Color? gold;
  final double side;

  @override
  void paint(Canvas canvas, Size size) {
    // Arriba sobra para que no se vea el fondo al jalar la lista hacia abajo
    final area = Rect.fromLTRB(-side, -600, size.width + side, size.height + 52);
    canvas.drawRect(area, Paint()..shader = gradient.createShader(Rect.fromLTRB(-side, -16, area.right, area.bottom)));
    final color = gold;
    if (color == null) return;
    // Franja dorada inclinada en la esquina derecha, con un filo claro al lado
    Path stripe(double from, double to) => Path()
      ..moveTo(area.right - from + 26, -16)
      ..lineTo(area.right - to + 26, -16)
      ..lineTo(area.right - to - 22, area.bottom)
      ..lineTo(area.right - from - 22, area.bottom)
      ..close();
    canvas
      ..save()
      ..clipRect(Rect.fromLTRB(-side, -16, area.right, area.bottom))
      ..drawPath(stripe(64, 54), Paint()..color = Colors.white.withValues(alpha: 0.22))
      ..drawPath(stripe(46, -60), Paint()..color = color)
      ..restore();
  }

  @override
  bool shouldRepaint(_FullHero old) => old.gradient != gradient || old.gold != gold || old.side != side;
}
