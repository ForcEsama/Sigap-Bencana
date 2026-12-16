import 'package:material_ui/material_ui.dart';

import '../evacuation_controller.dart';
import '../evacuation_style.dart';
import 'evacuation_map_button.dart';
import 'evacuation_surface.dart';

/// The floating header card: back action, page title, live status, filter
/// action and the search field.
///
/// Everything sits on one opaque surface, so the header stays legible over any
/// map tile and the two map screens keep the same calm white chrome.
class EvacuationTopBar extends StatelessWidget {
  const EvacuationTopBar({
    required this.controller,
    required this.onOpenFilters,
    super.key,
  });

  final EvacuationController controller;
  final VoidCallback onOpenFilters;

  bool get _hasActiveFilters =>
      controller.areaFilter != null || controller.statusFilter != null;

  String get _statusLine {
    if (controller.isLoadingPlaces) {
      return 'Memuat data tempat evakuasi...';
    }
    if (controller.isDetectingLocation) {
      return 'Mencari lokasi Anda...';
    }
    if (controller.hasLocation) {
      final radius = (controller.nearbyRadiusKm ?? controller.radiusKm)
          .toStringAsFixed(0);
      return 'Radius $radius km dari lokasi Anda';
    }
    if (controller.isOffline) {
      return 'Menampilkan data tersimpan';
    }
    return 'Titik aman di sekitar Anda';
  }

  @override
  Widget build(BuildContext context) {
    return EvacuationSurface(
      padding: const EdgeInsets.fromLTRB(10, 10, 12, 12),
      radius: 16,
      shadows: EvacuationStyle.panelShadow,
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Row(
            children: [
              EvacuationMapButton(
                icon: Icons.arrow_back_rounded,
                label: 'Kembali',
                onPressed: () => Navigator.of(context).maybePop(),
                size: 44,
                background: EvacuationStyle.fieldBackground,
                iconColor: EvacuationStyle.mutedDark,
                borderColor: EvacuationStyle.fieldBorder,
                elevation: 0,
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Text(
                      'Tempat Evakuasi',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontSize: 17,
                        fontWeight: FontWeight.w700,
                        color: EvacuationStyle.ink,
                        height: 1.2,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Row(
                      children: [
                        if (controller.isLoadingPlaces ||
                            controller.isDetectingLocation) ...[
                          const SizedBox(
                            width: 10,
                            height: 10,
                            child: CircularProgressIndicator(
                              strokeWidth: 1.6,
                              color: EvacuationStyle.accent,
                            ),
                          ),
                          const SizedBox(width: 5),
                        ],
                        Expanded(
                          child: Text(
                            _statusLine,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(
                              fontSize: 12,
                              color: EvacuationStyle.muted,
                              height: 1.2,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 10),
              Stack(
                clipBehavior: Clip.none,
                children: [
                  EvacuationMapButton(
                    icon: Icons.tune,
                    label: 'Filter tempat evakuasi',
                    onPressed: onOpenFilters,
                    size: 44,
                    background: EvacuationStyle.accentSoft,
                    iconColor: EvacuationStyle.accent,
                    borderColor: EvacuationStyle.accentSoftBorder,
                    elevation: 0,
                  ),
                  if (_hasActiveFilters)
                    Positioned(
                      top: 1,
                      right: 1,
                      child: Container(
                        width: 10,
                        height: 10,
                        decoration: BoxDecoration(
                          color: EvacuationStyle.accent,
                          shape: BoxShape.circle,
                          border: Border.all(
                            color: EvacuationStyle.surface,
                            width: 2,
                          ),
                        ),
                      ),
                    ),
                ],
              ),
            ],
          ),
          const SizedBox(height: 10),
          _SearchField(controller: controller),
        ],
      ),
    );
  }
}

class _SearchField extends StatefulWidget {
  const _SearchField({required this.controller});

  final EvacuationController controller;

  @override
  State<_SearchField> createState() => _SearchFieldState();
}

class _SearchFieldState extends State<_SearchField> {
  late final TextEditingController _textController = TextEditingController(
    text: widget.controller.search,
  );
  final FocusNode _focusNode = FocusNode();

  @override
  void initState() {
    super.initState();
    widget.controller.addListener(_syncFromController);
  }

  @override
  void didUpdateWidget(_SearchField oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.controller != widget.controller) {
      oldWidget.controller.removeListener(_syncFromController);
      widget.controller.addListener(_syncFromController);
      _syncFromController();
    }
  }

  @override
  void dispose() {
    widget.controller.removeListener(_syncFromController);
    _focusNode.dispose();
    _textController.dispose();
    super.dispose();
  }

  /// Keeps the field in step when the search is cleared from outside, for
  /// example by the empty state's "Hapus pencarian" action.
  void _syncFromController() {
    final value = widget.controller.search;
    if (value == _textController.text || _focusNode.hasFocus) return;
    _textController.value = TextEditingValue(
      text: value,
      selection: TextSelection.collapsed(offset: value.length),
    );
    if (mounted) setState(() {});
  }

  void _clear() {
    _textController.clear();
    widget.controller.updateSearch('');
    _focusNode.requestFocus();
    setState(() {});
  }

  @override
  Widget build(BuildContext context) {
    final hasText = _textController.text.isNotEmpty;

    return Container(
      height: 46,
      decoration: BoxDecoration(
        color: EvacuationStyle.fieldBackground,
        borderRadius: BorderRadius.circular(EvacuationStyle.fieldRadius),
        border: Border.all(color: EvacuationStyle.fieldBorder),
      ),
      child: TextField(
        controller: _textController,
        focusNode: _focusNode,
        textInputAction: TextInputAction.search,
        style: const TextStyle(fontSize: 14, color: EvacuationStyle.ink),
        onChanged: (value) {
          widget.controller.updateSearch(value);
          setState(() {});
        },
        decoration: InputDecoration(
          isDense: true,
          hintText: 'Cari tempat evakuasi...',
          hintStyle: const TextStyle(
            fontSize: 14,
            color: EvacuationStyle.muted,
          ),
          prefixIcon: const Icon(
            Icons.search_rounded,
            size: 21,
            color: EvacuationStyle.muted,
          ),
          prefixIconConstraints: const BoxConstraints(
            minWidth: 44,
            minHeight: 44,
          ),
          suffixIcon: hasText
              ? IconButton(
                  onPressed: _clear,
                  tooltip: 'Hapus pencarian',
                  icon: const Icon(
                    Icons.close_rounded,
                    size: 19,
                    color: EvacuationStyle.mutedDark,
                  ),
                )
              : null,
          border: InputBorder.none,
          contentPadding: const EdgeInsets.symmetric(vertical: 13),
        ),
      ),
    );
  }
}
