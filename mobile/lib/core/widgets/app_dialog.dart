import 'package:flutter/material.dart';

import '../theme/app_design.dart';

/// Ventana de confirmación o formulario corto. En las plantillas va todo centrado; en el diseño
/// clásico es el [AlertDialog] de siempre. Mismos parámetros en los dos casos.
class AppDialog extends StatelessWidget {
  const AppDialog({
    super.key,
    this.icon,
    this.title,
    this.content,
    this.actions,
    this.actionsPadding,
    this.scrollable = false,
  });

  final Widget? icon;
  final Widget? title;
  final Widget? content;
  final List<Widget>? actions;
  final EdgeInsetsGeometry? actionsPadding;
  final bool scrollable;

  @override
  Widget build(BuildContext context) {
    final classic = context.style.classic;
    Widget? centered(Widget? child) => child == null || classic
        ? child
        : DefaultTextStyle.merge(textAlign: TextAlign.center, child: SizedBox(width: double.maxFinite, child: child));

    return AlertDialog(
      icon: icon,
      title: centered(title),
      content: centered(content),
      actions: actions,
      actionsPadding: actionsPadding,
      actionsAlignment: classic ? null : MainAxisAlignment.center,
      actionsOverflowAlignment: classic ? null : OverflowBarAlignment.center,
      actionsOverflowButtonSpacing: classic ? null : 8,
      scrollable: scrollable,
    );
  }
}
