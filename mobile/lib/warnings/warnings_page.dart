import 'package:material_ui/material_ui.dart';

import '../theme/sigap_theme.dart';
import '../widgets/app_status_widgets.dart';
import '../widgets/sigap_civic_widgets.dart';
import 'disaster_warning.dart';
import 'warning_detail_page.dart';
import 'warning_service.dart';

class WarningsPage extends StatefulWidget {
  const WarningsPage({super.key, this.service, this.locationAddress});

  final WarningService? service;
  final String? locationAddress;

  @override
  State<WarningsPage> createState() => _WarningsPageState();
}

enum _WarningTab { all, earlyWarning, reportedIncident }

class _WarningsPageState extends State<WarningsPage> {
  late final WarningService _warningService =
      widget.service ?? WarningService();
  late Future<List<DisasterWarning>> _warnings = _load();
  final TextEditingController _searchController = TextEditingController();
  _WarningTab _selectedTab = _WarningTab.all;
  String? _selectedDisasterType;
  String _searchQuery = '';

  Future<List<DisasterWarning>> _load() async {
    final warnings = await _warningService.fetchActiveWarnings();
    final locationAddress = widget.locationAddress;
    if (locationAddress == null || locationAddress.trim().isEmpty) {
      return warnings;
    }

    return [...warnings]..sort((first, second) {
      final firstLocationPriority =
          first.affectsAdministrativeAddress(locationAddress) ? 1 : 0;
      final secondLocationPriority =
          second.affectsAdministrativeAddress(locationAddress) ? 1 : 0;
      final locationOrder = secondLocationPriority.compareTo(
        firstLocationPriority,
      );
      if (locationOrder != 0) return locationOrder;

      return DisasterWarning.comparePriority(first, second);
    });
  }

  void _reload() {
    setState(() {
      _warnings = _load();
    });
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: SigapColors.canvasOf(context),
      body: SigapCivicBackdrop(
        child: SafeArea(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Swiss Editorial Masthead
              Container(
                padding: const EdgeInsets.fromLTRB(16, 12, 16, 14),
                decoration: BoxDecoration(
                  color: SigapColors.surfaceOf(context),
                  border: const Border(
                    bottom: BorderSide(color: SigapColors.sigap, width: 2),
                  ),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Material(
                          color: SigapColors.tintOf(context),
                          borderRadius: BorderRadius.circular(8),
                          child: InkWell(
                            onTap: () => Navigator.of(context).maybePop(),
                            borderRadius: BorderRadius.circular(8),
                            child: SizedBox(
                              width: 40,
                              height: 40,
                              child: Icon(
                                Icons.arrow_back,
                                size: 20,
                                color: SigapColors.inkOf(context),
                              ),
                            ),
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                '01 / PEMANTAUAN RESMI · BMKG & BNPB',
                                style: TextStyle(
                                  fontSize: 9.5,
                                  fontWeight: FontWeight.w600,
                                  letterSpacing: 0.7,
                                  color: SigapColors.accentOf(context),
                                ),
                              ),
                              const SizedBox(height: 1),
                              Text(
                                'Peringatan Bencana',
                                style: TextStyle(
                                  fontSize: 21,
                                  fontWeight: FontWeight.w700,
                                  letterSpacing: -0.4,
                                  color: SigapColors.inkOf(context),
                                  height: 1.15,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 8),
                    Text(
                      'Informasi peringatan dini resmi dan catatan kejadian bencana untuk kesiapsiagaan cepat.',
                      style: TextStyle(
                        fontSize: 12.5,
                        height: 1.45,
                        color: SigapColors.slateOf(context),
                      ),
                    ),
                  ],
                ),
              ),

              // Search & Filter Controls
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 14, 16, 10),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Expanded(
                          child: TextField(
                            controller: _searchController,
                            onChanged: (value) => setState(() {
                              _searchQuery = value.trim().toLowerCase();
                            }),
                            style: TextStyle(
                              fontSize: 13.5,
                              color: SigapColors.inkOf(context),
                            ),
                            decoration: InputDecoration(
                              hintText: 'Cari wilayah atau jenis bencana...',
                              hintStyle: TextStyle(
                                fontSize: 13,
                                color: SigapColors.mutedOf(context),
                              ),
                              prefixIcon: Icon(
                                Icons.search,
                                size: 20,
                                color: SigapColors.mutedOf(context),
                              ),
                              filled: true,
                              fillColor: SigapColors.surfaceOf(context),
                              contentPadding: const EdgeInsets.symmetric(
                                horizontal: 12,
                                vertical: 13,
                              ),
                              border: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(10),
                                borderSide: BorderSide(
                                  color: SigapColors.borderOf(context),
                                ),
                              ),
                              enabledBorder: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(10),
                                borderSide: BorderSide(
                                  color: SigapColors.borderOf(context),
                                ),
                              ),
                              focusedBorder: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(10),
                                borderSide: const BorderSide(
                                  color: SigapColors.sigap,
                                  width: 1.5,
                                ),
                              ),
                            ),
                          ),
                        ),
                        const SizedBox(width: 10),
                        _OutlineIconButton(
                          icon: Icons.tune,
                          label: 'Filter jenis bencana',
                          hasActiveFilter: _selectedDisasterType != null,
                          onPressed: _showDisasterTypeFilter,
                        ),
                      ],
                    ),
                    const SizedBox(height: 12),
                    SingleChildScrollView(
                      scrollDirection: Axis.horizontal,
                      child: Row(
                        children: [
                          _TabChip(
                            label: 'Semua',
                            selected: _selectedTab == _WarningTab.all,
                            onTap: () => _selectTab(_WarningTab.all),
                          ),
                          const SizedBox(width: 8),
                          _TabChip(
                            label: 'Peringatan Dini',
                            selected: _selectedTab == _WarningTab.earlyWarning,
                            onTap: () => _selectTab(_WarningTab.earlyWarning),
                          ),
                          const SizedBox(width: 8),
                          _TabChip(
                            label: 'Kejadian Tercatat',
                            selected:
                                _selectedTab == _WarningTab.reportedIncident,
                            onTap: () =>
                                _selectTab(_WarningTab.reportedIncident),
                          ),
                        ],
                      ),
                    ),
                    if (_selectedDisasterType != null) ...[
                      const SizedBox(height: 8),
                      InputChip(
                        label: Text(
                          _selectedDisasterType!,
                          style: const TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w600,
                            color: SigapColors.sigapDark,
                          ),
                        ),
                        onDeleted: () => setState(() {
                          _selectedDisasterType = null;
                        }),
                        deleteIconColor: SigapColors.sigap,
                        backgroundColor: SigapColors.paper,
                        side: const BorderSide(color: SigapColors.blushBorder),
                      ),
                    ],
                  ],
                ),
              ),

              // Feed List
              Expanded(
                child: FutureBuilder<List<DisasterWarning>>(
                  future: _warnings,
                  builder: (context, snapshot) {
                    if (snapshot.connectionState != ConnectionState.done) {
                      return const SingleChildScrollView(
                        padding: EdgeInsets.fromLTRB(16, 4, 16, 20),
                        child: AppSkeletonList(rows: 4),
                      );
                    }
                    if (snapshot.hasError) {
                      return Padding(
                        padding: const EdgeInsets.all(20),
                        child: Center(
                          child: AppErrorState(
                            message:
                                'Peringatan tidak dapat dimuat. Periksa koneksi.',
                            onAction: _reload,
                          ),
                        ),
                      );
                    }

                    final warnings = _filterWarnings(snapshot.data ?? []);
                    if (warnings.isEmpty) {
                      final isIncidentTab =
                          _selectedTab == _WarningTab.reportedIncident;
                      return Padding(
                        padding: const EdgeInsets.all(20),
                        child: Center(
                          child: AppEmptyState(
                            icon: isIncidentTab
                                ? Icons.article_outlined
                                : Icons.notifications_none,
                            title: isIncidentTab
                                ? 'Belum ada catatan kejadian'
                                : 'Tidak ada peringatan aktif',
                            message: isIncidentTab
                                ? _warningService.incidentSourceStatus ==
                                          'unavailable'
                                      ? 'Catatan kejadian BNPB belum dapat dimuat. Peringatan BMKG tetap tersedia jika ada.'
                                      : 'Belum ada catatan kejadian terbaru dari BNPB.'
                                : _searchQuery.isNotEmpty ||
                                      _selectedDisasterType != null
                                ? 'Tidak ada peringatan yang cocok dengan pencarian atau filter.'
                                : 'Tidak ada peringatan resmi yang aktif.',
                          ),
                        ),
                      );
                    }

                    return Column(
                      children: [
                        if (_warningService.incidentSourceStatus ==
                                'unavailable' ||
                            _warningService.incidentSourceStatus == 'stale')
                          Padding(
                            padding: const EdgeInsets.fromLTRB(16, 0, 16, 10),
                            child: Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 12,
                                vertical: 9,
                              ),
                              decoration: BoxDecoration(
                                color: SigapColors.amberSoft,
                                borderRadius: BorderRadius.circular(8),
                                border: Border.all(
                                  color: const Color(0xFFFDE68A),
                                ),
                              ),
                              child: Row(
                                children: [
                                  const Icon(
                                    Icons.info_outline,
                                    size: 16,
                                    color: SigapColors.amber,
                                  ),
                                  const SizedBox(width: 8),
                                  Expanded(
                                    child: Text(
                                      _warningService.incidentSourceStatus ==
                                              'stale'
                                          ? 'Catatan BNPB memakai data tersimpan; pembaruan sumber gagal.'
                                          : 'Catatan kejadian BNPB belum dapat dihubungi. Peringatan BMKG tetap tersedia jika ada.',
                                      style: const TextStyle(
                                        color: Color(0xFF92400E),
                                        fontSize: 11.5,
                                        height: 1.35,
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ),
                        Expanded(
                          child: RefreshIndicator(
                            color: SigapColors.sigap,
                            onRefresh: () async {
                              _reload();
                              await _warnings;
                            },
                            child: ListView.separated(
                              key: const PageStorageKey('warnings-list-scroll'),
                              padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
                              itemCount: warnings.length,
                              separatorBuilder: (_, _) =>
                                  const SizedBox(height: 12),
                              itemBuilder: (context, index) => _WarningCard(
                                warning: warnings[index],
                                onTap: () => Navigator.of(context).push(
                                  MaterialPageRoute<void>(
                                    builder: (_) => WarningDetailPage(
                                      warningId: warnings[index].id,
                                      initialWarning: warnings[index],
                                      service: widget.service,
                                    ),
                                  ),
                                ),
                              ),
                            ),
                          ),
                        ),
                      ],
                    );
                  },
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  List<DisasterWarning> _filterWarnings(List<DisasterWarning> warnings) {
    return warnings.where((warning) {
      final matchesTab = switch (_selectedTab) {
        _WarningTab.all => true,
        _WarningTab.earlyWarning => warning.isOfficialWarning,
        _WarningTab.reportedIncident => warning.isRecordedIncident,
      };
      final matchesType =
          _selectedDisasterType == null ||
          warning.disasterType.toLowerCase() ==
              _selectedDisasterType!.toLowerCase();
      final searchableText =
          '${warning.title} ${warning.disasterType} ${warning.affectedArea} ${warning.source}'
              .toLowerCase();
      return matchesTab && matchesType && searchableText.contains(_searchQuery);
    }).toList();
  }

  void _selectTab(_WarningTab tab) {
    setState(() {
      _selectedTab = tab;
    });
  }

  Future<void> _showDisasterTypeFilter() async {
    List<DisasterWarning> warnings;
    try {
      warnings = await _warnings;
    } catch (_) {
      return;
    }
    if (!mounted) return;

    final types =
        warnings
            .map((warning) => warning.disasterType)
            .where((type) => type.trim().isNotEmpty)
            .toSet()
            .toList()
          ..sort();

    await showModalBottomSheet<void>(
      context: context,
      showDragHandle: true,
      backgroundColor: SigapColors.paper,
      builder: (context) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 8, 20, 24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text(
                'FILTER JENIS BENCANA',
                style: TextStyle(
                  fontSize: 10,
                  fontWeight: FontWeight.w600,
                  letterSpacing: 0.7,
                  color: SigapColors.sigap,
                ),
              ),
              const SizedBox(height: 4),
              const Text(
                'Jenis bencana',
                style: TextStyle(
                  fontSize: 18,
                  fontWeight: FontWeight.w700,
                  color: SigapColors.ink,
                ),
              ),
              const SizedBox(height: 12),
              ListTile(
                contentPadding: EdgeInsets.zero,
                title: const Text('Semua jenis'),
                trailing: _selectedDisasterType == null
                    ? const Icon(Icons.check, color: SigapColors.sigap)
                    : null,
                onTap: () {
                  setState(() => _selectedDisasterType = null);
                  Navigator.pop(context);
                },
              ),
              ...types.map(
                (type) => ListTile(
                  contentPadding: EdgeInsets.zero,
                  title: Text(type),
                  trailing: _selectedDisasterType == type
                      ? const Icon(Icons.check, color: SigapColors.sigap)
                      : null,
                  onTap: () {
                    setState(() => _selectedDisasterType = type);
                    Navigator.pop(context);
                  },
                ),
              ),
              if (types.isEmpty)
                const Padding(
                  padding: EdgeInsets.symmetric(vertical: 8),
                  child: Text('Jenis bencana belum tersedia.'),
                ),
            ],
          ),
        ),
      ),
    );
  }
}

class _WarningCard extends StatelessWidget {
  const _WarningCard({required this.warning, required this.onTap});

  final DisasterWarning warning;
  final VoidCallback onTap;

  IconData _hazardIcon() {
    final type = warning.disasterType.toLowerCase();
    if (type.contains('banjir') || type.contains('tsunami')) {
      return Icons.water_rounded;
    }
    if (type.contains('gempa')) return Icons.waves_rounded;
    if (type.contains('longsor')) return Icons.landscape_rounded;
    if (type.contains('kebakaran') || type.contains('karhutla')) {
      return Icons.local_fire_department_rounded;
    }
    if (type.contains('hujan') ||
        type.contains('petir') ||
        type.contains('cuaca') ||
        type.contains('angin')) {
      return Icons.thunderstorm_rounded;
    }
    return Icons.warning_amber_rounded;
  }

  Color _accentColor() {
    if (!warning.isOfficialWarning) return SigapColors.slate;
    if (warning.severityPriority >= 4) return SigapColors.sigap;
    if (warning.severityPriority == 3) return SigapColors.amber;
    return SigapColors.sigapDark;
  }

  @override
  Widget build(BuildContext context) {
    final accent = _accentColor();

    return SigapCivicCard(
      onTap: onTap,
      borderRadius: 12,
      padding: EdgeInsets.zero,
      child: IntrinsicHeight(
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // Swiss 4px semantic left severity bar
            Container(width: 4, color: accent),
            Expanded(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(14, 13, 14, 13),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    // Editorial top metadata row
                    Row(
                      children: [
                        Container(
                          width: 30,
                          height: 30,
                          decoration: BoxDecoration(
                            color: accent.withValues(alpha: 0.12),
                            borderRadius: BorderRadius.circular(7),
                          ),
                          child: Icon(_hazardIcon(), color: accent, size: 17),
                        ),
                        const SizedBox(width: 9),
                        Expanded(
                          child: Wrap(
                            spacing: 6,
                            runSpacing: 4,
                            children: [
                              _Badge(
                                label: warning.isOfficialWarning
                                    ? 'PERINGATAN DINI'
                                    : 'KEJADIAN TERCATAT',
                                background: warning.isOfficialWarning
                                    ? SigapColors.blush
                                    : const Color(0xFFF1F5F9),
                                foreground: warning.isOfficialWarning
                                    ? SigapColors.sigapDark
                                    : SigapColors.slate,
                              ),
                              _Badge(
                                label: warning.disasterType,
                                background: const Color(0xFFFFF5F6),
                                foreground: accent,
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(width: 6),
                        _Badge(
                          label: warning.isOfficialWarning
                              ? 'Aktif'
                              : 'Tercatat',
                          background: warning.isOfficialWarning
                              ? SigapColors.emeraldSoft
                              : const Color(0xFFF1F5F9),
                          foreground: warning.isOfficialWarning
                              ? SigapColors.emerald
                              : SigapColors.slate,
                        ),
                      ],
                    ),
                    const SizedBox(height: 10),
                    // Bold Swiss editorial headline
                    Text(
                      warning.title,
                      maxLines: 3,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontSize: 15.5,
                        fontWeight: FontWeight.w700,
                        letterSpacing: -0.25,
                        color: SigapColors.inkOf(context),
                        height: 1.32,
                      ),
                    ),
                    const SizedBox(height: 6),
                    Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Padding(
                          padding: const EdgeInsets.only(top: 1),
                          child: Icon(
                            Icons.location_on_outlined,
                            size: 14,
                            color: SigapColors.accentOf(context),
                          ),
                        ),
                        const SizedBox(width: 4),
                        Expanded(
                          child: Text(
                            warning.affectedArea,
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(
                              color: SigapColors.slateOf(context),
                              fontSize: 12,
                              height: 1.35,
                            ),
                          ),
                        ),
                      ],
                    ),
                    if (warning.incidentCount != null) ...[
                      const SizedBox(height: 6),
                      Text(
                        'Jumlah kejadian dalam catatan BNPB: ${warning.incidentCount}',
                        style: TextStyle(
                          color: SigapColors.mutedOf(context),
                          fontSize: 11.5,
                        ),
                      ),
                    ],
                    Padding(
                      padding: const EdgeInsets.symmetric(vertical: 10),
                      child: Divider(
                        height: 1,
                        color: SigapColors.borderOf(context),
                      ),
                    ),
                    Row(
                      children: [
                        Icon(
                          Icons.schedule,
                          color: SigapColors.mutedOf(context),
                          size: 13,
                        ),
                        const SizedBox(width: 4),
                        Expanded(
                          child: Text(
                            '${warning.source} · ${warning.formattedPublishedAt}',
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(
                              color: SigapColors.mutedOf(context),
                              fontSize: 11,
                            ),
                          ),
                        ),
                        const SizedBox(width: 8),
                        Text(
                          'Lihat Detail →',
                          style: TextStyle(
                            color: SigapColors.accentOf(context),
                            fontWeight: FontWeight.w700,
                            fontSize: 11.5,
                          ),
                        ),
                      ],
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
}

class _Badge extends StatelessWidget {
  const _Badge({
    required this.label,
    required this.background,
    required this.foreground,
  });

  final String label;
  final Color background;
  final Color foreground;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 3),
      decoration: BoxDecoration(
        color: background,
        borderRadius: BorderRadius.circular(5),
      ),
      child: Text(
        label,
        maxLines: 1,
        overflow: TextOverflow.ellipsis,
        style: TextStyle(
          color: foreground,
          fontSize: 10,
          fontWeight: FontWeight.w600,
          letterSpacing: 0.2,
        ),
      ),
    );
  }
}

class _TabChip extends StatelessWidget {
  const _TabChip({
    required this.label,
    required this.selected,
    required this.onTap,
  });

  final String label;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return ChoiceChip(
      label: Text(label),
      selected: selected,
      showCheckmark: false,
      onSelected: (_) => onTap(),
      backgroundColor: SigapColors.surfaceOf(context),
      selectedColor: SigapColors.sigap,
      side: BorderSide(
        color: selected ? SigapColors.sigap : SigapColors.borderOf(context),
      ),
      labelStyle: TextStyle(
        fontFamily: SigapTheme.fontFamily,
        color: selected ? Colors.white : SigapColors.inkOf(context),
        fontSize: 12,
        fontWeight: selected ? FontWeight.w600 : FontWeight.w500,
      ),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(100)),
    );
  }
}

class _OutlineIconButton extends StatelessWidget {
  const _OutlineIconButton({
    required this.icon,
    required this.label,
    required this.onPressed,
    this.hasActiveFilter = false,
  });

  final IconData icon;
  final String label;
  final VoidCallback onPressed;
  final bool hasActiveFilter;

  @override
  Widget build(BuildContext context) {
    return Semantics(
      button: true,
      label: label,
      child: Material(
        color: SigapColors.surfaceOf(context),
        borderRadius: BorderRadius.circular(10),
        child: InkWell(
          onTap: onPressed,
          borderRadius: BorderRadius.circular(10),
          child: Container(
            width: 48,
            height: 48,
            decoration: BoxDecoration(
              border: Border.all(
                color: hasActiveFilter
                    ? SigapColors.sigap
                    : SigapColors.borderOf(context),
                width: hasActiveFilter ? 1.5 : 1,
              ),
              borderRadius: BorderRadius.circular(10),
            ),
            child: Stack(
              alignment: Alignment.center,
              children: [
                Icon(
                  icon,
                  size: 22,
                  color: hasActiveFilter
                      ? SigapColors.accentOf(context)
                      : SigapColors.inkOf(context),
                ),
                if (hasActiveFilter)
                  Positioned(
                    top: 9,
                    right: 9,
                    child: Container(
                      width: 7,
                      height: 7,
                      decoration: const BoxDecoration(
                        color: SigapColors.sigap,
                        shape: BoxShape.circle,
                      ),
                    ),
                  ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
