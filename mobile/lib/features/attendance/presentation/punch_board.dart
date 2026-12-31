import 'package:flutter/material.dart';

import '../../../core/theme/app_design.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/widgets/async_views.dart';
import '../domain/models.dart';

/// Tablero del día: las cuatro marcaciones (entrada, inicio y fin de break,
/// salida), o solo entrada y salida si el horario no tiene break, con la hora exacta de cada una debajo. Solo se puede tocar la que
/// el servidor ofrece en `next_action`; las demás explican qué falta.
class PunchBoard extends StatelessWidget {
  const PunchBoard({super.key, required this.status, required this.onPunch});

  final TodayStatus status;
  final ValueChanged<ClockAction> onPunch;

  /// Hora registrada de [action] (12 h) o null si aún no se marca.
  static String? timeOf(ClockAction action, Attendance? a) => switch (action) {
        ClockAction.clockIn => a?.clockIn == null ? null : Fmt.time(a!.clockIn),
        ClockAction.breakStart => a?.breakStart == null ? null : Fmt.clock(a!.breakStart),
        ClockAction.breakEnd => a?.breakEnd == null ? null : Fmt.clock(a!.breakEnd),
        ClockAction.clockOut => a?.clockOut == null ? null : Fmt.time(a!.clockOut),
      };

  /// Aviso al tocar una marcación que no corresponde todavía.
  static String lockedReason(ClockAction action, TodayStatus status) {
    final a = status.attendance;
    if (status.isNotScheduled) return status.notScheduledMessage!;
    if (status.isDayComplete) return 'Ya completaste tus marcaciones de hoy.';
    if (a?.clockIn == null) return 'Primero marca tu hora de entrada.';
    final split = status.isSplit;
    if (action == ClockAction.breakEnd && a?.breakStart == null) {
      return split ? 'Primero marca el fin de tu 1.er tramo.' : 'Primero marca el inicio de tu break.';
    }
    if (a!.isOnBreak) return split ? 'Marca el inicio de tu 2.º tramo para continuar.' : 'Marca el fin de tu break para continuar.';
    if (action == ClockAction.breakStart) return split ? 'Ya marcaste el fin de tu 1.er tramo.' : 'Ya usaste tu break de hoy.';
    return 'Esta marcación no está disponible en este momento.';
  }

  /// Nombre corto de cada casilla; en horario partido la pausa separa dos tramos.
  static String labelOf(ClockAction action, {bool split = false}) => switch (action) {
        ClockAction.clockIn => 'Entrada',
        ClockAction.breakStart => split ? 'Fin 1.er tramo' : 'Inicio break',
        ClockAction.breakEnd => split ? 'Inicio 2.º tramo' : 'Fin break',
        ClockAction.clockOut => 'Salida',
      };

  static const _icons = {
    ClockAction.clockIn: Icons.login_rounded,
    ClockAction.breakStart: Icons.free_breakfast_outlined,
    ClockAction.breakEnd: Icons.restaurant_rounded,
    ClockAction.clockOut: Icons.logout_rounded,
  };

  void _tap(BuildContext context, ClockAction action) {
    final time = timeOf(action, status.attendance);
    if (time != null) {
      showSnack(context, 'Ya marcaste ${labelOf(action, split: status.isSplit).toLowerCase()} a las $time.');
    } else if (status.actions.contains(action)) {
      onPunch(action);
    } else {
      showSnack(context, lockedReason(action, status), error: true);
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final scheme = theme.colorScheme;
    final dark = theme.brightness == Brightness.dark;
    final a = status.attendance;
    final started = a?.clockIn != null;
    final steps = status.punchSteps;
    final done = steps.where((x) => timeOf(x, a) != null).length;

    // Completa: verde · en curso: color de la marca · sin marcar: neutro
    final style = context.style;
    final green = style.classic ? (dark ? AppTheme.successGlow : AppTheme.success) : style.success;
    final (label, color, icon) = status.isNotScheduled
        ? (TodayStatus.notScheduledFallback, scheme.onSurfaceVariant, Icons.event_busy_rounded)
        : status.isDayComplete
        ? ('Marcación completa', green, Icons.task_alt_rounded)
        : started
            ? ('Marcación incompleta', scheme.primary, Icons.timelapse_rounded)
            : ('Sin marcaciones', scheme.onSurfaceVariant, Icons.schedule_rounded);

    return Container(
      decoration: BoxDecoration(
        color: theme.cardTheme.color,
        borderRadius: context.corner(AppTheme.radius),
        border: Border.all(color: scheme.outlineVariant.withValues(alpha: dark || !style.classic ? 1 : 0.35)),
        boxShadow: dark ? null : [BoxShadow(color: style.shadow.withValues(alpha: style.classic ? 0.08 : 0.05), blurRadius: 18, offset: const Offset(0, 6))],
      ),
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 14),
      child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        Row(children: [
          Container(
            width: 44,
            height: 44,
            decoration: BoxDecoration(color: color.withValues(alpha: 0.12), borderRadius: context.corner(8)),
            child: Icon(icon, color: color, size: 24),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text('Marcaciones de hoy', style: theme.textTheme.labelMedium?.copyWith(color: scheme.onSurfaceVariant)),
              Text(label, style: theme.textTheme.titleMedium?.copyWith(color: dark ? null : scheme.onSurface, fontWeight: FontWeight.w800)),
            ]),
          ),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
            decoration: BoxDecoration(color: color.withValues(alpha: 0.12), borderRadius: BorderRadius.circular(6)),
            child: Text('$done/${steps.length}', style: TextStyle(color: color, fontWeight: FontWeight.w800)),
          ),
        ]),
        const SizedBox(height: 12),
        // La línea de tiempo ya muestra el avance
        if (style.design.punch != PunchKind.line)
          ClipRRect(
            borderRadius: BorderRadius.circular(6),
            child: LinearProgressIndicator(
              value: done / steps.length,
              minHeight: 6,
              backgroundColor: scheme.outlineVariant.withValues(alpha: 0.35),
              valueColor: AlwaysStoppedAnimation(green),
            ),
          ),
        if (a != null && a.lateMinutes > 0)
          Padding(
            padding: const EdgeInsets.only(top: 8),
            child: Row(children: [
              Icon(Icons.warning_amber_rounded, size: 16, color: scheme.error),
              const SizedBox(width: 4),
              Text('${Fmt.minutes(a.lateMinutes)} de tardanza',
                  style: theme.textTheme.labelMedium?.copyWith(color: scheme.error, fontWeight: FontWeight.w600)),
            ]),
          ),
        if (status.scheduleBanner != null)
          Container(
            key: const Key('punch-not-scheduled'),
            margin: const EdgeInsets.only(top: 12),
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: style.classic ? scheme.primary.withValues(alpha: dark ? 0.16 : 0.06) : scheme.surfaceContainerHighest,
              borderRadius: context.corner(8),
            ),
            child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Icon(Icons.info_outline_rounded, size: 18, color: style.classic ? scheme.primary : scheme.onSurfaceVariant),
              const SizedBox(width: 8),
              Expanded(child: Text(status.scheduleBanner!, style: theme.textTheme.bodySmall?.copyWith(height: 1.35))),
            ]),
          ),
        const SizedBox(height: 16),
        if (style.design.punch != PunchKind.tiles)
          _PunchSteps(
            steps: steps,
            status: status,
            list: style.design.punch == PunchKind.list,
            onTap: (action) => _tap(context, action),
          )
        else
        Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
          for (final action in steps) ...[
            if (action != ClockAction.clockIn) const SizedBox(width: 10),
            Expanded(
              child: _PunchTile(
                key: Key('punch-${action.apiName}'),
                label: labelOf(action, split: status.isSplit),
                icon: _icons[action]!,
                time: timeOf(action, a),
                available: !status.isNotScheduled && status.actions.contains(action),
                onTap: () => _tap(context, action),
              ),
            ),
          ],
        ]),
      ]),
    );
  }
}

/// Marcaciones de las plantillas: línea de tiempo o lista, y debajo un botón grande por cada marcación que
/// el servidor ofrece. Los pasos también se tocan: explican qué falta, igual que las casillas.
class _PunchSteps extends StatelessWidget {
  const _PunchSteps({required this.steps, required this.status, required this.list, required this.onTap});

  final List<ClockAction> steps;
  final TodayStatus status;
  final bool list;
  final ValueChanged<ClockAction> onTap;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final scheme = theme.colorScheme;
    final style = context.style;
    final small = theme.textTheme.labelMedium;
    bool ready(ClockAction x) => !status.isNotScheduled && status.actions.contains(x) && PunchBoard.timeOf(x, status.attendance) == null;
    bool isDone(ClockAction x) => PunchBoard.timeOf(x, status.attendance) != null;
    final next = steps.where(ready).toList();

    Widget dot(ClockAction x) {
      final done = isDone(x), now = ready(x);
      return Container(
        width: 38,
        height: 38,
        decoration: BoxDecoration(
          color: done ? style.success : (now ? style.action : scheme.surfaceContainerHighest),
          shape: list ? BoxShape.rectangle : BoxShape.circle,
          borderRadius: list ? context.corner(8) : null,
        ),
        child: Icon(
          done ? Icons.check_rounded : PunchBoard._icons[x],
          size: 20,
          color: done ? AppTheme.foregroundOn(style.success) : (now ? style.onAction : scheme.onSurfaceVariant),
        ),
      );
    }

    Widget step(ClockAction x, {required Widget child}) {
      final time = PunchBoard.timeOf(x, status.attendance);
      final label = PunchBoard.labelOf(x, split: status.isSplit);
      return Semantics(
        key: Key('punch-${x.apiName}'),
        button: true,
        enabled: ready(x),
        label: time == null ? label : '$label, $time',
        excludeSemantics: true,
        onTap: () => onTap(x),
        child: InkWell(onTap: () => onTap(x), borderRadius: context.corner(8), child: child),
      );
    }

    Text name(ClockAction x) => Text(
          PunchBoard.labelOf(x, split: status.isSplit),
          textAlign: list ? TextAlign.start : TextAlign.center,
          maxLines: 2,
          style: (list ? theme.textTheme.bodyLarge : small)?.copyWith(
            color: isDone(x) || ready(x) ? scheme.onSurface : scheme.onSurfaceVariant,
            fontWeight: FontWeight.w600,
          ),
        );
    Widget time(ClockAction x) => FittedBox(
          fit: BoxFit.scaleDown,
          child: Text(
            PunchBoard.timeOf(x, status.attendance) ?? '—',
            style: (list ? theme.textTheme.titleSmall : small)?.copyWith(
              color: isDone(x) ? style.success : scheme.onSurfaceVariant,
              fontWeight: FontWeight.w800,
              fontFeatures: const [FontFeature.tabularFigures()],
            ),
          ),
        );
    Widget rail(bool visible, bool done) => Expanded(
          child: Container(height: 3, color: !visible ? Colors.transparent : (done ? style.success : scheme.surfaceContainerHighest)),
        );

    return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      if (list)
        for (final x in steps)
          step(
            x,
            child: Padding(
              padding: const EdgeInsets.symmetric(vertical: 5),
              child: Row(children: [dot(x), const SizedBox(width: 12), Expanded(child: name(x)), time(x)]),
            ),
          )
      else
        Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
          for (final (i, x) in steps.indexed)
            Expanded(
              child: step(
                x,
                child: Column(children: [
                  Row(children: [
                    rail(i > 0, isDone(x)),
                    dot(x),
                    rail(i < steps.length - 1, i < steps.length - 1 && isDone(steps[i + 1])),
                  ]),
                  const SizedBox(height: 6),
                  Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 3),
                    child: Column(children: [
                      // En una línea, para que las horas queden parejas; los tramos del horario partido van en dos
                      if (status.isSplit)
                        name(x)
                      else
                        SizedBox(
                          height: MediaQuery.textScalerOf(context).scale(18),
                          child: FittedBox(fit: BoxFit.scaleDown, child: name(x)),
                        ),
                      const SizedBox(height: 2),
                      time(x),
                    ]),
                  ),
                ]),
              ),
            ),
        ]),
      if (next.isNotEmpty) ...[
        const SizedBox(height: 14),
        Row(children: [
          for (final (i, x) in next.indexed) ...[
            if (i > 0) const SizedBox(width: 10),
            Expanded(
              child: FilledButton(
                key: Key('punch-now-${x.apiName}'),
                style: FilledButton.styleFrom(padding: const EdgeInsets.symmetric(horizontal: 8)),
                onPressed: () => onTap(x),
                child: FittedBox(
                  fit: BoxFit.scaleDown,
                  child: Row(mainAxisSize: MainAxisSize.min, children: [
                    Icon(PunchBoard._icons[x], size: 20),
                    const SizedBox(width: 8),
                    Text('${next.length == 1 ? 'Marcar ' : ''}${_buttonLabel(x, next.length == 1)}', maxLines: 1),
                  ]),
                ),
              ),
            ),
          ],
        ]),
      ],
    ]);
  }

  String _buttonLabel(ClockAction x, bool alone) {
    final label = PunchBoard.labelOf(x, split: status.isSplit);
    return alone ? label.toLowerCase() : label;
  }
}

class _PunchTile extends StatelessWidget {
  const _PunchTile({
    super.key,
    required this.label,
    required this.icon,
    required this.time,
    required this.available,
    required this.onTap,
  });

  final String label;
  final IconData icon;
  final String? time;
  final bool available;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final scheme = theme.colorScheme;
    final dark = theme.brightness == Brightness.dark;
    final done = time != null;
    // Hecha: verde · siguiente: color de la marca, relleno · bloqueada: gris suave
    final style = context.style;
    final green = style.classic ? (dark ? AppTheme.successGlow : AppTheme.successDeep) : style.success;
    final background = done
        ? (style.classic ? AppTheme.success : green).withValues(alpha: 0.12)
        : available
            ? style.action
            : scheme.onSurface.withValues(alpha: dark ? 0.08 : 0.04);
    final foreground = done
        ? green
        : available
            ? style.onAction
            : scheme.onSurfaceVariant.withValues(alpha: 0.45);
    final timeColor = done ? green : scheme.onSurfaceVariant.withValues(alpha: 0.6);

    return Semantics(
      button: true,
      enabled: available,
      label: done ? '$label, $time' : label,
      child: Column(children: [
        AspectRatio(
          aspectRatio: 1,
          child: DecoratedBox(
            decoration: BoxDecoration(
              borderRadius: context.corner(8),
              color: background,
              // Oscuro: verde translúcido con filo menta para que el check resalte sin encandilar
              border: done && dark ? Border.all(color: AppTheme.successGlow.withValues(alpha: 0.28)) : null,
              boxShadow: available && !done
                  ? [BoxShadow(color: style.action.withValues(alpha: 0.3), blurRadius: 10, offset: const Offset(0, 4))]
                  : null,
            ),
            child: Material(
              type: MaterialType.transparency,
              child: InkWell(
                borderRadius: context.corner(8),
                onTap: onTap,
                child: Icon(done ? Icons.check_circle_rounded : icon, color: foreground, size: 28),
              ),
            ),
          ),
        ),
        const SizedBox(height: 6),
        // Alto fijo de dos líneas: las horas quedan alineadas aunque una etiqueta se parta
        SizedBox(
          height: 28,
          child: Center(
            child: Text(label,
                textAlign: TextAlign.center,
                maxLines: 2,
                style: TextStyle(fontSize: 11.5, height: 1.15, fontWeight: FontWeight.w600, color: scheme.onSurface)),
          ),
        ),
        const SizedBox(height: 2),
        FittedBox(
          fit: BoxFit.scaleDown,
          child: Text(time ?? '--:--', maxLines: 1, style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: timeColor)),
        ),
      ]),
    );
  }
}
