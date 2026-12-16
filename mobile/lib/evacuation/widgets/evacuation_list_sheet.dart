import 'package:material_ui/material_ui.dart';

import '../evacuation_controller.dart';
import '../evacuation_format.dart';
import '../evacuation_post.dart';
import '../evacuation_style.dart';
import 'evacuation_map_button.dart';
import 'evacuation_radius_selector.dart';
import 'evacuation_status_tag.dart';
import 'evacuation_surface.dart';
import 'evacuation_thumbnail.dart';

/// The list stack of the bottom sheet.
///
/// The title and radius controls stay pinned so they remain reachable while the
/// results scroll underneath; the analysis summary and the cards share one
/// scrolling surface so the sheet keeps the same drag-to-expand feel.
class EvacuationListSheet extends StatelessWidget {
  const EvacuationListSheet({
    required this.controller,
    required this.scrollController,
    required this.dragHandle,
    super.key,
  });

  final EvacuationController controller;
  final ScrollController scrollController;
  final Widget dragHandle;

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
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 0, 12, 0),
            child: Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Text(
                        _countLabel,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          fontSize: 17,
                          fontWeight: FontWeight.w700,
                          color: EvacuationStyle.ink,
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        _subtitle,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          fontSize: 12,
                          color: EvacuationStyle.muted,
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 8),
                EvacuationMapButton(
                  icon: Icons.refresh_rounded,
                  label: 'Muat ulang',
                  onPressed: controller.isLoading
                      ? null
                      : controller.loadPlaces,
                  size: 44,
                  background: EvacuationStyle.fieldBackground,
                  iconColor: EvacuationStyle.mutedDark,
                  borderColor: EvacuationStyle.fieldBorder,
                  elevation: 0,
                  loading: controller.isLoading,
                ),
              ],
            ),
          ),
          if (controller.hasLocation) ...[
            const SizedBox(height: 12),
            const Divider(
              height: 1,
              thickness: 1,
              color: EvacuationStyle.hairline,
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 0),
              child: EvacuationRadiusSelector(controller: controller),
            ),
          ],
          const SizedBox(height: 10),
          Expanded(child: _buildBody(context)),
        ],
      ),
    );
  }

  String get _countLabel {
    if (controller.isLoadingPlaces) {
      return 'Memuat lokasi...';
    }
    if (controller.error != null && controller.posts.isEmpty) {
      return 'Tempat evakuasi';
    }

    final count = controller.visiblePosts.length;
    return controller.isNearbyMode
        ? '$count lokasi terdekat'
        : '$count tempat evakuasi';
  }

  String get _subtitle {
    if (controller.isLoadingPlaces) {
      return 'Menyiapkan data dari server';
    }
    if (controller.error != null && controller.posts.isEmpty) {
      return 'Data belum dapat dimuat';
    }
    if (controller.isOffline) {
      return 'Data tersimpan, koneksi sedang offline';
    }
    if (controller.isNearbyMode) {
      final radius = (controller.nearbyRadiusKm ?? controller.radiusKm)
          .toStringAsFixed(0);
      return 'Radius $radius km, urut dari yang terdekat';
    }
    return 'Ketuk kartu untuk melihat detail';
  }

  Widget _buildBody(BuildContext context) {
    if (controller.isLoadingPlaces) {
      return _scroll(context, const [
        Padding(
          padding: EdgeInsets.only(top: 24),
          child: Center(
            child: CircularProgressIndicator(color: EvacuationStyle.accent),
          ),
        ),
        SizedBox(height: 14),
        Center(
          child: Text(
            'Memuat tempat evakuasi...',
            style: TextStyle(fontSize: 12, color: EvacuationStyle.muted),
          ),
        ),
      ]);
    }

    if (controller.error != null && controller.posts.isEmpty) {
      return _scroll(context, [
        _StatePanel(
          icon: Icons.cloud_off_rounded,
          title: 'Data tempat evakuasi gagal dimuat',
          description: controller.error!,
          action: FilledButton.icon(
            onPressed: controller.loadPlaces,
            icon: const Icon(Icons.refresh_rounded, size: 18),
            label: const Text('Coba lagi'),
            style: FilledButton.styleFrom(
              backgroundColor: EvacuationStyle.accent,
            ),
          ),
        ),
      ]);
    }

    if (controller.posts.isEmpty) {
      return _scroll(context, [
        _StatePanel(
          icon: Icons.location_off_rounded,
          title: 'Belum ada tempat evakuasi',
          description:
              'Titik evakuasi akan muncul setelah data tersedia di server.',
          action: TextButton.icon(
            onPressed: controller.loadPlaces,
            icon: const Icon(Icons.refresh_rounded, size: 18),
            label: const Text('Muat ulang'),
          ),
        ),
      ]);
    }

    final visiblePosts = controller.visiblePosts;
    if (visiblePosts.isEmpty) {
      return _scroll(context, [
        _StatePanel(
          icon: Icons.search_off_rounded,
          title: controller.isNearbyMode
              ? 'Tidak ada titik evakuasi'
              : 'Tidak ada lokasi yang cocok',
          description: controller.isNearbyMode
              ? 'Tidak ada tempat evakuasi dalam radius ${_radiusText()} km.'
              : 'Coba kata kunci lain atau hapus filter yang aktif.',
          actions: _noMatchActions(),
        ),
      ]);
    }

    final header = <Widget>[
      if (controller.hasPlanningCandidates) const _PlanningCandidateNote(),
    ];

    return ListView.builder(
      key: const PageStorageKey('evacuation-list-scroll'),
      controller: scrollController,
      padding: EdgeInsets.fromLTRB(
        16,
        4,
        16,
        24 + MediaQuery.viewPaddingOf(context).bottom,
      ),
      itemCount: header.length + visiblePosts.length,
      itemBuilder: (context, index) {
        if (index < header.length) {
          return Padding(
            padding: const EdgeInsets.only(bottom: 10),
            child: header[index],
          );
        }

        final postIndex = index - header.length;
        return Padding(
          padding: EdgeInsets.only(
            bottom: postIndex < visiblePosts.length - 1 ? 9 : 0,
          ),
          child: EvacuationPostCard(
            post: visiblePosts[postIndex],
            onTap: () => controller.showDetails(visiblePosts[postIndex]),
          ),
        );
      },
    );
  }

  List<Widget> _noMatchActions() {
    return [
      if (controller.search.trim().isNotEmpty)
        TextButton(
          onPressed: () => controller.updateSearch(''),
          child: const Text('Hapus pencarian'),
        ),
      if (controller.areaFilter != null || controller.statusFilter != null)
        TextButton(
          onPressed: controller.clearFilters,
          child: const Text('Hapus filter'),
        ),
      if (controller.isNearbyMode && controller.radiusKm < 50)
        TextButton(
          onPressed: controller.isDetectingLocation
              ? null
              : () => controller.changeRadius(50),
          child: const Text('Perluas radius ke 50 km'),
        ),
    ];
  }

  String _radiusText() {
    return (controller.nearbyRadiusKm ?? controller.radiusKm).toStringAsFixed(
      0,
    );
  }

  Widget _scroll(BuildContext context, List<Widget> children) {
    return ListView(
      controller: scrollController,
      padding: EdgeInsets.fromLTRB(
        16,
        4,
        16,
        24 + MediaQuery.viewPaddingOf(context).bottom,
      ),
      children: children,
    );
  }
}

/// The amber note that explains the difference between a verified pin and a
/// planning candidate. It is only shown when candidates exist.
class _PlanningCandidateNote extends StatelessWidget {
  const _PlanningCandidateNote();

  @override
  Widget build(BuildContext context) {
    return EvacuationSurface(
      color: EvacuationStyle.planningBackground,
      borderColor: EvacuationStyle.planningBorder,
      shadows: const [],
      radius: 12,
      padding: const EdgeInsets.all(10),
      child: const Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(Icons.flag_rounded, size: 15, color: EvacuationStyle.planning),
          SizedBox(width: 8),
          Expanded(
            child: Text(
              'Pin kuning menandai kandidat TEA dari dokumen perencanaan. '
              'Koordinat dan status operasional belum diverifikasi, jadi jangan '
              'dipakai sebagai panduan evakuasi.',
              style: TextStyle(
                fontSize: 11,
                height: 1.4,
                color: EvacuationStyle.planningText,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

/// One result card in the list.
class EvacuationPostCard extends StatelessWidget {
  const EvacuationPostCard({
    required this.post,
    required this.onTap,
    super.key,
  });

  final EvacuationPost post;
  final VoidCallback onTap;

  String? get _capacityLine {
    if (post.isPlanningCandidate && post.recommendedCapacity != null) {
      return 'Rencana ${evacuationCapacity(post.recommendedCapacity!)} jiwa';
    }
    if (!post.isPlanningCandidate && post.capacity != null) {
      return 'Kapasitas ${evacuationCapacity(post.capacity!)} orang';
    }
    return null;
  }

  @override
  Widget build(BuildContext context) {
    final distanceKm = post.distanceKm;
    final region = [
      post.districtName,
      post.provinceName,
    ].whereType<String>().join(', ');
    final locationLine = post.address.isNotEmpty ? post.address : region;
    final capacityLine = _capacityLine;

    return Material(
      color: EvacuationStyle.surface,
      borderRadius: BorderRadius.circular(EvacuationStyle.cardRadius),
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        child: Container(
          padding: const EdgeInsets.all(10),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(EvacuationStyle.cardRadius),
            border: Border.all(color: EvacuationStyle.cardBorder),
          ),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              EvacuationThumbnail(imagePath: post.imagePath, size: 74),
              const SizedBox(width: 11),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Expanded(
                          child: Text(
                            post.name,
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(
                              fontSize: 15,
                              fontWeight: FontWeight.w600,
                              color: EvacuationStyle.ink,
                              height: 1.25,
                            ),
                          ),
                        ),
                        if (distanceKm != null) ...[
                          const SizedBox(width: 8),
                          _DistanceLabel(distanceKm: distanceKm),
                        ],
                      ],
                    ),
                    if (locationLine.isNotEmpty) ...[
                      const SizedBox(height: 3),
                      Text(
                        locationLine,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          fontSize: 12,
                          color: EvacuationStyle.muted,
                        ),
                      ),
                    ],
                    const SizedBox(height: 8),
                    Row(
                      children: [
                        EvacuationStatusTag(post: post),
                        if (capacityLine != null) ...[
                          const SizedBox(width: 8),
                          Expanded(
                            child: Text(
                              capacityLine,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(
                                fontSize: 11,
                                color: EvacuationStyle.muted,
                              ),
                            ),
                          ),
                        ],
                      ],
                    ),
                  ],
                ),
              ),
              const Padding(
                padding: EdgeInsets.only(left: 4, top: 24),
                child: Icon(
                  Icons.chevron_right_rounded,
                  size: 20,
                  color: Color(0xFFB9A8AC),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _DistanceLabel extends StatelessWidget {
  const _DistanceLabel({required this.distanceKm});

  final double distanceKm;

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        const Icon(
          Icons.near_me_rounded,
          size: 12,
          color: EvacuationStyle.accent,
        ),
        const SizedBox(width: 3),
        Text(
          '${evacuationKilometers(distanceKm)} km',
          style: const TextStyle(
            fontSize: 11.5,
            fontWeight: FontWeight.w600,
            color: EvacuationStyle.accentText,
          ),
        ),
      ],
    );
  }
}

/// Reusable empty, error and no-match state.
class _StatePanel extends StatelessWidget {
  const _StatePanel({
    required this.icon,
    required this.title,
    required this.description,
    this.action,
    this.actions = const [],
  });

  final IconData icon;
  final String title;
  final String description;
  final Widget? action;
  final List<Widget> actions;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(12, 26, 12, 12),
      child: Column(
        children: [
          Container(
            width: 52,
            height: 52,
            decoration: const BoxDecoration(
              color: EvacuationStyle.accentSoft,
              shape: BoxShape.circle,
            ),
            child: Icon(icon, size: 24, color: EvacuationStyle.accent),
          ),
          const SizedBox(height: 12),
          Text(
            title,
            textAlign: TextAlign.center,
            style: const TextStyle(
              fontSize: 14,
              fontWeight: FontWeight.w600,
              color: EvacuationStyle.ink,
            ),
          ),
          const SizedBox(height: 5),
          Text(
            description,
            textAlign: TextAlign.center,
            style: const TextStyle(
              fontSize: 11.5,
              height: 1.4,
              color: EvacuationStyle.muted,
            ),
          ),
          if (action != null) ...[const SizedBox(height: 14), action!],
          if (actions.isNotEmpty) ...[
            const SizedBox(height: 6),
            Wrap(
              alignment: WrapAlignment.center,
              spacing: 4,
              children: actions,
            ),
          ],
        ],
      ),
    );
  }
}
