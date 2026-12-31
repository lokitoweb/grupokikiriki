import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/theme/app_design.dart';
import '../../../core/config/app_config_controller.dart';
import '../../../core/theme/app_theme.dart';
import '../../announcements/presentation/announcement_providers.dart';
import '../../auth/presentation/auth_controller.dart';
import '../../benefits/presentation/benefit_providers.dart';
import '../../company_docs/presentation/company_document_providers.dart';

/// Accesos directos de Inicio. Cada uno aparece solo si la empresa tiene
/// activo su módulo (se administra en el panel: Empresas › Módulos).
class QuickActions extends ConsumerWidget {
  const QuickActions({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final scheme = Theme.of(context).colorScheme;
    final docsOn = ref.watch(companyDocumentsEnabledProvider);
    final pendingDocs = docsOn ? (ref.watch(documentLibraryProvider).value?.pendingAcknowledgement ?? 0) : 0;
    final requestsOn = ref.watch(appConfigProvider.select((s) => s.config.modules.requests));
    final newsOn = ref.watch(announcementsEnabledProvider);
    final unreadNews = newsOn ? (ref.watch(announcementFeedProvider).value?.unread ?? 0) : 0;

    // En orden de importancia: se muestran las primeras 4 (grilla 2x2, sin
    // huecos). Lo demás sigue en Mi perfil y en las pestañas.
    final actions = <_Action>[
      if (requestsOn) const _Action('Pedir', 'Vacaciones', Icons.beach_access_rounded, AppTheme.success, '/requests/new?type=vacation'),
      if (ref.watch(authControllerProvider.select((s) => s.user?.canCreateRequisitions ?? false)))
        const _Action('Pedir', 'Requerimiento', Icons.shopping_cart_rounded, Color(0xFF7C3AED), '/requisitions'),
      if (newsOn) _Action('Ver', 'Comunicados', Icons.campaign_rounded, const Color(0xFFF59E0B), '/announcements', badge: unreadNews),
      _Action('Mis', 'Horas extras', Icons.more_time_rounded, scheme.primary, '/overtime'),
      if (ref.watch(benefitsEnabledProvider)) const _Action('Mis', 'Beneficios', Icons.card_giftcard_rounded, Color(0xFF0EA5A4), '/benefits'),
      if (docsOn) _Action('Ver', 'Documentos', Icons.folder_copy_rounded, Color.lerp(scheme.primary, Colors.black, 0.2)!, '/company-documents', badge: pendingDocs),
    ];
    final visible = visibleQuickActions(actions);
    if (visible.isEmpty) return const SizedBox.shrink();

    final kind = context.style.design.quick;
    if (kind != QuickKind.cards) return Padding(padding: const EdgeInsets.only(bottom: 16), child: _DesignActions(kind: kind, actions: visible));

    return Padding(
      padding: const EdgeInsets.only(bottom: 16),
      // Alto fijo (no proporción): con letra grande o pantallas angostas no se desborda
      child: GridView(
        shrinkWrap: true,
        physics: const NeverScrollableScrollPhysics(),
        gridDelegate: SliverGridDelegateWithFixedCrossAxisCount(
          crossAxisCount: 2,
          mainAxisSpacing: 12,
          crossAxisSpacing: 12,
          mainAxisExtent: 112 + 28 * (MediaQuery.textScalerOf(context).scale(1) - 1).clamp(0, 2),
        ),
        children: [for (final a in visible) _ActionTile(action: a)],
      ),
    );
  }
}

class _Action {
  const _Action(this.verb, this.label, this.icon, this.color, this.route, {this.badge = 0});

  final String verb;
  final String label;
  final IconData icon;
  final Color color;
  final String route;
  final int badge;
}

/// Tarjeta blanca: ícono en un recuadro suave de su color, verbo y nombre.
class _ActionTile extends StatelessWidget {
  const _ActionTile({required this.action});

  final _Action action;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final scheme = theme.colorScheme;
    final a = action;

    return Card(
      margin: EdgeInsets.zero,
      child: InkWell(
        key: Key('quick-${a.label}'),
        borderRadius: context.corner(AppTheme.radius),
        onTap: () => context.push(a.route),
        child: Container(
          // Filo de color a la izquierda: identifica el acceso sin recargar la tarjeta
          decoration: BoxDecoration(border: Border(left: BorderSide(color: a.color, width: 3))),
          padding: const EdgeInsets.fromLTRB(13, 14, 14, 14),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Row(children: [
              Container(
                width: 38,
                height: 38,
                decoration: BoxDecoration(color: a.color.withValues(alpha: 0.12), borderRadius: context.corner(8)),
                child: Icon(a.icon, color: a.color, size: 22),
              ),
              const Spacer(),
              if (a.badge > 0)
                Badge(label: Text(a.badge > 99 ? '99+' : '${a.badge}'))
              else
                Icon(Icons.arrow_forward_rounded, size: 18, color: scheme.onSurfaceVariant.withValues(alpha: 0.6)),
            ]),
            const Spacer(),
            Text(a.verb, style: theme.textTheme.labelMedium?.copyWith(color: scheme.onSurfaceVariant)),
            FittedBox(
              fit: BoxFit.scaleDown,
              alignment: Alignment.centerLeft,
              child: Text(a.label, maxLines: 1, style: theme.textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w800)),
            ),
          ]),
        ),
      ),
    );
  }
}

/// Los mismos accesos en las plantillas: cuatro en fila, dos por fila o en lista, con el color de la marca.
class _DesignActions extends StatelessWidget {
  const _DesignActions({required this.kind, required this.actions});

  final QuickKind kind;
  final List<_Action> actions;

  static Widget _oneLine(String text, TextStyle? style, [Alignment alignment = Alignment.center]) => FittedBox(
        fit: BoxFit.scaleDown,
        alignment: alignment,
        child: Text(text, maxLines: 1, style: style),
      );

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final scheme = theme.colorScheme;
    final name = theme.textTheme.titleSmall?.copyWith(fontWeight: FontWeight.w700);
    Widget icon(_Action a) => Badge(
          isLabelVisible: a.badge > 0,
          label: Text(a.badge > 99 ? '99+' : '${a.badge}'),
          child: Icon(a.icon, color: scheme.primary, size: 24),
        );
    Widget boxed(_Action a) => Container(
          width: 38,
          height: 38,
          alignment: Alignment.center,
          decoration: BoxDecoration(color: scheme.primaryContainer, borderRadius: context.corner(8)),
          child: icon(a),
        );
    Widget tap(_Action a, Widget child) => InkWell(key: Key('quick-${a.label}'), onTap: () => context.push(a.route), child: child);

    switch (kind) {
      case QuickKind.row:
        return Row(children: [
          for (final (i, a) in actions.indexed) ...[
            if (i > 0) const SizedBox(width: 8),
            Expanded(
              child: Card(
                child: tap(
                  a,
                  Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 13),
                    child: Column(children: [icon(a), const SizedBox(height: 8), SizedBox(height: 18, child: _oneLine(a.label, name?.copyWith(fontSize: 11.5)))]),
                  ),
                ),
              ),
            ),
          ],
        ]);
      case QuickKind.list:
        return Card(
          child: Column(children: [
            for (final (i, a) in actions.indexed) ...[
              if (i > 0) const Divider(),
              ListTile(
                key: Key('quick-${a.label}'),
                leading: boxed(a),
                title: Text(a.label, style: name?.copyWith(fontSize: 15)),
                trailing: const Icon(Icons.chevron_right_rounded),
                onTap: () => context.push(a.route),
              ),
            ],
          ]),
        );
      case QuickKind.cards || QuickKind.compact:
        return Column(children: [
          for (var i = 0; i < actions.length; i += 2) ...[
            if (i > 0) const SizedBox(height: 10),
            Row(children: [
              for (final (j, a) in actions.skip(i).take(2).indexed) ...[
                if (j > 0) const SizedBox(width: 10),
                Expanded(
                  child: Card(
                    child: tap(
                      a,
                      Padding(
                        padding: const EdgeInsets.all(12),
                        child: Row(children: [
                          boxed(a),
                          const SizedBox(width: 10),
                          Expanded(child: _oneLine(a.label, name, Alignment.centerLeft)),
                        ]),
                      ),
                    ),
                  ),
                ),
              ],
            ]),
          ],
        ]);
    }
  }
}

/// Máximo 4 accesos y siempre en número par: la grilla de 2 columnas nunca
/// deja una tarjeta sola con un espacio vacío al lado.
@visibleForTesting
List<T> visibleQuickActions<T>(List<T> actions, {int max = 4}) {
  final count = actions.length >= max ? max : actions.length - actions.length % 2;
  return actions.take(count < 2 ? actions.length.clamp(0, 1) : count).toList();
}
