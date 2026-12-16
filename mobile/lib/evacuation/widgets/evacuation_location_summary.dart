import 'package:material_ui/material_ui.dart';

import '../../risk_map/location_analysis_service.dart';
import '../evacuation_controller.dart';
import '../evacuation_style.dart';
import 'evacuation_surface.dart';

/// The compact location summary that floats above the bottom sheet.
///
/// It keeps the detected area, coordinates and the two headline readings in
/// about three lines so the result list keeps the height it needs. The full
/// analysis (area note, active warnings, sort note and any analysis error)
/// stays one tap away instead of pushing the results off screen.
class EvacuationLocationSummary extends StatefulWidget {
  const EvacuationLocationSummary({required this.controller, super.key});

  final EvacuationController controller;

  @override
  State<EvacuationLocationSummary> createState() =>
      _EvacuationLocationSummaryState();
}

class _EvacuationLocationSummaryState extends State<EvacuationLocationSummary> {
  bool _expanded = false;

  EvacuationController get controller => widget.controller;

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
    final hasDetails =
        warnings.isNotEmpty ||
        areaNote != null ||
        controller.isNearbyMode ||
        controller.locationAnalysisError != null;

    return EvacuationSurface(
      padding: const EdgeInsets.fromLTRB(12, 10, 6, 12),
      radius: 14,
      shadows: EvacuationStyle.panelShadow,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                width: 30,
                height: 30,
                decoration: const BoxDecoration(
                  color: EvacuationStyle.accentSoft,
                  shape: BoxShape.circle,
                ),
                child: const Icon(
                  Icons.my_location_rounded,
                  size: 16,
                  color: EvacuationStyle.accent,
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(
                      area.isEmpty
                          ? 'Wilayah administratif belum ditemukan'
                          : area,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w600,
                        color: EvacuationStyle.ink,
                      ),
                    ),
                    if (location != null) ...[
                      const SizedBox(height: 2),
                      Text(
                        'Lokasi ${location.latitude.toStringAsFixed(5)}, '
                        '${location.longitude.toStringAsFixed(5)} · akurasi ±'
                        '${location.accuracyMeters.toStringAsFixed(0)} m',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          fontSize: 11,
                          color: EvacuationStyle.muted,
                        ),
                      ),
                    ],
                  ],
                ),
              ),
              if (hasDetails) ...[
                const SizedBox(width: 4),
                Semantics(
                  button: true,
                  toggled: _expanded,
                  label: _expanded
                      ? 'Sembunyikan rincian analisis lokasi'
                      : 'Lihat rincian analisis lokasi',
                  child: InkWell(
                    onTap: () => setState(() => _expanded = !_expanded),
                    customBorder: const CircleBorder(),
                    child: SizedBox(
                      width: 44,
                      height: 44,
                      child: Center(
                        child: AnimatedRotation(
                          turns: _expanded ? 0.5 : 0,
                          duration: const Duration(milliseconds: 180),
                          curve: Curves.easeOutCubic,
                          child: const Icon(
                            Icons.expand_more_rounded,
                            size: 22,
                            color: EvacuationStyle.mutedDark,
                          ),
                        ),
                      ),
                    ),
                  ),
                ),
              ],
            ],
          ),
          const SizedBox(height: 6),
          Text(
            _headline(analysis),
            maxLines: _expanded ? 3 : 2,
            overflow: TextOverflow.ellipsis,
            style: const TextStyle(
              fontSize: 12,
              height: 1.4,
              color: EvacuationStyle.ink,
            ),
          ),
          if (!_expanded && controller.locationAnalysisError != null) ...[
            const SizedBox(height: 3),
            Text(
              'Analisis lokasi: ${controller.locationAnalysisError}',
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(
                fontSize: 11,
                color: EvacuationStyle.statusFullText,
              ),
            ),
          ],
          if (_expanded) ...[
            const SizedBox(height: 8),
            _SummaryRow(label: 'Indeks IRBI', value: _irbiValue(analysis)),
            const SizedBox(height: 5),
            _SummaryRow(label: 'Peringatan', value: _warningValue(analysis)),
            if (areaNote != null) ...[
              const SizedBox(height: 6),
              Text(
                areaNote,
                style: const TextStyle(
                  fontSize: 11,
                  color: EvacuationStyle.statusAlmostText,
                ),
              ),
            ],
            if (warnings.isNotEmpty)
              for (final warning in warnings.take(2))
                Padding(
                  padding: const EdgeInsets.only(top: 4),
                  child: Text(
                    '• ${warning.title}'
                    '${warning.source == null ? '' : ' · ${warning.source}'}',
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      fontSize: 11,
                      color: EvacuationStyle.mutedDark,
                      height: 1.35,
                    ),
                  ),
                ),
            if (controller.isNearbyMode) ...[
              const SizedBox(height: 6),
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
              const SizedBox(height: 6),
              Text(
                'Analisis lokasi: ${controller.locationAnalysisError}',
                style: const TextStyle(
                  fontSize: 11,
                  color: EvacuationStyle.statusFullText,
                ),
              ),
            ],
          ],
        ],
      ),
    );
  }

  /// One line with the two readings most people check before choosing a point.
  String _headline(LocationAnalysisResult? analysis) {
    return 'IRBI ${_irbiValue(analysis)} · '
        'Peringatan ${_warningValue(analysis)}';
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
      'available' when analysis.warnings.isEmpty =>
        'tidak ada peringatan aktif.',
      'available' => '${analysis.warnings.length} peringatan aktif.',
      'unavailable' => 'belum dapat diperiksa.',
      _ => 'belum tersedia.',
    };
  }

  String? _riskClassLabel(String? riskClass) {
    return switch (riskClass?.toLowerCase()) {
      'rendah' => 'Rendah',
      'sedang' => 'Sedang',
      'tinggi' => 'Tinggi',
      null || '' => null,
      _ => riskClass,
    };
  }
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
          width: 82,
          child: Text(
            label,
            style: const TextStyle(
              fontSize: 11,
              fontWeight: FontWeight.w500,
              color: EvacuationStyle.muted,
            ),
          ),
        ),
        Expanded(
          child: Text(
            value,
            style: const TextStyle(
              fontSize: 12,
              color: EvacuationStyle.ink,
              height: 1.35,
            ),
          ),
        ),
      ],
    );
  }
}
