import 'package:material_ui/material_ui.dart';

import '../risk_map_style.dart';

/// The opaque search strip and settings button that sit at the top of the map.
///
/// Both are plain Flutter widgets now, but the layout matches the previous
/// in-map controls: the filter sheet is rendered later in the same [Stack], so
/// it slides over them exactly like before.
class RiskMapTopBar extends StatelessWidget {
  const RiskMapTopBar({required this.onOpenSettings, super.key});

  final VoidCallback onOpenSettings;

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        const Expanded(child: _SearchField()),
        const SizedBox(width: 12),
        _SettingsButton(onPressed: onOpenSettings),
      ],
    );
  }
}

class _SearchField extends StatelessWidget {
  const _SearchField();

  @override
  Widget build(BuildContext context) {
    return Container(
      height: 54,
      padding: const EdgeInsets.symmetric(horizontal: 14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: RiskMapStyle.searchBorder),
        boxShadow: RiskMapStyle.softShadow,
      ),
      child: const Row(
        children: [
          Icon(Icons.place_outlined, size: 28, color: Colors.black),
          SizedBox(width: 10),
          Expanded(
            child: Text(
              'Cari Lokasi...',
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(fontSize: 18, color: Colors.black),
            ),
          ),
        ],
      ),
    );
  }
}

class _SettingsButton extends StatelessWidget {
  const _SettingsButton({required this.onPressed});

  final VoidCallback onPressed;

  @override
  Widget build(BuildContext context) {
    return Tooltip(
      message: 'Pengaturan peta',
      child: SizedBox(
        width: 56,
        height: 56,
        child: Material(
          color: Colors.white,
          shape: const CircleBorder(),
          elevation: 3,
          shadowColor: const Color(0x33000000),
          clipBehavior: Clip.antiAlias,
          child: InkWell(
            onTap: onPressed,
            customBorder: const CircleBorder(),
            child: const Center(
              child: Icon(Icons.tune, size: 27, color: Colors.black),
            ),
          ),
        ),
      ),
    );
  }
}
