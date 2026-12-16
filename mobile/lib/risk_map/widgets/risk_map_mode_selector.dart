import 'package:material_ui/material_ui.dart';

import '../risk_map_models.dart';
import '../risk_map_style.dart';

/// The "IRBI 2025" / "InaRISK spasial" study switch under the search strip.
class RiskMapModeSelector extends StatelessWidget {
  const RiskMapModeSelector({
    required this.mode,
    required this.irbiLabel,
    required this.onSelect,
    super.key,
  });

  final RiskMapMode mode;
  final String irbiLabel;
  final ValueChanged<RiskMapMode> onSelect;

  @override
  Widget build(BuildContext context) {
    return Wrap(
      spacing: 6,
      runSpacing: 6,
      children: [
        _ModeButton(
          label: irbiLabel,
          active: mode == RiskMapMode.irbi,
          onPressed: () => onSelect(RiskMapMode.irbi),
        ),
        _ModeButton(
          label: 'InaRISK spasial',
          active: mode == RiskMapMode.inaRisk,
          onPressed: () => onSelect(RiskMapMode.inaRisk),
        ),
      ],
    );
  }
}

class _ModeButton extends StatelessWidget {
  const _ModeButton({
    required this.label,
    required this.active,
    required this.onPressed,
  });

  final String label;
  final bool active;
  final VoidCallback onPressed;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: active ? RiskMapStyle.accent : Colors.white,
      borderRadius: BorderRadius.circular(9),
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onPressed,
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 9),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(9),
            border: Border.all(
              color: active ? RiskMapStyle.accent : RiskMapStyle.inactiveBorder,
            ),
            boxShadow: RiskMapStyle.modeShadow,
          ),
          child: Text(
            label,
            style: TextStyle(
              fontSize: 12,
              fontWeight: FontWeight.w600,
              color: active ? Colors.white : RiskMapStyle.inactiveText,
            ),
          ),
        ),
      ),
    );
  }
}
