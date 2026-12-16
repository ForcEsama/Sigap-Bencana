import 'package:material_ui/material_ui.dart';

import '../evacuation_style.dart';

/// A compact selectable control shared by the radius row and the filter sheet.
///
/// It mirrors the risk map's mode buttons: a filled accent surface for the
/// active choice and a quiet white surface for the rest.
class EvacuationChoiceChip extends StatelessWidget {
  const EvacuationChoiceChip({
    required this.label,
    required this.selected,
    required this.onTap,
    this.icon,
    super.key,
  });

  final String label;
  final bool selected;
  final VoidCallback? onTap;
  final IconData? icon;

  @override
  Widget build(BuildContext context) {
    final enabled = onTap != null;

    return Semantics(
      button: true,
      selected: selected,
      enabled: enabled,
      child: Material(
        color: selected ? EvacuationStyle.accent : EvacuationStyle.surface,
        borderRadius: BorderRadius.circular(EvacuationStyle.chipRadius),
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: onTap,
          child: Container(
            constraints: const BoxConstraints(minHeight: 44, minWidth: 44),
            padding: const EdgeInsets.symmetric(horizontal: 10),
            decoration: BoxDecoration(
              borderRadius: BorderRadius.circular(EvacuationStyle.chipRadius),
              border: Border.all(
                color: selected
                    ? EvacuationStyle.accent
                    : EvacuationStyle.fieldBorder,
              ),
            ),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                if (icon != null) ...[
                  Icon(
                    icon,
                    size: 15,
                    color: selected
                        ? Colors.white
                        : enabled
                        ? EvacuationStyle.mutedDark
                        : EvacuationStyle.muted.withValues(alpha: 0.5),
                  ),
                  const SizedBox(width: 6),
                ],
                Flexible(
                  child: Text(
                    label,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    textAlign: TextAlign.center,
                    style: TextStyle(
                      fontSize: 11.5,
                      fontWeight: selected ? FontWeight.w600 : FontWeight.w500,
                      color: selected
                          ? Colors.white
                          : enabled
                          ? EvacuationStyle.ink
                          : EvacuationStyle.muted.withValues(alpha: 0.6),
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
