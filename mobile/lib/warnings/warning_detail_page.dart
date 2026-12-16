import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../evacuation/evacuation_page.dart';
import '../theme/sigap_theme.dart';
import '../widgets/app_status_widgets.dart';
import '../widgets/sigap_civic_widgets.dart';
import 'disaster_warning.dart';
import 'warning_service.dart';

class WarningDetailPage extends StatefulWidget {
  const WarningDetailPage({
    super.key,
    required this.warningId,
    this.initialWarning,
    this.service,
  });

  final int warningId;
  final DisasterWarning? initialWarning;
  final WarningService? service;

  @override
  State<WarningDetailPage> createState() => _WarningDetailPageState();
}

class _WarningDetailPageState extends State<WarningDetailPage> {
  late final Future<DisasterWarning> _warning = _loadWarning();

  Future<DisasterWarning> _loadWarning() {
    final cached = widget.initialWarning;
    if (cached != null) {
      if (cached.isRecordedIncident ||
          (cached.expiresAt?.isAfter(DateTime.now()) ?? false)) {
        return Future.value(cached);
      }
      return Future.error(
        const WarningApiException('Masa berlaku peringatan telah berakhir.'),
      );
    }
    return (widget.service ?? WarningService()).fetchWarning(widget.warningId);
  }

  Future<void> _openSourceUrl(String rawUrl) async {
    final uri = Uri.tryParse(rawUrl.trim());
    if (uri == null || (uri.scheme != 'http' && uri.scheme != 'https')) return;
    await launchUrl(uri, mode: LaunchMode.externalApplication);
  }

  IconData _hazardIcon(String disasterType) {
    final type = disasterType.toLowerCase();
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

  List<String> _safetyGuidance(DisasterWarning warning) {
    final type = warning.disasterType.toLowerCase();
    if (type.contains('banjir') || type.contains('hujan')) {
      return const [
        'Hindari melintasi ruas jalan atau jembatan tergenang arus deras.',
        'Matikan aliran listrik rumah apabila air mulai masuk ke lantai dasar.',
        'Siapkan tas siaga 72 jam dan pantau rute ke posko evakuasi terdekat.',
      ];
    }
    if (type.contains('gempa') || type.contains('tsunami')) {
      return const [
        'Berlindung di bawah meja kokoh; jauhi kaca, lemari, dan dinding retak.',
        'Setelah guncangan reda, keluar menuju ruang terbuka secara tertib.',
        'Jika di pesisir dan gempa kuat/lama, segera menuju dataran tinggi atau TEA.',
      ];
    }
    if (type.contains('longsor')) {
      return const [
        'Jauhi lereng curam, tebing basah, dan alur sungai yang tiba-tiba keruh.',
        'Waspadai retakan tanah baru atau suara gemuruh dari arah perbukitan.',
        'Segera mengungsi ke lokasi aman bila hujan lebat berlangsung berjam-jam.',
      ];
    }
    return const [
      'Pantau pembaruan resmi dari BMKG dan BPBD secara berkala.',
      'Pastikan ponsel terisi daya dan simpan nomor darurat 112 / BPBD.',
      'Kenali titik kumpul dan posko evakuasi terdekat dari lokasi Anda.',
    ];
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: SigapColors.canvasOf(context),
      appBar: AppBar(
        backgroundColor: SigapColors.surfaceOf(context),
        foregroundColor: SigapColors.inkOf(context),
        title: const Text('Detail Informasi Bencana'),
        bottom: const PreferredSize(
          preferredSize: Size.fromHeight(2),
          child: ColoredBox(
            color: SigapColors.sigap,
            child: SizedBox(height: 2, width: double.infinity),
          ),
        ),
      ),
      body: SigapCivicBackdrop(
        child: FutureBuilder<DisasterWarning>(
          future: _warning,
          builder: (context, snapshot) {
            if (snapshot.connectionState != ConnectionState.done) {
              return const Padding(
                padding: EdgeInsets.all(16),
                child: AppSkeletonList(rows: 3),
              );
            }
            if (snapshot.hasError) {
              return Padding(
                padding: const EdgeInsets.all(20),
                child: Center(
                  child: AppErrorState(
                    message:
                        'Peringatan tidak dapat dimuat: ${snapshot.error}',
                  ),
                ),
              );
            }

            final warning = snapshot.requireData;
            final activeSegments = warning.severityPriority >= 5
                ? 3
                : warning.severityPriority >= 3
                ? 2
                : 1;
            final guidance = _safetyGuidance(warning);

            return ListView(
              padding: const EdgeInsets.fromLTRB(16, 16, 16, 28),
              children: [
                // 1. Swiss Editorial Hero Briefing Card with Map Backdrop
                Container(
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(12),
                    boxShadow: warning.isOfficialWarning
                        ? SigapColors.crimsonShadows
                        : SigapColors.cardShadows,
                  ),
                  child: ClipRRect(
                    borderRadius: BorderRadius.circular(12),
                    child: Stack(
                      children: [
                        Positioned.fill(
                          child: Image.asset(
                            'assets/images/map_dummy1.png',
                            fit: BoxFit.cover,
                            errorBuilder: (_, _, _) => const SizedBox.shrink(),
                          ),
                        ),
                        Positioned.fill(
                          child: DecoratedBox(
                            decoration: BoxDecoration(
                              gradient: LinearGradient(
                                begin: Alignment.topLeft,
                                end: Alignment.bottomRight,
                                colors: warning.isOfficialWarning
                                    ? const [
                                        Color(0xF011060B),
                                        Color(0xD97D0218),
                                        Color(0xC7D2002F),
                                      ]
                                    : const [
                                        Color(0xF0111827),
                                        Color(0xD91F2937),
                                        Color(0xCC374151),
                                      ],
                              ),
                            ),
                          ),
                        ),
                        Padding(
                          padding: const EdgeInsets.all(18),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                children: [
                                  Container(
                                    width: 34,
                                    height: 34,
                                    decoration: BoxDecoration(
                                      color: const Color(0x2EFFFFFF),
                                      borderRadius: BorderRadius.circular(8),
                                    ),
                                    child: Icon(
                                      _hazardIcon(warning.disasterType),
                                      color: Colors.white,
                                      size: 19,
                                    ),
                                  ),
                                  const SizedBox(width: 10),
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment:
                                          CrossAxisAlignment.start,
                                      children: [
                                        Text(
                                          warning.isOfficialWarning
                                              ? 'PERINGATAN DINI RESMI · ${warning.source.toUpperCase()}'
                                              : 'CATATAN KEJADIAN · ${warning.source.toUpperCase()}',
                                          maxLines: 1,
                                          overflow: TextOverflow.ellipsis,
                                          style: const TextStyle(
                                            color: Color(0xFFFFDFE4),
                                            fontSize: 10,
                                            fontWeight: FontWeight.w600,
                                            letterSpacing: 0.6,
                                          ),
                                        ),
                                        Text(
                                          warning.disasterType,
                                          style: const TextStyle(
                                            color: Colors.white,
                                            fontSize: 12,
                                            fontWeight: FontWeight.w600,
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 14),
                              Text(
                                warning.title,
                                style: const TextStyle(
                                  color: Colors.white,
                                  fontSize: 21,
                                  height: 1.25,
                                  fontWeight: FontWeight.w700,
                                  letterSpacing: -0.35,
                                ),
                              ),
                              const SizedBox(height: 12),
                              if (warning.isOfficialWarning) ...[
                                Row(
                                  children: [
                                    for (var i = 0; i < 3; i++)
                                      Expanded(
                                        child: Container(
                                          height: 4,
                                          margin: EdgeInsets.only(
                                            right: i < 2 ? 5 : 0,
                                          ),
                                          decoration: BoxDecoration(
                                            color: i < activeSegments
                                                ? const Color(0xFFFFB82E)
                                                : const Color(0x45FFFFFF),
                                            borderRadius: BorderRadius.circular(
                                              2,
                                            ),
                                          ),
                                        ),
                                      ),
                                  ],
                                ),
                                const SizedBox(height: 8),
                                Wrap(
                                  spacing: 8,
                                  runSpacing: 6,
                                  children: [
                                    _heroPill('Severity: ${warning.severity}'),
                                    if (warning.urgency != null)
                                      _heroPill('Urgensi: ${warning.urgency!}'),
                                    _heroPill(
                                      's/d ${warning.formattedExpiresAt}',
                                    ),
                                  ],
                                ),
                              ],
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                ),

                const SizedBox(height: 14),

                // 2. Swiss Specification Table
                SigapCivicCard(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text(
                        '01 / SPESIFIKASI & MASA BERLAKU',
                        style: TextStyle(
                          fontSize: 10,
                          fontWeight: FontWeight.w700,
                          letterSpacing: 0.7,
                          color: SigapColors.sigap,
                        ),
                      ),
                      const SizedBox(height: 12),
                      _specRow('Wilayah', warning.affectedArea),
                      if (warning.urgency != null)
                        _specRow('Urgensi', warning.urgency!),
                      if (warning.isOfficialWarning)
                        _specRow('Severity dari sumber', warning.severity),
                      _specRow(
                        warning.isOfficialWarning
                            ? 'Diterbitkan'
                            : 'Tanggal kejadian',
                        warning.formattedPublishedAt,
                      ),
                      if (warning.isOfficialWarning && warning.startsAt != null)
                        _specRow('Mulai berlaku', warning.formattedStartsAt),
                      if (warning.isOfficialWarning)
                        _specRow('Berlaku sampai', warning.formattedExpiresAt),
                      _specRow('Sumber', warning.source),
                      _specRow(
                        'Tautan sumber',
                        warning.sourceUrl,
                        isLast: true,
                        onTap: () => _openSourceUrl(warning.sourceUrl),
                      ),
                    ],
                  ),
                ),

                const SizedBox(height: 14),

                // 3. Modern Editorial Briefing Copy
                SigapCivicCard(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text(
                        '02 / URAIAN & INFORMASI RESMI',
                        style: TextStyle(
                          fontSize: 10,
                          fontWeight: FontWeight.w700,
                          letterSpacing: 0.7,
                          color: SigapColors.sigap,
                        ),
                      ),
                      const SizedBox(height: 10),
                      SelectableText(
                        warning.description,
                        style: TextStyle(
                          fontSize: 14.5,
                          height: 1.65,
                          color: SigapColors.inkOf(context),
                        ),
                      ),
                    ],
                  ),
                ),

                const SizedBox(height: 14),

                // 4. Contextual Safety Guidance (Modern Editorial Education)
                SigapCivicCard(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        '03 / PANDUAN KESELAMATAN CEPAT',
                        style: TextStyle(
                          fontSize: 10,
                          fontWeight: FontWeight.w700,
                          letterSpacing: 0.7,
                          color: SigapColors.accentOf(context),
                        ),
                      ),
                      const SizedBox(height: 10),
                      for (var i = 0; i < guidance.length; i++)
                        Padding(
                          padding: EdgeInsets.only(
                            bottom: i == guidance.length - 1 ? 0 : 9,
                          ),
                          child: Row(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                '0${i + 1}',
                                style: TextStyle(
                                  fontSize: 11,
                                  fontWeight: FontWeight.w700,
                                  color: SigapColors.accentOf(context),
                                ),
                              ),
                              const SizedBox(width: 10),
                              Expanded(
                                child: Text(
                                  guidance[i],
                                  style: TextStyle(
                                    fontSize: 13,
                                    height: 1.45,
                                    color: SigapColors.slateOf(context),
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ),
                    ],
                  ),
                ),

                const SizedBox(height: 16),

                FilledButton.icon(
                  onPressed: () => Navigator.of(context).push(
                    MaterialPageRoute<void>(
                      builder: (_) => const EvacuationPage(),
                    ),
                  ),
                  icon: const Icon(Icons.location_city_outlined, size: 18),
                  label: const Text('Lihat Posko Evakuasi Terdekat'),
                  style: FilledButton.styleFrom(
                    backgroundColor: SigapColors.sigap,
                    minimumSize: const Size.fromHeight(50),
                  ),
                ),
              ],
            );
          },
        ),
      ),
    );
  }

  Widget _heroPill(String text) => Container(
    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
    decoration: BoxDecoration(
      color: const Color(0x2BFFFFFF),
      borderRadius: BorderRadius.circular(5),
    ),
    child: Text(
      text,
      style: const TextStyle(
        color: Colors.white,
        fontSize: 10.5,
        fontWeight: FontWeight.w500,
      ),
    ),
  );

  Widget _specRow(
    String label,
    String value, {
    bool isLast = false,
    VoidCallback? onTap,
  }) => Column(
    crossAxisAlignment: CrossAxisAlignment.start,
    children: [
      Text(
        label.toUpperCase(),
        style: TextStyle(
          color: SigapColors.mutedOf(context),
          fontSize: 10,
          fontWeight: FontWeight.w600,
          letterSpacing: 0.4,
        ),
      ),
      const SizedBox(height: 3),
      if (onTap != null)
        InkWell(
          onTap: onTap,
          child: Text(
            value,
            style: TextStyle(
              fontSize: 13,
              color: SigapColors.accentOf(context),
              decoration: TextDecoration.underline,
            ),
          ),
        )
      else
        SelectableText(
          value,
          style: TextStyle(
            fontSize: 13.5,
            fontWeight: FontWeight.w500,
            color: SigapColors.inkOf(context),
            height: 1.4,
          ),
        ),
      if (!isLast)
        Padding(
          padding: const EdgeInsets.symmetric(vertical: 10),
          child: Divider(height: 1, color: SigapColors.borderOf(context)),
        ),
    ],
  );
}
