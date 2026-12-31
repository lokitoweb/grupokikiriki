import 'package:flutter/material.dart';

import '../theme/app_design.dart';

/// Chip de estado reutilizado en historial y solicitudes.
class StatusChip extends StatelessWidget {
  const StatusChip({super.key, required this.status, required this.label});

  final String status;
  final String label;

  @override
  Widget build(BuildContext context) {
    final color = switch (status) {
      'present' || 'approved' => context.style.success,
      'late' || 'pending' || 'incomplete' || 'half_day' => context.style.warning,
      'absent' || 'rejected' => Theme.of(context).colorScheme.error,
      'excused' => context.style.info,
      _ => Theme.of(context).colorScheme.onSurfaceVariant,
    };
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(color: color.withValues(alpha: 0.12), borderRadius: BorderRadius.circular(6)),
      child: Text(label, style: TextStyle(color: color, fontSize: 12, fontWeight: FontWeight.w600)),
    );
  }
}
