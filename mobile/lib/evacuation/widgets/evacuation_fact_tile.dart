import 'package:material_ui/material_ui.dart';

import '../evacuation_style.dart';

/// A quiet label/value block used for the details and route sheets.
class EvacuationFactTile extends StatelessWidget {
  const EvacuationFactTile({
    required this.label,
    required this.value,
    super.key,
  });

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      decoration: BoxDecoration(
        color: EvacuationStyle.fieldBackground,
        borderRadius: BorderRadius.circular(EvacuationStyle.fieldRadius),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisSize: MainAxisSize.min,
        children: [
          Text(
            label,
            style: const TextStyle(fontSize: 11, color: EvacuationStyle.muted),
          ),
          const SizedBox(height: 3),
          Text(
            value,
            style: const TextStyle(
              fontSize: 13.5,
              fontWeight: FontWeight.w600,
              color: EvacuationStyle.ink,
              height: 1.25,
            ),
          ),
        ],
      ),
    );
  }
}

/// Lays [EvacuationFactTile]s out in two responsive columns.
class EvacuationFactGrid extends StatelessWidget {
  const EvacuationFactGrid({required this.children, super.key});

  final List<Widget> children;

  @override
  Widget build(BuildContext context) {
    return LayoutBuilder(
      builder: (context, constraints) {
        final tileWidth = (constraints.maxWidth - 8) / 2;
        return Wrap(
          spacing: 8,
          runSpacing: 8,
          children: [
            for (final child in children)
              SizedBox(width: tileWidth, child: child),
          ],
        );
      },
    );
  }
}
