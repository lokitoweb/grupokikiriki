import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../../core/config/app_config.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/brand_logo.dart';

/// Diseños del login: el Super Admin elige uno en Marca y app y cambia sin instalar otra versión.
/// Los colores salen de «Login de la app» y «Secundario»; las claves son las de TenantSetting::LOGIN_DESIGNS.
enum LoginDesign {
  noche,
  llamas,
  diagonal,
  brasa,
  restaurante,
  clasico;

  /// Uno desconocido (app más antigua que el servidor) usa el primero.
  static LoginDesign of(String? key) => values.firstWhere((d) => d.name == key, orElse: () => noche);

  bool get dark => this == noche;
}

/// Esquinas de campos y botón del login.
const _corner = 6.0;

Color loginRed(BrandingConfig branding) => AppTheme.parseHex(branding.loginColor) ?? AppTheme.defaultLogin;

/// Tema del login según su diseño: no sigue el modo noche del celular, cada diseño trae su fondo.
ThemeData loginTheme(BrandingConfig branding, LoginDesign design) {
  final red = loginRed(branding);
  final gold = AppTheme.parseHex(branding.secondaryColor) ?? AppTheme.defaultGold;
  final base = design.dark ? AppTheme.dark(primary: red, secondary: gold) : AppTheme.light(primary: red, secondary: gold);
  // En el oscuro mandan los dorados: el rojo no se leería
  final action = design.dark ? gold : red;
  final scheme = base.colorScheme.copyWith(primary: action, onPrimary: AppTheme.foregroundOn(action), secondary: gold);
  final line = switch (design) {
    LoginDesign.noche => gold.withValues(alpha: 0.4),
    LoginDesign.diagonal => Colors.transparent,
    _ => Color.lerp(Colors.white, Color.lerp(red, gold, 0.5), 0.28)!,
  };
  OutlineInputBorder border(Color color, [double width = 1.2]) => OutlineInputBorder(
    borderRadius: BorderRadius.circular(_corner),
    borderSide: BorderSide(color: color, width: width),
  );
  final button = RoundedRectangleBorder(borderRadius: BorderRadius.circular(_corner));

  return base.copyWith(
    colorScheme: scheme,
    scaffoldBackgroundColor: design.dark ? Color.lerp(red, Colors.black, 0.88) : Colors.white,
    inputDecorationTheme: base.inputDecorationTheme.copyWith(
      fillColor: switch (design) {
        LoginDesign.noche => Colors.white.withValues(alpha: 0.07),
        LoginDesign.llamas => Colors.white,
        _ => Color.lerp(Colors.white, gold, 0.07),
      },
      prefixIconColor: action,
      suffixIconColor: action,
      border: border(line),
      enabledBorder: border(line),
      focusedBorder: border(action, 1.8),
      errorBorder: border(scheme.error),
      focusedErrorBorder: border(scheme.error, 1.8),
    ),
    filledButtonTheme: FilledButtonThemeData(style: base.filledButtonTheme.style?.copyWith(shape: WidgetStatePropertyAll(button))),
    textButtonTheme: TextButtonThemeData(
      style: TextButton.styleFrom(foregroundColor: action, shape: button),
    ),
  );
}

/// Pantalla del login: cabecera del diseño con el logo y, debajo, [form].
class LoginLayout extends StatelessWidget {
  const LoginLayout({super.key, required this.design, required this.red, required this.form, this.photoUrl});

  final LoginDesign design;

  /// «Login de la app» de Marca y app (en el diseño oscuro el primario del tema es el dorado).
  final Color red;
  final Widget form;

  /// Foto de «Restaurante» y «Diagonal» (primer fondo del inicio de sesión de Marca y app).
  final String? photoUrl;

  /// Alto mínimo de la cabecera, sin la barra de estado: si ni así entra (teclado, letra muy grande) se desliza.
  static const _minHeader = 116.0;

  @override
  Widget build(BuildContext context) {
    final padding = MediaQuery.paddingOf(context);
    final painter = _DesignPainter(design, (red: red, gold: Theme.of(context).colorScheme.secondary), padding.top);

    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: SystemUiOverlayStyle.light,
      child: Scaffold(
        body: LayoutBuilder(
          builder: (context, box) => Stack(
            children: [
              if (design.dark) Positioned.fill(child: CustomPaint(painter: painter)),
              // El formulario ocupa lo suyo y la cabecera, todo lo que queda: entra exacto en cualquier celular
              SingleChildScrollView(
                child: ConstrainedBox(
                  constraints: BoxConstraints(minHeight: box.maxHeight),
                  child: IntrinsicHeight(
                    child: Column(
                      children: [
                        Expanded(
                          child: ConstrainedBox(
                            constraints: BoxConstraints(minHeight: _minHeader + padding.top),
                            child: Stack(
                              children: [
                                if (_photo) Positioned.fill(child: _Photo(url: photoUrl)),
                                if (!design.dark) Positioned.fill(child: CustomPaint(painter: painter)),
                                Positioned.fill(
                                  top: padding.top,
                                  left: 24,
                                  right: 24,
                                  child: LayoutBuilder(builder: (context, free) => _logo(free.maxHeight)),
                                ),
                              ],
                            ),
                          ),
                        ),
                        ConstrainedBox(
                          constraints: const BoxConstraints(maxWidth: 440),
                          child: Padding(padding: EdgeInsets.fromLTRB(26, 12, 26, 24 + padding.bottom), child: form),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  bool get _photo => design == LoginDesign.restaurante || design == LoginDesign.diagonal;

  /// Logo en el lugar que le deja la figura de cada diseño; [free] = alto de la cabecera sin la barra de estado.
  Widget _logo(double free) {
    final (top, share) = switch (design) {
      LoginDesign.noche => (0.06, 0.84),
      LoginDesign.llamas => (0.05, 0.68),
      LoginDesign.clasico => (0.36, 0.42), // dentro del círculo blanco que dibuja _DesignPainter
      LoginDesign.diagonal => (0.05, 0.7),
      _ => (0.06, 0.8),
    };
    return Padding(
      padding: EdgeInsets.only(top: free * top, bottom: free * (1 - top - share)),
      child: BrandLogo(height: free * share, login: true),
    );
  }
}

/// Botón principal con degradado de la marca.
class LoginButton extends StatelessWidget {
  const LoginButton({super.key, required this.design, required this.loading, required this.onPressed});

  final LoginDesign design;
  final bool loading;
  final VoidCallback onPressed;

  @override
  Widget build(BuildContext context) {
    final color = Theme.of(context).colorScheme.primary;
    return DecoratedBox(
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(_corner),
        gradient: LinearGradient(
          colors: [
            Color.lerp(color, Colors.white, design.dark ? 0.18 : 0.06)!,
            Color.lerp(color, design.dark ? AppTheme.defaultLogin : Colors.black, design.dark ? 0.22 : 0.2)!,
          ],
        ),
        boxShadow: [BoxShadow(color: color.withValues(alpha: 0.3), blurRadius: 18, offset: const Offset(0, 8))],
      ),
      child: FilledButton(
        style: FilledButton.styleFrom(
          backgroundColor: Colors.transparent,
          disabledBackgroundColor: Colors.transparent,
          shadowColor: Colors.transparent,
          minimumSize: const Size.fromHeight(54),
        ),
        onPressed: loading ? null : onPressed,
        child: loading
            ? SizedBox.square(
                dimension: 22,
                child: CircularProgressIndicator(strokeWidth: 2.5, color: Theme.of(context).colorScheme.onPrimary),
              )
            : Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  const Text('Ingresar'),
                  if (design == LoginDesign.diagonal) ...[const SizedBox(width: 8), const Icon(Icons.arrow_forward_rounded, size: 20)],
                ],
              ),
      ),
    );
  }
}

/// Foto de la cabecera, guardada en el celular; sin ella se ve solo el color del diseño.
class _Photo extends StatefulWidget {
  const _Photo({required this.url});

  final String? url;

  @override
  State<_Photo> createState() => _PhotoState();
}

class _PhotoState extends State<_Photo> {
  late Future<Uint8List?> _bytes = _load();

  Future<Uint8List?> _load() => widget.url == null ? Future.value() : LogoCache.load(widget.url!);

  @override
  void didUpdateWidget(_Photo old) {
    super.didUpdateWidget(old);
    if (old.url != widget.url) _bytes = _load();
  }

  @override
  Widget build(BuildContext context) => FutureBuilder<Uint8List?>(
    future: _bytes,
    initialData: widget.url == null ? null : LogoCache.peek(widget.url!),
    builder: (_, snapshot) => snapshot.data == null
        ? const SizedBox.expand()
        : Image.memory(
            snapshot.data!,
            fit: BoxFit.cover,
            excludeFromSemantics: true,
            gaplessPlayback: true,
            errorBuilder: (_, _, _) => const SizedBox.expand(),
          ),
  );
}

class _DesignPainter extends CustomPainter {
  const _DesignPainter(this.design, this.colors, this.topPadding);

  final LoginDesign design;
  final ({Color red, Color gold}) colors;
  final double topPadding;

  Color get _red => colors.red;
  Color get _gold => colors.gold;
  Color _deep(double t) => Color.lerp(_red, Colors.black, t)!;

  /// Chispas: x, y (de 0 a 1 de la cabecera) y radio.
  static const _sparks = [
    (0.09, 0.19, 2.0),
    (0.86, 0.15, 2.5),
    (0.15, 0.70, 2.0),
    (0.88, 0.72, 2.5),
    (0.05, 0.46, 1.5),
    (0.94, 0.44, 2.0),
    (0.26, 0.09, 1.5),
    (0.73, 0.07, 1.5),
    (0.49, 0.045, 1.5),
    (0.81, 0.86, 1.5),
    (0.24, 0.88, 1.5),
  ];

  /// Lenguas de fuego en un lienzo de 370×150: inicio en (0, 70) y curvas de tres puntos.
  static const _flames = [
    [14.0, 84.0, 20.0, 62.0, 14.0, 40.0],
    [36.0, 54.0, 44.0, 82.0, 40.0, 104.0],
    [54.0, 92.0, 58.0, 66.0, 50.0, 34.0],
    [80.0, 58.0, 88.0, 92.0, 80.0, 118.0],
    [96.0, 108.0, 104.0, 86.0, 100.0, 62.0],
    [124.0, 82.0, 130.0, 108.0, 122.0, 130.0],
    [140.0, 122.0, 150.0, 100.0, 146.0, 72.0],
    [172.0, 92.0, 180.0, 118.0, 172.0, 136.0],
    [190.0, 126.0, 200.0, 104.0, 196.0, 76.0],
    [222.0, 96.0, 228.0, 120.0, 220.0, 134.0],
    [238.0, 124.0, 246.0, 98.0, 240.0, 66.0],
    [268.0, 88.0, 276.0, 114.0, 268.0, 128.0],
    [284.0, 116.0, 292.0, 88.0, 284.0, 44.0],
    [314.0, 68.0, 322.0, 100.0, 314.0, 118.0],
    [328.0, 108.0, 334.0, 84.0, 328.0, 52.0],
    [350.0, 66.0, 358.0, 84.0, 370.0, 74.0],
  ];

  @override
  void paint(Canvas canvas, Size size) {
    final all = Offset.zero & size;
    void radial(Alignment center, double radius, List<Color> stops, List<double> at) =>
        canvas.drawRect(all, Paint()..shader = RadialGradient(center: center, radius: radius, colors: stops, stops: at).createShader(all));

    switch (design) {
      case LoginDesign.noche:
        radial(const Alignment(0, -0.46), 0.95, [_deep(0.22), _deep(0.6), _deep(0.88)], const [0, 0.5, 1]);
        _paintSparks(canvas, Size(size.width, size.height * 0.6));
      case LoginDesign.brasa:
        radial(const Alignment(0, -0.1), 0.95, [_gold, Color.lerp(_gold, _red, 0.62)!, _red, _deep(0.35)], const [0, 0.42, 0.85, 1]);
        _paintSparks(canvas, size);
        _sheet(canvas, size);
      case LoginDesign.llamas:
        radial(const Alignment(0, 0.2), 0.95, [_gold, Color.lerp(_gold, _red, 0.65)!, _red, _deep(0.35)], const [0, 0.38, 0.78, 1]);
        _paintSparks(canvas, size);
        _paintFlames(canvas, size, 0.3, Color.lerp(_gold, Colors.white, 0.1)!.withValues(alpha: 0.65), flip: false);
        _paintFlames(canvas, size, 0.24, Colors.white, flip: true);
        _seam(canvas, size);
      case LoginDesign.restaurante:
        canvas.drawRect(
          all,
          Paint()
            ..shader = LinearGradient(
              begin: Alignment.topCenter,
              end: Alignment.bottomCenter,
              colors: [_deep(0.7).withValues(alpha: 0.6), _deep(0.5).withValues(alpha: 0.65), _deep(0.65).withValues(alpha: 0.93)],
            ).createShader(all),
        );
        _sheet(canvas, size);
      case LoginDesign.diagonal:
        final red = Path()
          ..lineTo(size.width, 0)
          ..lineTo(size.width, size.height * 0.72)
          ..lineTo(0, size.height * 0.97)
          ..close();
        final below = Path()
          ..moveTo(0, size.height * 0.97)
          ..lineTo(size.width, size.height * 0.72)
          ..lineTo(size.width, size.height)
          ..lineTo(0, size.height)
          ..close();
        canvas.drawPath(
          red,
          Paint()
            ..shader = LinearGradient(
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
              colors: [_red.withValues(alpha: 0.88), _deep(0.42).withValues(alpha: 0.95)],
            ).createShader(all),
        );
        canvas.drawPath(below, Paint()..color = Colors.white);
        _seam(canvas, size);
        canvas.drawLine(
          Offset(-8, size.height * 0.97 + 2),
          Offset(size.width + 8, size.height * 0.72 - 2),
          Paint()
            ..color = _gold
            ..strokeWidth = 7,
        );
      case LoginDesign.clasico:
        canvas.drawRect(all, Paint()..color = Colors.white);
        final arc = Rect.fromLTRB(-size.width * 0.22, -size.height * 0.5, size.width * 1.22, size.height * 0.64);
        canvas.drawOval(arc.translate(0, 7), Paint()..color = _gold);
        canvas.drawOval(
          arc,
          Paint()
            ..shader = LinearGradient(begin: Alignment.topLeft, end: Alignment.bottomRight, colors: [_red, _deep(0.38)]).createShader(arc),
        );
        final free = size.height - topPadding;
        final center = Offset(size.width / 2, topPadding + free * 0.57);
        final radius = free * 0.29;
        canvas.drawShadow(Path()..addOval(Rect.fromCircle(center: center, radius: radius)), Colors.black54, 10, false);
        canvas.drawCircle(center, radius, Paint()..color = _gold);
        canvas.drawCircle(center, radius - 5, Paint()..color = Colors.white);
    }
  }

  /// Tapa el último píxel: sin esto queda una línea tenue entre la cabecera y el formulario.
  void _seam(Canvas canvas, Size size) => canvas.drawRect(Rect.fromLTRB(0, size.height - 2, size.width, size.height + 1), Paint()..color = Colors.white);

  /// Borde superior de la tarjeta blanca del formulario.
  void _sheet(Canvas canvas, Size size) => canvas.drawRRect(
    RRect.fromRectAndCorners(
      Rect.fromLTRB(0, size.height - 14, size.width, size.height + 1),
      topLeft: const Radius.circular(14),
      topRight: const Radius.circular(14),
    ),
    Paint()..color = Colors.white,
  );

  void _paintSparks(Canvas canvas, Size size) {
    for (final (x, y, r) in _sparks) {
      final at = Offset(size.width * x, topPadding + (size.height - topPadding) * y);
      canvas.drawCircle(
        at,
        r * 2.6,
        Paint()
          ..color = _gold.withValues(alpha: 0.55)
          ..maskFilter = const MaskFilter.blur(BlurStyle.normal, 5),
      );
      canvas.drawCircle(at, r, Paint()..color = Color.lerp(_gold, Colors.white, 0.45)!);
    }
  }

  /// [share] = parte de abajo de la cabecera que ocupan.
  void _paintFlames(Canvas canvas, Size size, double share, Color color, {required bool flip}) {
    final height = size.height * share;
    canvas.save();
    canvas.translate(flip ? size.width : 0, size.height - height);
    canvas.scale((flip ? -1 : 1) * size.width / 370, height / 150);
    final path = Path()
      ..moveTo(0, 151)
      ..lineTo(0, 70);
    for (final c in _flames) {
      path.cubicTo(c[0], c[1], c[2], c[3], c[4], c[5]);
    }
    canvas.drawPath(
      path
        ..lineTo(370, 151)
        ..close(),
      Paint()..color = color,
    );
    canvas.restore();
  }

  @override
  bool shouldRepaint(_DesignPainter old) => old.design != design || old.colors != colors || old.topPadding != topPadding;
}
