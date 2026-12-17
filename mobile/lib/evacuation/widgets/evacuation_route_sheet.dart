import 'package:material_ui/material_ui.dart';

import '../../theme/sigap_theme.dart';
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
    final isRoadRoute = route.isRoadRoute;
    final isCalculating = route.kind == EvacuationRouteKind.calculating;
    final headerLabel = isRoadRoute
        ? 'Rute jalan'
        : isCalculating
        ? 'Menghitung rute jalan…'
        : 'Perkiraan garis lurus';
    final headerIcon = isRoadRoute || isCalculating
        ? Icons.route_rounded
        : Icons.straighten_rounded;
    final distanceLabel = isRoadRoute ? 'Jarak tempuh' : 'Jarak garis lurus';
    final detailText = isRoadRoute
        ? 'Dihitung oleh ${route.provider}. Garis merah pada peta '
              'menunjukkan rute jalan, bukan jarak garis lurus.'
        : isCalculating
        ? 'Sedang mengambil rute jalan. Jarak dan estimasi waktu sementara '
              'dihitung dari garis lurus.'
        : 'Rute jalan belum tersedia. Jarak dan estimasi waktu dihitung dari '
              'garis lurus, bukan rute jalan. Garis putus-putus pada peta '
              'menandai jarak tersebut. Gunakan tombol Buka navigasi untuk '
              'petunjuk arah.';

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
                      TextButton.icon(
                        onPressed: onBack,
                        icon: const Icon(Icons.arrow_back_rounded, size: 16),
                        label: const Text('Kembali ke detail'),
                        style: TextButton.styleFrom(
                          foregroundColor: EvacuationStyle.accent,
                          minimumSize: const Size(0, 44),
                          padding: const EdgeInsets.symmetric(
                            horizontal: 8,
                            vertical: 10,
                          ),
                        ),
                      ),
                      const Spacer(),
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
                  const SizedBox(height: 2),
                  Row(
                    children: [
                      Icon(
                        headerIcon,
                        size: 14,
                        color: EvacuationStyle.accentText,
                      ),
                      const SizedBox(width: 5),
                      Text(
                        headerLabel,
                        style: const TextStyle(
                          fontSize: 11.5,
                          fontWeight: FontWeight.w600,
                          color: EvacuationStyle.accentText,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 3),
                  Text(
                    route.post.name,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      fontSize: 20,
                      fontWeight: FontWeight.w700,
                      color: EvacuationStyle.ink,
                      height: 1.25,
                    ),
                  ),
                  const SizedBox(height: 14),
                  EvacuationFactGrid(
                    children: [
                      EvacuationFactTile(
                        label: distanceLabel,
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
                    detailText,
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
                            fontFamily: SigapTheme.fontFamily,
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
                  SizedBox(
                    width: double.infinity,
                    height: 44,
                    child: OutlinedButton(
                      onPressed: onDismiss,
                      style: OutlinedButton.styleFrom(
                        foregroundColor: EvacuationStyle.ink,
                        side: const BorderSide(
                          color: EvacuationStyle.fieldBorder,
                        ),
                        textStyle: const TextStyle(
                          fontFamily: SigapTheme.fontFamily,
                          fontSize: 13,
                          fontWeight: FontWeight.w600,
                        ),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(12),
                        ),
                      ),
                      child: const Text('Lihat peta'),
                    ),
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
