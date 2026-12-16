import 'package:material_ui/material_ui.dart';

import '../../risk_map/location_analysis_service.dart';
import '../evacuation_controller.dart';
import '../evacuation_style.dart';
import 'evacuation_surface.dart';

/// Compact single-line pill that sits beside the location button without
/// taking vertical space from the map. Tapping it opens a clean bottom sheet
/// with the full location, IRBI risk score, and warning analysis.
class EvacuationLocationSummary extends StatelessWidget {
  const EvacuationLocationSummary({
    required this.controller,
    this.compact = false,
    super.key,
  });

  final EvacuationController controller;
  final bool compact;

  @override
  Widget build(BuildContext context) {
    final analysis = controller.locationAnalysis;
    final area = analysis?.district ?? analysis?.province;
    final riskLabel = _riskClassLabel(analysis?.riskClass);
    final hasWarnings = (analysis?.warnings.isNotEmpty ?? false);

    final pillTitle = (area == null || area.isEmpty) ? 'Info lokasi' : area;
    final badgeDotColor = hasWarnings
        ? EvacuationStyle.accent
        : riskLabel == 'Tinggi'
        ? EvacuationStyle.statusFullText
        : riskLabel == 'Sedang'
        ? EvacuationStyle.statusAlmostText
        : EvacuationStyle.accent;

    return Semantics(
      button: true,
      label: 'Lihat rincian analisis lokasi $pillTitle',
      child: EvacuationSurface(
        radius: 999,
        padding: EdgeInsets.zero,
        shadows: EvacuationStyle.panelShadow,
        child: Material(
          color: Colors.transparent,
          borderRadius: BorderRadius.circular(999),
          clipBehavior: Clip.antiAlias,
          child: InkWell(
            onTap: () => _showDetailsSheet(context),
            child: compact
                ? SizedBox(
                    width: 46,
                    height: 46,
                    child: Stack(
                      alignment: Alignment.center,
                      children: [
                        const Icon(
                          Icons.info_outline_rounded,
                          size: 20,
                          color: EvacuationStyle.ink,
                        ),
                        Positioned(
                          top: 10,
                          right: 10,
                          child: Container(
                            width: 7,
                            height: 7,
                            decoration: BoxDecoration(
                              color: badgeDotColor,
                              shape: BoxShape.circle,
                            ),
                          ),
                        ),
                      ],
                    ),
                  )
                : Container(
                    height: 46,
                    padding: const EdgeInsets.symmetric(horizontal: 12),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Container(
                          width: 8,
                          height: 8,
                          decoration: BoxDecoration(
                            color: badgeDotColor,
                            shape: BoxShape.circle,
                          ),
                        ),
                        const SizedBox(width: 7),
                        Flexible(
                          child: Text(
                            pillTitle,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.w600,
                              color: EvacuationStyle.ink,
                            ),
                          ),
                        ),
                        const SizedBox(width: 4),
                        const Icon(
                          Icons.info_outline_rounded,
                          size: 15,
                          color: EvacuationStyle.mutedDark,
                        ),
                      ],
                    ),
                  ),
          ),
        ),
      ),
    );
  }

  void _showDetailsSheet(BuildContext context) {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (_) => _LocationAnalysisModalSheet(controller: controller),
    );
  }
}

class _LocationAnalysisModalSheet extends StatelessWidget {
  const _LocationAnalysisModalSheet({required this.controller});

  final EvacuationController controller;

  @override
  Widget build(BuildContext context) {
    final analysis = controller.locationAnalysis;
    final location = controller.currentLocation;
    final area = [
      analysis?.district,
      analysis?.province,
    ].whereType<String>().join(', ');
    final warnings = analysis?.warnings ?? const [];
    final areaNote = analysis?.administrativeStatus == 'not_found'
        ? 'Wilayah tidak ditemukan pada batas yang tersedia. Ini bukan pernyataan bahwa lokasi aman.'
        : null;

    return SafeArea(
      top: false,
      child: Container(
        margin: const EdgeInsets.fromLTRB(12, 0, 12, 12),
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 16),
        decoration: BoxDecoration(
          color: EvacuationStyle.surface,
          borderRadius: BorderRadius.circular(18),
          boxShadow: EvacuationStyle.panelShadow,
        ),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Center(
              child: Container(
                width: 38,
                height: 4,
                decoration: BoxDecoration(
                  color: EvacuationStyle.handle,
                  borderRadius: BorderRadius.circular(99),
                ),
              ),
            ),
            const SizedBox(height: 12),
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
                    Icons.my_location_rounded,
                    size: 18,
                    color: EvacuationStyle.accent,
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        area.isEmpty
                            ? 'Wilayah administratif belum ditemukan'
                            : area,
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          fontSize: 14,
                          fontWeight: FontWeight.w700,
                          color: EvacuationStyle.ink,
                        ),
                      ),
                      if (location != null) ...[
                        const SizedBox(height: 2),
                        Text(
                          'Lokasi ${location.latitude.toStringAsFixed(5)}, '
                          '${location.longitude.toStringAsFixed(5)} · akurasi ±'
                          '${location.accuracyMeters.toStringAsFixed(0)} m',
                          style: const TextStyle(
                            fontSize: 11,
                            color: EvacuationStyle.muted,
                          ),
                        ),
                      ],
                    ],
                  ),
                ),
                IconButton(
                  onPressed: () => Navigator.of(context).pop(),
                  tooltip: 'Tutup',
                  visualDensity: VisualDensity.compact,
                  icon: const Icon(
                    Icons.close_rounded,
                    size: 20,
                    color: EvacuationStyle.mutedDark,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            const Divider(height: 1, color: EvacuationStyle.hairline),
            const SizedBox(height: 12),
            _SummaryRow(label: 'Indeks IRBI', value: _irbiValue(analysis)),
            const SizedBox(height: 6),
            _SummaryRow(label: 'Peringatan', value: _warningValue(analysis)),
            if (areaNote != null) ...[
              const SizedBox(height: 8),
              Text(
                areaNote,
                style: const TextStyle(
                  fontSize: 11.5,
                  color: EvacuationStyle.statusAlmostText,
                  height: 1.35,
                ),
              ),
            ],
            if (warnings.isNotEmpty) ...[
              const SizedBox(height: 8),
              for (final warning in warnings.take(3))
                Padding(
                  padding: const EdgeInsets.only(top: 4),
                  child: Text(
                    '• ${warning.title}'
                    '${warning.source == null ? '' : ' · ${warning.source}'}',
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      fontSize: 11.5,
                      color: EvacuationStyle.mutedDark,
                      height: 1.35,
                    ),
                  ),
                ),
            ],
            if (controller.isNearbyMode) ...[
              const SizedBox(height: 8),
              const Text(
                'Diurutkan dari yang terdekat. Jarak garis lurus, bukan jarak tempuh.',
                style: TextStyle(
                  fontSize: 11,
                  color: EvacuationStyle.muted,
                  height: 1.35,
                ),
              ),
            ],
            if (controller.locationAnalysisError != null) ...[
              const SizedBox(height: 8),
              Text(
                'Analisis lokasi: ${controller.locationAnalysisError}',
                style: const TextStyle(
                  fontSize: 11.5,
                  color: EvacuationStyle.statusFullText,
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

String _irbiValue(LocationAnalysisResult? analysis) {
  if (analysis == null) {
    return 'belum tersedia.';
  }
  if (analysis.score == null) {
    return analysis.irbiStatus == 'unavailable'
        ? 'belum tersedia untuk wilayah ini.'
        : 'data belum tersedia.';
  }

  final year = analysis.year == null ? '' : ' ${analysis.year}';
  final risk = _riskClassLabel(analysis.riskClass);
  return '$year: ${analysis.score!.toStringAsFixed(2)}'
      '${risk == null ? '' : ' ($risk)'}';
}

String _warningValue(LocationAnalysisResult? analysis) {
  if (analysis == null) {
    return 'belum tersedia.';
  }
  return switch (analysis.warningStatus) {
    'available' when analysis.warnings.isEmpty => 'tidak ada peringatan aktif.',
    'available' => '${analysis.warnings.length} peringatan aktif.',
    'unavailable' => 'belum dapat diperiksa.',
    _ => 'belum tersedia.',
  };
}

String? _riskClassLabel(String? riskClass) {
  return switch (riskClass?.toLowerCase()) {
    'tinggi' || 'high' => 'Tinggi',
    'sedang' || 'medium' || 'moderate' => 'Sedang',
    'rendah' || 'low' => 'Rendah',
    _ => null,
  };
}

class _SummaryRow extends StatelessWidget {
  const _SummaryRow({required this.label, required this.value});

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SizedBox(
          width: 84,
          child: Text(
            label,
            style: const TextStyle(
              fontSize: 11.5,
              fontWeight: FontWeight.w600,
              color: EvacuationStyle.mutedDark,
            ),
          ),
        ),
        const SizedBox(width: 8),
        Expanded(
          child: Text(
            value,
            style: const TextStyle(
              fontSize: 11.5,
              color: EvacuationStyle.ink,
              height: 1.35,
            ),
          ),
        ),
      ],
    );
  }
}
