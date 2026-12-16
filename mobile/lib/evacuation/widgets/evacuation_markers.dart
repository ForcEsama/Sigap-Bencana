import 'package:material_ui/material_ui.dart';

import '../evacuation_style.dart';

/// The map pin for a verified evacuation post.
class EvacuationPostMarker extends StatelessWidget {
  const EvacuationPostMarker({required this.onTap, super.key});

  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Semantics(
      button: true,
      label: 'Tempat evakuasi',
      child: GestureDetector(
        behavior: HitTestBehavior.opaque,
        onTap: onTap,
        child: const _PinBody(
          background: EvacuationStyle.accent,
          icon: Icons.home_rounded,
        ),
      ),
    );
  }
}

/// The map marker for a planning candidate (TEA), which is intentionally not a
/// verified evacuation point.
class EvacuationCandidateMarker extends StatelessWidget {
  const EvacuationCandidateMarker({required this.onTap, super.key});

  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Semantics(
      button: true,
      label: 'Kandidat TEA, belum diverifikasi',
      child: GestureDetector(
        behavior: HitTestBehavior.opaque,
        onTap: onTap,
        child: const Center(
          child: DecoratedBox(
            decoration: BoxDecoration(
              color: Color(0xFFFFCA28),
              shape: BoxShape.circle,
              boxShadow: [
                BoxShadow(
                  color: Color(0x44000000),
                  blurRadius: 5,
                  offset: Offset(0, 1),
                ),
              ],
            ),
            child: SizedBox(
              width: 28,
              height: 28,
              child: Icon(Icons.flag_rounded, size: 16, color: Colors.white),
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
  const _PinBody({required this.background, required this.icon});

  final Color background;
  final IconData icon;

  @override
  Widget build(BuildContext context) {
    return Center(
      child: SizedBox(
        width: 34,
        height: 40,
        child: Stack(
          alignment: Alignment.topCenter,
          children: [
            // White halo keeps the pin readable over satellite and dark tiles.
            const Icon(Icons.location_on, size: 40, color: Colors.white),
            Icon(Icons.location_on, size: 34, color: background),
            Positioned(
              top: 8,
              child: Icon(icon, size: 13, color: Colors.white),
            ),
          ],
        ),
      ),
    );
  }
}
