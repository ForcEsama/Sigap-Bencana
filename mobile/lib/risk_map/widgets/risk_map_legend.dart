import 'dart:convert';
import 'dart:typed_data';

import 'package:material_ui/material_ui.dart';

import '../inarisk_layer_service.dart';
import '../risk_map_controller.dart';
import '../risk_map_models.dart';
import '../risk_map_style.dart';

/// The floating legend panel at the bottom of the map.
///
/// Raster layers show their official ArcGIS legend; IRBI shows the district
/// risk summary. A status line and the InaRISK retry action sit underneath.
class RiskMapLegend extends StatelessWidget {
  const RiskMapLegend({required this.controller, super.key});

  final RiskMapController controller;

  @override
  Widget build(BuildContext context) {
    final isSummary = controller.legendKind == RiskLegendKind.irbiSummary;

    return Container(
      decoration: BoxDecoration(
        color: isSummary
            ? RiskMapStyle.legendSummaryBackground
            : RiskMapStyle.legendBackground,
        border: Border.all(
          color: isSummary
              ? RiskMapStyle.legendSummaryBorder
              : RiskMapStyle.legendBorder,
        ),
        borderRadius: BorderRadius.circular(14),
        boxShadow: RiskMapStyle.panelShadow,
      ),
      child: SingleChildScrollView(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 15),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(
              controller.legendTitle,
              style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
            ),
            SizedBox(height: isSummary ? 0 : 10),
            if (isSummary) _buildSummary() else _buildRasterLegend(),
            if (controller.legendNote.isNotEmpty)
              Padding(
                padding: const EdgeInsets.only(top: 8),
                child: Text(
                  controller.legendNote,
                  style: TextStyle(
                    fontSize: isSummary ? 10 : 9,
                    height: 1.35,
                    color: RiskMapStyle.legendNote,
                  ),
                ),
              ),
            if (controller.statusKind != RiskStatusKind.success)
              Padding(
                padding: const EdgeInsets.only(top: 4),
                child: Text(
                  controller.statusText,
                  style: TextStyle(
                    fontSize: 10,
                    color: controller.statusKind == RiskStatusKind.error
                        ? RiskMapStyle.statusError
                        : RiskMapStyle.statusText,
                  ),
                ),
              ),
            if (controller.inaRiskRetryVisible)
              Padding(
                padding: const EdgeInsets.only(top: 6),
                child: OutlinedButton(
                  onPressed: controller.retryInaRisk,
                  style: OutlinedButton.styleFrom(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 12,
                      vertical: 6,
                    ),
                    side: const BorderSide(color: Color(0xFFD1D5DB)),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(6),
                    ),
                    foregroundColor: const Color(0xFF374151),
                    textStyle: const TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w500,
                    ),
                    minimumSize: Size.zero,
                    tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                  ),
                  child: const Text('Coba muat ulang layer'),
                ),
              ),
          ],
        ),
      ),
    );
  }

  Widget _buildRasterLegend() {
    if (controller.legendLoading) {
      return const Text(
        'Meminta legenda resmi dari layanan…',
        style: TextStyle(fontSize: 12),
      );
    }

    if (controller.legendEntries.isEmpty) {
      return Text(
        controller.legendFallback,
        style: const TextStyle(fontSize: 12),
      );
    }

    return Wrap(
      spacing: 16,
      runSpacing: 8,
      children: [
        for (final entry in controller.legendEntries)
          _LegendEntry(entry: entry),
      ],
    );
  }

  Widget _buildSummary() {
    final hasData = controller.irbiData != null;
    final counts = controller.irbiCounts;

    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        _SummaryRow(
          color: RiskMapStyle.riskHigh,
          label: 'Risiko Tinggi',
          count: _countText(counts['tinggi'] ?? 0, hasData),
        ),
        const SizedBox(height: 10),
        _SummaryRow(
          color: RiskMapStyle.riskMedium,
          label: 'Risiko Sedang',
          count: _countText(counts['sedang'] ?? 0, hasData),
        ),
        const SizedBox(height: 10),
        _SummaryRow(
          color: RiskMapStyle.riskLow,
          label: 'Risiko Rendah',
          count: _countText(counts['rendah'] ?? 0, hasData),
        ),
        const SizedBox(height: 10),
        Container(
          padding: const EdgeInsets.only(top: 10),
          decoration: const BoxDecoration(
            border: Border(top: BorderSide(color: Color(0xFFE5E7EB))),
          ),
          child: _SummaryRow(
            color: RiskMapStyle.riskUnavailable,
            label: 'Data belum tersedia',
            count: _countText(counts['unavailable'] ?? 0, hasData),
            muted: true,
          ),
        ),
      ],
    );
  }

  static String _countText(int count, bool hasData) =>
      hasData ? '$count wilayah' : '— wilayah';
}

class _LegendEntry extends StatelessWidget {
  const _LegendEntry({required this.entry});

  final InaRiskLegendEntry entry;

  @override
  Widget build(BuildContext context) {
    final image = _decode(entry.imageData);

    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        if (image != null)
          Padding(
            padding: const EdgeInsets.only(right: 7),
            child: Image.memory(
              image,
              width: 26,
              height: 26,
              fit: BoxFit.contain,
              filterQuality: FilterQuality.low,
            ),
          ),
        if (entry.label.isNotEmpty)
          Text(entry.label, style: const TextStyle(fontSize: 12)),
      ],
    );
  }

  static Uint8List? _decode(String? data) {
    if (data == null || data.isEmpty) {
      return null;
    }
    try {
      return base64Decode(data);
    } on FormatException {
      return null;
    }
  }
}

class _SummaryRow extends StatelessWidget {
  const _SummaryRow({
    required this.color,
    required this.label,
    required this.count,
    this.muted = false,
  });

  final Color color;
  final String label;
  final String count;
  final bool muted;

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Expanded(
          child: Row(
            children: [
              Container(
                width: 12,
                height: 12,
                decoration: BoxDecoration(
                  color: color,
                  border: Border.all(color: const Color(0x22000000)),
                  borderRadius: BorderRadius.circular(4),
                ),
              ),
              const SizedBox(width: 8),
              Flexible(
                child: Text(
                  label,
                  style: TextStyle(
                    fontSize: 12,
                    color: muted ? RiskMapStyle.muted : null,
                  ),
                ),
              ),
            ],
          ),
        ),
        const SizedBox(width: 10),
        Text(
          count,
          style: TextStyle(
            fontSize: 12,
            fontWeight: FontWeight.bold,
            color: muted ? RiskMapStyle.muted : null,
          ),
        ),
      ],
    );
  }
}
