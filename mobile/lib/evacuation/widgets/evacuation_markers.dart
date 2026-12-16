import 'package:material_ui/material_ui.dart';

import '../evacuation_style.dart';

/// The map pin for a verified evacuation post.
class EvacuationPostMarker extends StatelessWidget {
  const EvacuationPostMarker({
    required this.onTap,
    this.isSelected = false,
    super.key,
  });

  final VoidCallback onTap;
  final bool isSelected;

  @override
  Widget build(BuildContext context) {
    return Semantics(
      button: true,
      selected: isSelected,
      label: isSelected ? 'Tempat evakuasi terpilih' : 'Tempat evakuasi',
      child: GestureDetector(
        behavior: HitTestBehavior.opaque,
        onTap: onTap,
        child: _PinBody(
          background: EvacuationStyle.accent,
          icon: Icons.home_rounded,
          isSelected: isSelected,
        ),
      ),
    );
  }
}

/// The map marker for a planning candidate (TEA), which is intentionally not a
/// verified evacuation point.
class EvacuationCandidateMarker extends StatelessWidget {
  const EvacuationCandidateMarker({
    required this.onTap,
    this.isSelected = false,
    super.key,
  });

  final VoidCallback onTap;
  final bool isSelected;

  @override
  Widget build(BuildContext context) {
    return Semantics(
      button: true,
      selected: isSelected,
      label: isSelected
          ? 'Kandidat TEA terpilih, belum diverifikasi'
          : 'Kandidat TEA, belum diverifikasi',
      child: GestureDetector(
        behavior: HitTestBehavior.opaque,
        onTap: onTap,
        child: Center(
          child: AnimatedScale(
            scale: isSelected ? 1.24 : 1.0,
            duration: const Duration(milliseconds: 180),
            curve: Curves.easeOutBack,
            child: Stack(
              alignment: Alignment.center,
              children: [
                if (isSelected)
                  Container(
                    width: 44,
                    height: 44,
                    decoration: BoxDecoration(
                      color: const Color(0xFFFFCA28).withValues(alpha: 0.28),
                      shape: BoxShape.circle,
                      border: Border.all(
                        color: const Color(0xFFD97706),
                        width: 2,
                      ),
                    ),
                  ),
                DecoratedBox(
                  decoration: BoxDecoration(
                    color: const Color(0xFFFFCA28),
                    shape: BoxShape.circle,
                    border: isSelected
                        ? Border.all(color: Colors.white, width: 2.5)
                        : null,
                    boxShadow: const [
                      BoxShadow(
                        color: Color(0x44000000),
                        blurRadius: 6,
                        offset: Offset(0, 2),
                      ),
                    ],
                  ),
                  child: const SizedBox(
                    width: 28,
                    height: 28,
                    child: Icon(
                      Icons.flag_rounded,
                      size: 16,
                      color: Colors.white,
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

/// The blue "my location" dot, drawn above the evacuation markers.
class CurrentLocationMarker extends StatelessWidget {
  const CurrentLocationMarker({super.key});

  @override
  Widget build(BuildContext context) {
    return Semantics(
      label: 'Lokasi saya',
      child: Center(
        child: Container(
          width: 20,
          height: 20,
          decoration: BoxDecoration(
            color: EvacuationStyle.currentLocation,
            shape: BoxShape.circle,
            border: Border.all(color: Colors.white, width: 3),
            boxShadow: [
              BoxShadow(
                color: EvacuationStyle.currentLocation.withValues(alpha: 0.27),
                blurRadius: 0,
                spreadRadius: 7,
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _PinBody extends StatelessWidget {
  const _PinBody({
    required this.background,
    required this.icon,
    required this.isSelected,
  });

  final Color background;
  final IconData icon;
  final bool isSelected;

  @override
  Widget build(BuildContext context) {
    return Center(
      child: AnimatedScale(
        scale: isSelected ? 1.24 : 1.0,
        duration: const Duration(milliseconds: 180),
        curve: Curves.easeOutBack,
        alignment: Alignment.bottomCenter,
        child: SizedBox(
          width: 48,
          height: 48,
          child: Stack(
            alignment: Alignment.center,
            children: [
              if (isSelected)
                Positioned(
                  bottom: 2,
                  child: Container(
                    width: 24,
                    height: 12,
                    decoration: BoxDecoration(
                      color: background.withValues(alpha: 0.26),
                      borderRadius: BorderRadius.circular(999),
                      border: Border.all(color: background, width: 1.5),
                    ),
                  ),
                ),
              Positioned(
                top: 2,
                child: SizedBox(
                  width: 34,
                  height: 40,
                  child: Stack(
                    alignment: Alignment.topCenter,
                    children: [
                      // White halo keeps the pin readable over satellite and dark tiles.
                      const Icon(
                        Icons.location_on,
                        size: 40,
                        color: Colors.white,
                      ),
                      Icon(Icons.location_on, size: 34, color: background),
                      Positioned(
                        top: 8,
                        child: Icon(
                          isSelected ? Icons.check_rounded : icon,
                          size: 13,
                          color: Colors.white,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
