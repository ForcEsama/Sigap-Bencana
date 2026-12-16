import 'package:material_ui/material_ui.dart';

import '../evacuation_format.dart';
import '../evacuation_route.dart';
import '../evacuation_style.dart';
import 'evacuation_fact_tile.dart';

/// The route stack of the bottom sheet: distance, estimate and navigation.
class EvacuationRouteSheet extends StatelessWidget {
  const EvacuationRouteSheet({
    required this.route,
    required this.dragHandle,
    required this.scrollController,
    required this.onOpenNavigation,
    required this.onBack,
    required this.onDismiss,
    required this.onClear,
    super.key,
  });

  final EvacuationRoute route;
  final Widget dragHandle;
  final ScrollController scrollController;
  final VoidCallback? onOpenNavigation;
  final VoidCallback onBack;
  final VoidCallback onDismiss;
  final VoidCallback onClear;

  @override
  Widget build(BuildContext context) {
    return Container(
      decoration: const BoxDecoration(
        color: EvacuationStyle.sheetBackground,
        borderRadius: BorderRadius.vertical(
          top: Radius.circular(EvacuationStyle.sheetRadius),
        ),
        boxShadow: EvacuationStyle.sheetShadow,
      ),
      child: Column(
        children: [
          dragHandle,
          Expanded(
            child: SingleChildScrollView(
              controller: scrollController,
              padding: EdgeInsets.fromLTRB(
                18,
                0,
                18,
                24 + MediaQuery.viewPaddingOf(context).bottom,
              ),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Container(
                        width: 34,
                        height: 34,
                        decoration: const BoxDecoration(
                          color: EvacuationStyle.accentSoft,
                          shape: BoxShape.circle,
                        ),
                        child: const Icon(
                          Icons.route_rounded,
                          size: 18,
                          color: EvacuationStyle.accent,
                        ),
                      ),
                      const SizedBox(width: 10),
                      const Expanded(
                        child: Text(
                          'Rute jalan',
                          style: TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w600,
                            color: EvacuationStyle.muted,
                          ),
                        ),
                      ),
                      IconButton(
                        onPressed: onClear,
                        tooltip: 'Hapus rute dari peta',
                        constraints: const BoxConstraints.tightFor(
                          width: 44,
                          height: 44,
                        ),
                        padding: EdgeInsets.zero,
                        icon: const Icon(
                          Icons.close_rounded,
                          size: 20,
                          color: EvacuationStyle.mutedDark,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 6),
                  Text(
                    route.post.name,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      fontSize: 18,
                      fontWeight: FontWeight.w700,
                      color: EvacuationStyle.ink,
                      height: 1.25,
                    ),
                  ),
                  const SizedBox(height: 14),
                  EvacuationFactGrid(
                    children: [
                      EvacuationFactTile(
                        label: 'Jarak tempuh',
                        value:
                            '${evacuationRouteDistance(route.distanceKm)} km',
                      ),
                      EvacuationFactTile(
                        label: 'Estimasi waktu',
                        value: '${route.durationMinutes} menit',
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  Text(
                    'Dihitung oleh ${route.provider}. Garis merah pada peta '
                    'menunjukkan rute jalan, bukan jarak garis lurus.',
                    style: const TextStyle(
                      fontSize: 11,
                      color: EvacuationStyle.muted,
                      height: 1.4,
                    ),
                  ),
                  const SizedBox(height: 18),
                  if (onOpenNavigation != null)
                    SizedBox(
                      width: double.infinity,
                      height: 48,
                      child: FilledButton.icon(
                        onPressed: onOpenNavigation,
                        icon: const Icon(Icons.navigation_rounded, size: 19),
                        label: const Text('Buka navigasi'),
                        style: FilledButton.styleFrom(
                          backgroundColor: EvacuationStyle.accent,
                          foregroundColor: Colors.white,
                          textStyle: const TextStyle(
                            fontSize: 13.5,
                            fontWeight: FontWeight.w600,
                          ),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(12),
                          ),
                        ),
                      ),
                    )
                  else
                    const Text(
                      'Lokasi Anda belum aktif, jadi navigasi eksternal belum '
                      'bisa dibuka.',
                      style: TextStyle(
                        fontSize: 11,
                        color: EvacuationStyle.muted,
                      ),
                    ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(
                        child: OutlinedButton.icon(
                          onPressed: onBack,
                          icon: const Icon(Icons.arrow_back_rounded, size: 16),
                          label: const Text('Kembali ke detail'),
                          style: OutlinedButton.styleFrom(
                            foregroundColor: EvacuationStyle.ink,
                            side: const BorderSide(
                              color: EvacuationStyle.fieldBorder,
                            ),
                            minimumSize: const Size(0, 44),
                            padding: const EdgeInsets.symmetric(vertical: 12),
                            textStyle: const TextStyle(fontSize: 12.5),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(10),
                            ),
                          ),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: TextButton(
                          onPressed: onDismiss,
                          style: TextButton.styleFrom(
                            foregroundColor: EvacuationStyle.accentText,
                            minimumSize: const Size(0, 44),
                            padding: const EdgeInsets.symmetric(vertical: 12),
                            textStyle: const TextStyle(fontSize: 12.5),
                          ),
                          child: const Text('Lihat peta'),
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}
