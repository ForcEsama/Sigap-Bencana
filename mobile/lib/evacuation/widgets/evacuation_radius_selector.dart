import 'package:material_ui/material_ui.dart';

import '../evacuation_controller.dart';
import '../evacuation_style.dart';
import 'evacuation_choice_chip.dart';

/// The radius switch shown in the bottom sheet once a location is known.
///
/// It mirrors the risk map's study selector: four equal options, the active one
/// filled with the crimson accent. Keeping it inside the sheet means the map
/// chrome stays as light as the risk map's.
class EvacuationRadiusSelector extends StatelessWidget {
  const EvacuationRadiusSelector({required this.controller, super.key});

  final EvacuationController controller;

  static const List<int> _radii = [5, 10, 25, 50];

  @override
  Widget build(BuildContext context) {
    final selected = controller.radiusKm.round();

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const Row(
          children: [
            Icon(Icons.radar_rounded, size: 14, color: EvacuationStyle.muted),
            SizedBox(width: 6),
            Text(
              'Radius pencarian',
              style: TextStyle(
                fontSize: 11,
                fontWeight: FontWeight.w600,
                color: EvacuationStyle.muted,
              ),
            ),
          ],
        ),
        const SizedBox(height: 6),
        Row(
          children: [
            for (var index = 0; index < _radii.length; index++) ...[
              if (index > 0) const SizedBox(width: 8),
              Expanded(
                child: EvacuationChoiceChip(
                  label: '${_radii[index]} km',
                  selected: selected == _radii[index],
                  onTap: controller.isDetectingLocation
                      ? null
                      : () => controller.changeRadius(_radii[index].toDouble()),
                ),
              ),
            ],
          ],
        ),
      ],
    );
  }
}
