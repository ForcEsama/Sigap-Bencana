import 'package:material_ui/material_ui.dart';

import '../../theme/sigap_theme.dart';
import '../risk_map_controller.dart';
import '../risk_map_models.dart';
import '../risk_map_style.dart';

/// The bottom settings sheet: basemap choice, IRBI filters and InaRISK layers.
///
/// Presented via [showRiskMapFilterSheet] so the framework renders a true
/// modal route above the entire page—including the bottom navigation bar—with
/// a dimming scrim, full pointer/semantics blocking behind the sheet, native
/// drag-to-dismiss, and automatic restoration of the navbar on dismissal.
class RiskMapFilterSheet extends StatelessWidget {
  const RiskMapFilterSheet({required this.controller, super.key});

  final RiskMapController controller;

  /// The sheet never grows past this share of the viewport, keeping part of
  /// the map visible behind the scrim.
  static const double maxHeightFactor = 0.78;

  /// Horizontal padding used by the sheet body.
  static const double bodyHorizontalPadding = 20;

  @override
  Widget build(BuildContext context) {
    final media = MediaQuery.of(context);
    final maxHeight = media.size.height * maxHeightFactor;
    final viewPadding = media.viewPadding;

    return ConstrainedBox(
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
                // Keep the sheet surface flush to the bottom edge while
                // clearing the system navigation bar and horizontal cutouts.
                padding: EdgeInsets.fromLTRB(
                  bodyHorizontalPadding + viewPadding.left,
                  0,
                  bodyHorizontalPadding + viewPadding.right,
                  22 + viewPadding.bottom,
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    _Section(
                      first: true,
                      title: 'Jenis peta',
                      child: _buildBasemapOptions(),
                    ),
                    if (controller.mode == RiskMapMode.irbi)
                      _Section(title: 'Detail peta', child: _buildIrbiDetails())
                    else
                      _Section(
                        title: 'Detail peta',
                        child: _buildInaRiskDetails(),
                      ),
                    const Padding(
                      padding: EdgeInsets.only(top: 8),
                      child: Text(
                        'IRBI adalah indeks risiko wilayah kabupaten/kota, '
                        'bukan nilai risiko pada setiap titik GPS.',
                        style: TextStyle(
                          fontSize: 10,
                          height: 1.45,
                          color: RiskMapStyle.muted,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ],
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
            color: RiskMapStyle.handle,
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
                  'Pengaturan peta',
                  style: TextStyle(fontSize: 17, fontWeight: FontWeight.w600),
                ),
              ),
              // 36 px visual circle inside a 44 px tap target.
              Semantics(
                button: true,
                label: 'Tutup pengaturan peta',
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
                          color: Color(0xFFF3F4F6),
                          shape: BoxShape.circle,
                        ),
                        child: const Icon(
                          Icons.close,
                          size: 23,
                          color: RiskMapStyle.inactiveText,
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

  Widget _buildBasemapOptions() {
    return Row(
      children: [
        Expanded(
          child: _BasemapOption(
            label: 'Default',
            selected: controller.basemap == RiskMapBasemap.osm,
            preview: const _BasemapPreview.defaultMap(),
            onTap: () => controller.selectBasemap(RiskMapBasemap.osm),
          ),
        ),
        const SizedBox(width: 14),
        Expanded(
          child: _BasemapOption(
            label: 'Satelit',
            selected: controller.basemap == RiskMapBasemap.satellite,
            preview: const _BasemapPreview.satellite(),
            onTap: () => controller.selectBasemap(RiskMapBasemap.satellite),
          ),
        ),
      ],
    );
  }

  Widget _buildIrbiDetails() {
    final selectedIndex = controller.irbiIndex ?? '';
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        const _FieldLabel('Tahun data IRBI'),
        _SelectField<String>(
          value: controller.irbiYear,
          items: const [
            DropdownMenuItem(value: '2025', child: Text('2025')),
            DropdownMenuItem(value: '2024', child: Text('2024')),
          ],
          onChanged: (value) {
            if (value != null) controller.selectIrbiYear(value);
          },
        ),
        const SizedBox(height: 12),
        const _FieldLabel('Jenis indeks IRBI', bold: true),
        if (controller.irbiDisasterTypes.isEmpty &&
            controller.irbiUnavailableTypes.isEmpty)
          const Padding(
            padding: EdgeInsets.symmetric(vertical: 8),
            child: Text(
              'Daftar indeks IRBI belum dapat dimuat.',
              style: TextStyle(fontSize: 10, color: RiskMapStyle.muted),
            ),
          )
        else
          for (final type in controller.irbiDisasterTypes)
            _IrbiIndexOption(
              label: type.label,
              selected: type.key == selectedIndex,
              onTap: () => controller.selectIrbiIndex(type.key),
            ),
        for (final type in controller.irbiUnavailableTypes)
          _IrbiIndexOption(
            label: '${type.label} — belum tersedia',
            selected: false,
            onTap: null,
          ),
        const SizedBox(height: 6),
        Text(
          controller.irbiTitle,
          style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold),
        ),
        const Padding(
          padding: EdgeInsets.only(top: 2),
          child: Text(
            'Pilih jenis indeks untuk melihat data risiko.',
            style: TextStyle(fontSize: 10, color: Color(0xFF555555)),
          ),
        ),
      ],
    );
  }

  Widget _buildInaRiskDetails() {
    final available = controller.catalogAvailable;
    final layers = controller.inaRiskLayersForStudy;
    final selectedLayer =
        layers.any((layer) => layer.id == controller.inaRiskLayerId)
        ? controller.inaRiskLayerId
        : null;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        const _FieldLabel('Jenis kajian InaRISK'),
        _SelectField<String>(
          value: controller.inaRiskStudyType,
          items: const [
            DropdownMenuItem(value: 'bahaya', child: Text('Bahaya')),
            DropdownMenuItem(value: 'kerentanan', child: Text('Kerentanan')),
          ],
          onChanged: available
              ? (value) {
                  if (value != null) controller.selectStudyType(value);
                }
              : null,
        ),
        const SizedBox(height: 12),
        const _FieldLabel('Jenis bencana'),
        _SelectField<String>(
          value: selectedLayer,
          hint: available ? 'Pilih layer' : 'Belum tersedia',
          items: [
            for (final layer in layers)
              DropdownMenuItem(value: layer.id, child: Text(layer.label)),
          ],
          onChanged: available
              ? (value) {
                  if (value != null) {
                    controller.selectInaRiskLayer(value);
                  }
                }
              : null,
        ),
        if (controller.inaRiskLayerTitle.isEmpty)
          const Padding(
            padding: EdgeInsets.only(top: 8),
            child: Text(
              'Pilih jenis layer untuk menampilkan keterangan sumber.',
              style: TextStyle(fontSize: 10, color: RiskMapStyle.muted),
            ),
          ),
        if (controller.inaRiskLayerTitle.isNotEmpty)
          Padding(
            padding: const EdgeInsets.only(top: 8),
            child: Text(
              controller.inaRiskLayerTitle,
              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600),
            ),
          ),
        if (controller.inaRiskLayerDate.isNotEmpty)
          Padding(
            padding: const EdgeInsets.only(top: 2),
            child: Text(
              controller.inaRiskLayerDate,
              style: const TextStyle(fontSize: 10, color: Color(0xFF555555)),
            ),
          ),
      ],
    );
  }
}

class _Section extends StatelessWidget {
  const _Section({
    required this.title,
    required this.child,
    this.first = false,
  });

  final String title;
  final Widget child;
  final bool first;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: EdgeInsets.only(top: first ? 0 : 12, bottom: 14),
      decoration: BoxDecoration(
        border: first
            ? null
            : const Border(top: BorderSide(color: RiskMapStyle.sectionBorder)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.only(bottom: 12),
            child: Text(
              title,
              style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w600),
            ),
          ),
          child,
        ],
      ),
    );
  }
}

class _FieldLabel extends StatelessWidget {
  const _FieldLabel(this.label, {this.bold = false});

  final String label;
  final bool bold;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 7),
      child: Text(
        label,
        style: TextStyle(
          fontSize: 12,
          fontWeight: bold ? FontWeight.w600 : FontWeight.w500,
        ),
      ),
    );
  }
}

class _SelectField<T> extends StatelessWidget {
  const _SelectField({
    required this.value,
    required this.items,
    required this.onChanged,
    this.hint,
  });

  final T? value;
  final List<DropdownMenuItem<T>> items;
  final ValueChanged<T?>? onChanged;
  final String? hint;

  @override
  Widget build(BuildContext context) {
    final enabled = onChanged != null && items.isNotEmpty;

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12),
      decoration: BoxDecoration(
        color: enabled ? Colors.white : const Color(0xFFF9FAFB),
        border: Border.all(color: const Color(0xFFD1D5DB)),
        borderRadius: BorderRadius.circular(9),
      ),
      child: DropdownButtonHideUnderline(
        child: DropdownButton<T>(
          value: value,
          hint: hint == null
              ? null
              : Text(
                  hint!,
                  style: const TextStyle(
                    fontSize: 13,
                    color: RiskMapStyle.muted,
                  ),
                ),
          isExpanded: true,
          icon: const Icon(Icons.keyboard_arrow_down, size: 22),
          style: const TextStyle(
            fontSize: 13,
            color: Color(0xFF111827),
            fontFamily: 'Poppins',
          ),
          padding: const EdgeInsets.symmetric(vertical: 10),
          borderRadius: BorderRadius.circular(9),
          items: items,
          onChanged: enabled ? onChanged : null,
        ),
      ),
    );
  }
}

class _BasemapOption extends StatelessWidget {
  const _BasemapOption({
    required this.label,
    required this.selected,
    required this.preview,
    required this.onTap,
  });

  final String label;
  final bool selected;
  final _BasemapPreview preview;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      behavior: HitTestBehavior.opaque,
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.all(4),
        decoration: BoxDecoration(
          border: Border.all(
            color: selected ? RiskMapStyle.accent : Colors.transparent,
            width: 2,
          ),
          borderRadius: BorderRadius.circular(12),
        ),
        child: Column(
          children: [
            preview,
            const SizedBox(height: 7),
            Text(
              label,
              style: TextStyle(
                fontSize: 12,
                fontWeight: selected ? FontWeight.w600 : FontWeight.w400,
                color: selected
                    ? RiskMapStyle.accentText
                    : RiskMapStyle.inactiveText,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _BasemapPreview extends StatelessWidget {
  const _BasemapPreview.defaultMap()
    : _colors = const [
        Color(0xFFD8EFF1),
        Color(0xFFD8EFF1),
        Color(0xFFF2EDE4),
        Color(0xFFF2EDE4),
        Color(0xFFDCEBD8),
        Color(0xFFDCEBD8),
      ],
      _stops = const [0, 0.34, 0.34, 0.68, 0.68, 1],
      _icon = Icons.map_outlined,
      _iconColor = const Color(0xFF475569);

  const _BasemapPreview.satellite()
    : _colors = const [
        Color(0xFF233B2B),
        Color(0xFF506143),
        Color(0xFF1F3542),
        Color(0xFF1F3542),
        Color(0xFF6B7050),
        Color(0xFF6B7050),
      ],
      _stops = const [0, 0.45, 0.45, 0.62, 0.62, 1],
      _icon = Icons.satellite_alt,
      _iconColor = Colors.white;

  final List<Color> _colors;
  final List<double> _stops;
  final IconData _icon;
  final Color _iconColor;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: 76,
      height: 58,
      decoration: BoxDecoration(
        border: Border.all(color: const Color(0xFFD1D5DB)),
        borderRadius: BorderRadius.circular(10),
        gradient: LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: _colors,
          stops: _stops,
        ),
      ),
      child: Center(child: Icon(_icon, size: 34, color: _iconColor)),
    );
  }
}

class _IrbiIndexOption extends StatelessWidget {
  const _IrbiIndexOption({
    required this.label,
    required this.selected,
    required this.onTap,
  });

  final String label;
  final bool selected;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final enabled = onTap != null;
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(8),
      child: Container(
        constraints: const BoxConstraints(minHeight: 44),
        padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 7),
        decoration: BoxDecoration(
          color: selected ? const Color(0xFFFFF1F3) : Colors.transparent,
          borderRadius: BorderRadius.circular(8),
        ),
        child: Row(
          children: [
            Container(
              width: 19,
              height: 19,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                border: Border.all(
                  color: selected
                      ? RiskMapStyle.accent
                      : RiskMapStyle.radioBorder,
                  width: 2,
                ),
              ),
              child: selected
                  ? const Center(
                      child: SizedBox(
                        width: 9,
                        height: 9,
                        child: DecoratedBox(
                          decoration: BoxDecoration(
                            shape: BoxShape.circle,
                            color: RiskMapStyle.accent,
                          ),
                        ),
                      ),
                    )
                  : null,
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Text(
                label,
                style: TextStyle(
                  fontSize: 13,
                  color: enabled
                      ? const Color(0xFF252525)
                      : const Color(0xFF9CA3AF),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

/// Displays the [RiskMapFilterSheet] as a modal bottom sheet overlay.
///
/// Uses [showModalBottomSheet] with `useRootNavigator: true` so the modal
/// route covers the entire app interface—including the bottom navigation bar—
/// with a 45% black scrim barrier. Restores the controller's sheet state on
/// dismissal.
Future<void> showRiskMapFilterSheet({
  required BuildContext context,
  required RiskMapController controller,
}) async {
  controller.openSheet();
  try {
    await showModalBottomSheet<void>(
      context: context,
      useRootNavigator: true,
      isScrollControlled: true,
      useSafeArea: true,
      backgroundColor: Colors.white,
      barrierColor: const Color(0x73000000),
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (context) {
        return Theme(
          data: SigapTheme.light,
          child: ListenableBuilder(
            listenable: controller,
            builder: (context, _) => RiskMapFilterSheet(controller: controller),
          ),
        );
      },
    );
  } finally {
    controller.closeSheet();
  }
}
