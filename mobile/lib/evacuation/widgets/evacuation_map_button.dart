import 'package:material_ui/material_ui.dart';

import '../evacuation_style.dart';

/// A circular icon button used by the floating map chrome.
///
/// The default look matches the risk map's location button: a white circle with
/// the crimson icon and a small lift. Header variants reuse the same shape with
/// a tinted background instead of a shadow.
class EvacuationMapButton extends StatelessWidget {
  const EvacuationMapButton({
    required this.icon,
    required this.label,
    required this.onPressed,
    this.size = 44,
    this.background = EvacuationStyle.surface,
    this.iconColor = EvacuationStyle.accent,
    this.borderColor,
    this.elevation = 3,
    this.loading = false,
    super.key,
  });

  final IconData icon;
  final String label;
  final VoidCallback? onPressed;
  final double size;
  final Color background;
  final Color iconColor;
  final Color? borderColor;
  final double elevation;
  final bool loading;

  @override
  Widget build(BuildContext context) {
    return Tooltip(
      message: label,
      child: Material(
        color: background,
        shape: CircleBorder(
          side: BorderSide(color: borderColor ?? Colors.transparent),
        ),
        elevation: elevation,
        shadowColor: const Color(0x33000000),
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: onPressed,
          customBorder: const CircleBorder(),
          child: SizedBox(
            width: size,
            height: size,
            child: Center(
              child: loading
                  ? SizedBox(
                      width: size * 0.42,
                      height: size * 0.42,
                      child: CircularProgressIndicator(
                        strokeWidth: 2.2,
                        color: iconColor,
                      ),
                    )
                  : Icon(icon, color: iconColor, size: size * 0.5),
            ),
          ),
        ),
      ),
    );
  }
}

/// The labelled "my location" action anchored above the bottom sheet.
///
/// A visible label makes the page's primary action obvious to users who do not
/// recognise the crosshair icon, while keeping the same white Material surface
/// and soft lift as the risk map's circular button.
class EvacuationLocationButton extends StatelessWidget {
  const EvacuationLocationButton({
    required this.label,
    required this.onPressed,
    this.loading = false,
    super.key,
  });

  final String label;
  final VoidCallback? onPressed;
  final bool loading;

  @override
  Widget build(BuildContext context) {
    return Tooltip(
      message: label,
      child: Material(
        color: EvacuationStyle.surface,
        shape: const StadiumBorder(),
        elevation: 3,
        shadowColor: const Color(0x33000000),
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: onPressed,
          customBorder: const StadiumBorder(),
          child: Container(
            height: 46,
            padding: const EdgeInsets.symmetric(horizontal: 14),
            decoration: BoxDecoration(
              borderRadius: BorderRadius.circular(23),
              border: Border.all(color: EvacuationStyle.fieldBorder),
            ),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                if (loading)
                  const SizedBox(
                    width: 18,
                    height: 18,
                    child: CircularProgressIndicator(
                      strokeWidth: 2.2,
                      color: EvacuationStyle.accent,
                    ),
                  )
                else
                  const Icon(
                    Icons.my_location_rounded,
                    size: 18,
                    color: EvacuationStyle.accent,
                  ),
                const SizedBox(width: 8),
                Flexible(
                  child: Text(
                    label,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      fontSize: 12.5,
                      fontWeight: FontWeight.w600,
                      color: EvacuationStyle.ink,
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
