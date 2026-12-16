import 'package:material_ui/material_ui.dart';

import '../evacuation_format.dart';
import '../evacuation_post.dart';
import '../evacuation_style.dart';
import 'evacuation_fact_tile.dart';
import 'evacuation_surface.dart';

/// The details stack of the bottom sheet for a single evacuation post.
class EvacuationDetailsSheet extends StatelessWidget {
  const EvacuationDetailsSheet({
    required this.post,
    required this.distanceKm,
    required this.hasLocation,
    required this.dragHandle,
    required this.scrollController,
    required this.onBackToList,
    required this.onDirections,
    super.key,
  });

  final EvacuationPost post;
  final double? distanceKm;
  final bool hasLocation;
  final Widget dragHandle;
  final ScrollController scrollController;
  final VoidCallback onBackToList;
  final VoidCallback onDirections;

  String get _capacityValue {
    if (post.isPlanningCandidate) {
      return post.recommendedCapacity == null
          ? 'Tidak tercatat'
          : '${evacuationCapacity(post.recommendedCapacity!)} jiwa (rencana)';
    }
    if (post.capacity == null) {
      return 'Tidak tercatat';
    }
    if (post.currentOccupancy != null) {
      return '${evacuationCapacity(post.currentOccupancy!)} dari '
          '${evacuationCapacity(post.capacity!)} orang';
    }
    return '${evacuationCapacity(post.capacity!)} orang';
  }

  @override
  Widget build(BuildContext context) {
    final region = [
      post.districtName,
      post.provinceName,
    ].whereType<String>().join(', ');
    final contact = [
      post.contactPerson,
      post.contactPhone,
    ].whereType<String>().join(' · ');
    final hasSource =
        post.sourceName != null ||
        post.sourceDocument != null ||
        post.sourceUrl != null;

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
            child: ListView(
              controller: scrollController,
              padding: EdgeInsets.fromLTRB(
                18,
                0,
                18,
                24 + MediaQuery.viewPaddingOf(context).bottom,
              ),
              children: [
                Align(
                  alignment: Alignment.centerLeft,
                  child: TextButton.icon(
                    onPressed: onBackToList,
                    icon: const Icon(Icons.arrow_back_rounded, size: 16),
                    label: const Text('Kembali ke daftar'),
                    style: TextButton.styleFrom(
                      foregroundColor: EvacuationStyle.accent,
                      minimumSize: const Size(0, 44),
                      padding: const EdgeInsets.symmetric(
                        horizontal: 8,
                        vertical: 10,
                      ),
                    ),
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  post.isPlanningCandidate ? 'Kandidat TEA' : 'Tempat evakuasi',
                  style: TextStyle(
                    fontSize: 11.5,
                    fontWeight: FontWeight.w600,
                    color: post.isPlanningCandidate
                        ? EvacuationStyle.planning
                        : EvacuationStyle.accentText,
                  ),
                ),
                const SizedBox(height: 3),
                Text(
                  post.name,
                  style: const TextStyle(
                    fontSize: 20,
                    fontWeight: FontWeight.w700,
                    color: EvacuationStyle.ink,
                    height: 1.25,
                  ),
                ),
                if (post.address.isNotEmpty) ...[
                  const SizedBox(height: 5),
                  Text(
                    post.address,
                    style: const TextStyle(
                      fontSize: 13,
                      color: EvacuationStyle.muted,
                      height: 1.4,
                    ),
                  ),
                ],
                if (region.isNotEmpty) ...[
                  const SizedBox(height: 2),
                  Text(
                    region,
                    style: const TextStyle(
                      fontSize: 13,
                      color: EvacuationStyle.muted,
                    ),
                  ),
                ],
                const SizedBox(height: 14),
                EvacuationFactGrid(
                  children: [
                    EvacuationFactTile(
                      label: 'Status',
                      value: post.statusLabel,
                    ),
                    EvacuationFactTile(
                      label: post.isPlanningCandidate
                          ? 'Daya tampung rencana'
                          : 'Kapasitas',
                      value: _capacityValue,
                    ),
                    if (distanceKm != null)
                      EvacuationFactTile(
                        label: post.isPlanningCandidate
                            ? 'Jarak perkiraan'
                            : 'Jarak garis lurus',
                        value:
                            '${post.isPlanningCandidate ? '~' : ''}'
                            '${evacuationKilometers(distanceKm!)} km',
                      ),
                  ],
                ),
                if (post.isPlanningCandidate) ...[
                  const SizedBox(height: 14),
                  const EvacuationSurface(
                    color: EvacuationStyle.planningBackground,
                    borderColor: EvacuationStyle.planningBorder,
                    shadows: [],
                    radius: 12,
                    padding: EdgeInsets.all(12),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Icon(
                          Icons.flag_rounded,
                          size: 16,
                          color: EvacuationStyle.planning,
                        ),
                        SizedBox(width: 8),
                        Expanded(
                          child: Text(
                            'Kandidat TEA dari dokumen perencanaan. Status '
                            'operasional dan titik koordinat belum '
                            'diverifikasi, jadi jangan gunakan marker ini '
                            'sebagai panduan evakuasi.',
                            style: TextStyle(
                              fontSize: 11.5,
                              height: 1.4,
                              color: EvacuationStyle.planningText,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
                if (post.description != null)
                  _Section(title: 'Keterangan', child: Text(post.description!)),
                if (post.facilities != null)
                  _Section(title: 'Fasilitas', child: Text(post.facilities!)),
                if (post.manualReviewNote != null)
                  _Section(
                    title: 'Catatan pemeriksaan',
                    child: Text(post.manualReviewNote!),
                  ),
                if (hasSource)
                  _Section(
                    title: 'Sumber data',
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        if (post.sourceName != null) Text(post.sourceName!),
                        if (post.sourceDocument != null)
                          Text(post.sourceDocument!),
                        if (post.sourcePage != null)
                          Text('Halaman ${post.sourcePage}'),
                        if (post.sourceUrl != null) ...[
                          const SizedBox(height: 4),
                          SelectableText(
                            post.sourceUrl!,
                            style: const TextStyle(
                              fontSize: 11.5,
                              color: EvacuationStyle.muted,
                            ),
                          ),
                        ],
                      ],
                    ),
                  ),
                if (contact.isNotEmpty)
                  _Section(title: 'Kontak pengelola', child: Text(contact)),
                if (!post.isPlanningCandidate && post.hasValidCoordinates) ...[
                  const SizedBox(height: 20),
                  SizedBox(
                    width: double.infinity,
                    height: 48,
                    child: FilledButton.icon(
                      onPressed: onDirections,
                      icon: const Icon(Icons.directions_rounded, size: 19),
                      label: const Text('Lihat rute / navigasi'),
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
                  ),
                  if (!hasLocation) ...[
                    const SizedBox(height: 8),
                    const Row(
                      children: [
                        Icon(
                          Icons.info_outline_rounded,
                          size: 14,
                          color: EvacuationStyle.muted,
                        ),
                        SizedBox(width: 6),
                        Expanded(
                          child: Text(
                            'Aktifkan lokasi saya untuk menghitung rute.',
                            style: TextStyle(
                              fontSize: 11,
                              color: EvacuationStyle.muted,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ],
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _Section extends StatelessWidget {
  const _Section({required this.title, required this.child});

  final String title;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(top: 16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            title,
            style: const TextStyle(
              fontSize: 12.5,
              fontWeight: FontWeight.w600,
              color: EvacuationStyle.muted,
            ),
          ),
          const SizedBox(height: 5),
          DefaultTextStyle.merge(
            style: const TextStyle(
              fontSize: 13,
              height: 1.45,
              color: EvacuationStyle.ink,
            ),
            child: child,
          ),
        ],
      ),
    );
  }
}
