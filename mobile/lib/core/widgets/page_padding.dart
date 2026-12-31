import 'dart:math';

import 'package:flutter/widgets.dart';

/// Margen de las pantallas con scroll: 16 a los costados y aire al final que
/// suma la barra del sistema (gestos o botones). Con un `padding` explícito el
/// ListView ya no agrega el borde seguro de abajo, y el último elemento
/// quedaba pegado o tapado por la barra de navegación del teléfono.
EdgeInsets pagePadding(BuildContext context, {double top = 16, double horizontal = 16, double bottom = 32}) =>
    EdgeInsets.fromLTRB(_side(context, horizontal), top, _side(context, horizontal), bottom + MediaQuery.paddingOf(context).bottom);

/// En tablets y con el celular echado, el contenido va centrado en una columna cómoda de leer.
double _side(BuildContext context, double horizontal) => max(horizontal, (MediaQuery.sizeOf(context).width - 640) / 2 + horizontal);
