import 'package:material_ui/material_ui.dart';

import '../evacuation_style.dart';

/// A raised off-white panel used by the map chrome and the sheets.
///
/// Every floating surface on the evacuation page is built from this one widget
/// so the radius, hairline border and shadow stay identical to the risk map.
class EvacuationSurface extends StatelessWidget {
  const EvacuationSurface({
    required this.child,
    this.padding = EdgeInsets.zero,
    this.radius = EvacuationStyle.cardRadius,
    this.color = EvacuationStyle.surface,
    this.borderColor = EvacuationStyle.hairline,
    this.shadows = EvacuationStyle.softShadow,
    super.key,
  });

  final Widget child;
  final EdgeInsetsGeometry padding;
  final double radius;
  final Color color;
  final Color? borderColor;
  final List<BoxShadow> shadows;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: padding,
      decoration: BoxDecoration(
        color: color,
        borderRadius: BorderRadius.circular(radius),
        border: borderColor == null ? null : Border.all(color: borderColor!),
        boxShadow: shadows,
      ),
      child: child,
    );
  }
}
