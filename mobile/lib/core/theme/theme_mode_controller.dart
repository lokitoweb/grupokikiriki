import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../config/app_config_controller.dart';
import '../providers.dart';
import 'app_design.dart';

/// Modo claro / oscuro / del sistema, guardado en el teléfono. Mientras la persona no elija, el de la
/// plantilla: claro en todas menos en «Noche de brasas».
class ThemeModeController extends Notifier<ThemeMode> {
  static const _key = 'theme_mode';

  @override
  ThemeMode build() {
    final saved = ref.read(sharedPreferencesProvider).getString(_key);
    final design = AppDesign.of(ref.watch(appConfigProvider.select((s) => s.config.branding.appDesign)));
    return ThemeMode.values.firstWhere((m) => m.name == saved, orElse: () => design.dark ? ThemeMode.dark : ThemeMode.light);
  }

  Future<void> set(ThemeMode mode) async {
    state = mode;
    await ref.read(sharedPreferencesProvider).setString(_key, mode.name);
  }
}

final themeModeProvider = NotifierProvider<ThemeModeController, ThemeMode>(ThemeModeController.new);
