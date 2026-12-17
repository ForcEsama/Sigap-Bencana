import 'package:material_ui/material_ui.dart';

import '../../theme/sigap_theme.dart';
import '../evacuation_format.dart';
import '../evacuation_post.dart';
import '../evacuation_style.dart';
import 'evacuation_fact_tile.dart';
import 'evacuation_surface.dart';
import 'evacuation_thumbnail.dart';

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
                const SizedBox(height: 4),
                _LocationHeroPhoto(
                  post: post,
                  distanceKm: distanceKm,
                ),
                const SizedBox(height: 14),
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
                          fontFamily: SigapTheme.fontFamily,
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

/// Google Maps–style hero photo banner at the top of the evacuation detail sheet.
class _LocationHeroPhoto extends StatelessWidget {
  const _LocationHeroPhoto({
    required this.post,
    required this.distanceKm,
  });

  final EvacuationPost post;
  final double? distanceKm;

  bool get _hasNetworkUrl {
    final path = post.imagePath?.trim() ?? '';
    return path.startsWith('https://') || path.startsWith('http://');
  }

  @override
  Widget build(BuildContext context) {
    final bundledAsset = evacuationThumbnailAsset(post.imagePath);
    final hasPhoto = bundledAsset != null || _hasNetworkUrl;

    return ClipRRect(
      borderRadius: BorderRadius.circular(14),
      child: SizedBox(
        height: hasPhoto ? 172 : 112,
        width: double.infinity,
        child: Stack(
          fit: StackFit.expand,
          children: [
            if (bundledAsset != null)
              Image.asset(
                bundledAsset,
                fit: BoxFit.cover,
                errorBuilder: (_, _, _) => _placeholder(),
              )
            else if (_hasNetworkUrl)
              Image.network(
                post.imagePath!.trim(),
                fit: BoxFit.cover,
                errorBuilder: (_, _, _) => _placeholder(),
              )
            else
              _placeholder(),
            if (hasPhoto)
              const DecoratedBox(
                decoration: BoxDecoration(
                  gradient: LinearGradient(
                    begin: Alignment.topCenter,
                    end: Alignment.bottomCenter,
                    stops: [0.45, 1.0],
                    colors: [Color(0x00000000), Color(0x99111827)],
                  ),
                ),
              ),
            Positioned(
              left: 10,
              right: 10,
              bottom: 10,
              child: Row(
                children: [
                  _photoBadge(
                    label: post.statusLabel,
                    background: hasPhoto
                        ? const Color(0xCC111827)
                        : EvacuationStyle.surface,
                    foreground: hasPhoto ? Colors.white : EvacuationStyle.ink,
                  ),
                  const Spacer(),
                  if (distanceKm != null)
                    _photoBadge(
                      label:
                          '${post.isPlanningCandidate ? '~' : ''}'
                          '${evacuationKilometers(distanceKm!)} km',
                      background: EvacuationStyle.accent,
                      foreground: Colors.white,
                    ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _placeholder() {
    return Container(
      decoration: BoxDecoration(
        color: EvacuationStyle.thumbnailBackground,
        border: Border.all(color: EvacuationStyle.cardBorder),
        borderRadius: BorderRadius.circular(14),
      ),
      child: const Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(
            Icons.location_city_rounded,
            size: 32,
            color: Color(0xFF9B8588),
          ),
          SizedBox(height: 6),
          Text(
            'Foto lokasi belum tersedia',
            style: TextStyle(
              fontSize: 11.5,
              fontWeight: FontWeight.w500,
              color: EvacuationStyle.muted,
            ),
          ),
        ],
      ),
    );
  }

  Widget _photoBadge({
    required String label,
    required Color background,
    required Color foreground,
  }) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
      decoration: BoxDecoration(
        color: background,
        borderRadius: BorderRadius.circular(8),
      ),
      child: Text(
        label,
        maxLines: 1,
        overflow: TextOverflow.ellipsis,
        style: TextStyle(
          fontSize: 10.5,
          fontWeight: FontWeight.w600,
          color: foreground,
        ),
      ),
    );
  }
}
