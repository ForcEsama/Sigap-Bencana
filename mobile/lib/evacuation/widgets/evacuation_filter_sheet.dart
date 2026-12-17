import 'package:material_ui/material_ui.dart';

import '../../theme/sigap_theme.dart';
import '../evacuation_controller.dart';
import '../evacuation_format.dart';
import '../evacuation_style.dart';
import 'evacuation_choice_chip.dart';

/// The bottom filter sheet: area dropdown plus status choices.
///
/// Presented via [showEvacuationFilterSheet] so the framework renders a true
/// modal route above the entire page with a scrim, full pointer blocking and
/// native drag-to-dismiss.
class EvacuationFilterSheet extends StatelessWidget {
  const EvacuationFilterSheet({required this.controller, super.key});

  final EvacuationController controller;

  /// The sheet never grows past this share of the viewport, keeping part of the
  /// map visible behind the scrim.
  static const double maxHeightFactor = 0.78;

  /// Horizontal padding used by the sheet body.
  static const double bodyHorizontalPadding = 20;

  bool get _hasFilters =>
      controller.areaFilter != null || controller.statusFilter != null;

  @override
  Widget build(BuildContext context) {
    final media = MediaQuery.of(context);
    final maxHeight = media.size.height * maxHeightFactor;
    final viewPadding = media.viewPadding;
    final areas = controller.areas;
    final statuses = controller.statuses;
    final areaFilter = controller.areaFilter;
    final matchCount = controller.visiblePosts.length;

    return Theme(
      data: SigapTheme.light,
      child: ConstrainedBox(
      constraints: BoxConstraints(maxHeight: maxHeight),
      child: Material(
        type: MaterialType.transparency,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            _buildHeader(context),
            Flexible(
              fit: FlexFit.loose,
              child: SingleChildScrollView(
                padding: EdgeInsets.fromLTRB(
                  bodyHorizontalPadding + viewPadding.left,
                  0,
                  bodyHorizontalPadding + viewPadding.right,
                  8,
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    const _SectionTitle('Wilayah', first: true),
                    if (areas.isEmpty)
                      const Text(
                        'Daftar wilayah belum tersedia.',
                        style: TextStyle(
                          fontSize: 12,
                          color: EvacuationStyle.muted,
                        ),
                      )
                    else
                      _AreaSelect(
                        value: areas.contains(areaFilter) ? areaFilter : null,
                        areas: areas,
                        onChanged: controller.selectAreaFilter,
                      ),
                    if (statuses.isNotEmpty) ...[
                      const _SectionTitle('Status'),
                      Wrap(
                        spacing: 8,
                        runSpacing: 8,
                        children: [
                          for (final status in statuses)
                            EvacuationChoiceChip(
                              label: evacuationStatusLabel(status),
                              selected: controller.statusFilter == status,
                              onTap: () => controller.selectStatusFilter(
                                controller.statusFilter == status
                                    ? null
                                    : status,
                              ),
                            ),
                        ],
                      ),
                    ],
                  ],
                ),
              ),
            ),
            _buildFooter(context, viewPadding.bottom, matchCount),
          ],
        ),
      ),
      ),
    );
  }

  Widget _buildHeader(BuildContext context) {
    return Column(
      children: [
        Container(
          width: 38,
          height: 4,
          margin: const EdgeInsets.only(top: 9, bottom: 5),
          decoration: BoxDecoration(
            color: EvacuationStyle.handle,
            borderRadius: BorderRadius.circular(99),
          ),
        ),
        Padding(
          padding: const EdgeInsets.fromLTRB(
            bodyHorizontalPadding,
            5,
            bodyHorizontalPadding,
            12,
          ),
          child: Row(
            children: [
              const Expanded(
                child: Text(
                  'Filter tempat evakuasi',
                  style: TextStyle(
                    fontSize: 17,
                    fontWeight: FontWeight.w600,
                    color: EvacuationStyle.ink,
                  ),
                ),
              ),
              // 36 px visual circle inside a 44 px tap target.
              Semantics(
                button: true,
                label: 'Tutup filter',
                child: InkWell(
                  onTap: () => Navigator.of(context).maybePop(),
                  customBorder: const CircleBorder(),
                  child: SizedBox(
                    width: 44,
                    height: 44,
                    child: Center(
                      child: Container(
                        width: 36,
                        height: 36,
                        decoration: const BoxDecoration(
                          color: EvacuationStyle.fieldBackground,
                          shape: BoxShape.circle,
                        ),
                        child: const Icon(
                          Icons.close,
                          size: 23,
                          color: EvacuationStyle.mutedDark,
                        ),
                      ),
                    ),
                  ),
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildFooter(
    BuildContext context,
    double bottomInset,
    int matchCount,
  ) {
    return Container(
      padding: EdgeInsets.fromLTRB(
        bodyHorizontalPadding,
        12,
        bodyHorizontalPadding,
        14 + bottomInset,
      ),
      decoration: const BoxDecoration(
        color: EvacuationStyle.surface,
        border: Border(top: BorderSide(color: EvacuationStyle.hairline)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        mainAxisSize: MainAxisSize.min,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  '$matchCount lokasi cocok',
                  style: const TextStyle(
                    fontSize: 12,
                    color: EvacuationStyle.muted,
                  ),
                ),
              ),
              if (_hasFilters)
                TextButton(
                  onPressed: controller.clearFilters,
                  style: TextButton.styleFrom(
                    foregroundColor: EvacuationStyle.accentText,
                    minimumSize: const Size(0, 44),
                    padding: const EdgeInsets.symmetric(horizontal: 8),
                  ),
                  child: const Text('Hapus filter'),
                ),
            ],
          ),
          const SizedBox(height: 6),
          SizedBox(
            height: 46,
            child: FilledButton(
              onPressed: () => Navigator.of(context).maybePop(),
              style: FilledButton.styleFrom(
                backgroundColor: EvacuationStyle.accent,
                foregroundColor: Colors.white,
                textStyle: const TextStyle(
                  fontFamily: SigapTheme.fontFamily,
                  fontSize: 13,
                  fontWeight: FontWeight.w600,
                ),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(12),
                ),
              ),
              child: Text('Tampilkan $matchCount lokasi'),
            ),
          ),
        ],
      ),
    );
  }
}

class _SectionTitle extends StatelessWidget {
  const _SectionTitle(this.title, {this.first = false});

  final String title;
  final bool first;

  @override
  Widget build(BuildContext context) {
    return Container(
      margin: EdgeInsets.only(top: first ? 0 : 18, bottom: 8),
      padding: EdgeInsets.only(top: first ? 0 : 14),
      decoration: BoxDecoration(
        border: first
            ? null
            : const Border(top: BorderSide(color: EvacuationStyle.hairline)),
      ),
      child: Text(
        title,
        style: const TextStyle(
          fontSize: 13.5,
          fontWeight: FontWeight.w600,
          color: EvacuationStyle.ink,
        ),
      ),
    );
  }
}

class _AreaSelect extends StatelessWidget {
  const _AreaSelect({
    required this.value,
    required this.areas,
    required this.onChanged,
  });

  final String? value;
  final List<String> areas;
  final ValueChanged<String?> onChanged;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12),
      decoration: BoxDecoration(
        color: EvacuationStyle.surface,
        border: Border.all(color: EvacuationStyle.fieldBorder),
        borderRadius: BorderRadius.circular(EvacuationStyle.chipRadius),
      ),
      child: DropdownButtonHideUnderline(
        child: DropdownButton<String?>(
          value: value,
          hint: const Text(
            'Semua wilayah',
            style: TextStyle(fontSize: 13.5, color: EvacuationStyle.muted),
          ),
          isExpanded: true,
          icon: const Icon(Icons.keyboard_arrow_down, size: 22),
          style: const TextStyle(fontSize: 13.5, color: EvacuationStyle.ink),
          padding: const EdgeInsets.symmetric(vertical: 10),
          borderRadius: BorderRadius.circular(EvacuationStyle.chipRadius),
          items: [
            const DropdownMenuItem<String?>(
              value: null,
              child: Text('Semua wilayah'),
            ),
            for (final area in areas)
              DropdownMenuItem<String?>(
                value: area,
                child: Text(area, maxLines: 1, overflow: TextOverflow.ellipsis),
              ),
          ],
          onChanged: onChanged,
        ),
      ),
    );
  }
}

/// Displays the [EvacuationFilterSheet] as a modal bottom sheet overlay.
///
/// Uses [showModalBottomSheet] with `useRootNavigator: true` so the modal route
/// covers the entire app interface with a dimming barrier, blocks interaction
/// with the page behind it, and dismisses with the native drag gesture.
Future<void> showEvacuationFilterSheet({
  required BuildContext context,
  required EvacuationController controller,
}) async {
  await showModalBottomSheet<void>(
    context: context,
    useRootNavigator: true,
    isScrollControlled: true,
    useSafeArea: true,
    backgroundColor: EvacuationStyle.surface,
    barrierColor: const Color(0x73000000),
    shape: const RoundedRectangleBorder(
      borderRadius: BorderRadius.vertical(
        top: Radius.circular(EvacuationStyle.sheetRadius),
      ),
    ),
    builder: (context) {
      return ListenableBuilder(
        listenable: controller,
        builder: (context, _) => EvacuationFilterSheet(controller: controller),
      );
    },
  );
}
