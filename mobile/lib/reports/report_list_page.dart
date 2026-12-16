import 'package:material_ui/material_ui.dart';

import '../sos/sos_request.dart';
import '../sos/sos_sending_page.dart';
import '../sos/sos_service.dart';
import '../sos/sos_status_page.dart';
import '../theme/sigap_theme.dart';
import '../widgets/app_status_widgets.dart';
import '../widgets/sigap_civic_widgets.dart';
import 'report_detail_page.dart';
import 'report_form_page.dart';
import 'report_formatters.dart';
import 'report_service.dart';

class _ReportLoadResult {
  const _ReportLoadResult({this.page, this.error, this.sessionExpired = false});

  final ReportPage? page;
  final String? error;
  final bool sessionExpired;
}

class _SosLoadResult {
  const _SosLoadResult({this.page, this.error, this.sessionExpired = false});

  final SosRequestPage? page;
  final String? error;
  final bool sessionExpired;
}

class ReportListPage extends StatefulWidget {
  const ReportListPage({this.reportService, this.sosService, super.key});

  final ReportService? reportService;
  final SosService? sosService;

  @override
  State<ReportListPage> createState() => _ReportListPageState();
}

class _ReportListPageState extends State<ReportListPage> {
  static const Color red = SigapColors.sigap;
  static const Color blush = SigapColors.blush;

  late final ReportService _reportService =
      widget.reportService ?? ReportService();
  late final SosService _sosService = widget.sosService ?? SosService();
  final List<Map<String, dynamic>> _reports = [];
  List<SosRequest> _sosRequests = [];
  List<Map<String, dynamic>> _pendingSosRequests = [];

  bool _isLoading = true;
  bool _isLoadingMore = false;
  bool _reportsFromCache = false;
  bool _sosFromCache = false;
  String? _error;
  String? _sosError;
  int _currentPage = 1;
  int _lastPage = 1;

  @override
  void initState() {
    super.initState();
    _loadReports();
  }

  Future<void> _loadReports({bool loadMore = false}) async {
    if (loadMore && (_isLoadingMore || _currentPage >= _lastPage)) return;

    setState(() {
      if (loadMore) {
        _isLoadingMore = true;
      } else {
        _isLoading = true;
        _error = null;
      }
    });

    try {
      if (!loadMore) {
        try {
          final pending = await _sosService.fetchPendingRequests();
          if (mounted) setState(() => _pendingSosRequests = pending);
        } catch (error) {
          debugPrint('Gagal membaca antrean SOS lokal: $error');
        }
      }

      final results = await Future.wait([
        _loadReportPage(page: loadMore ? _currentPage + 1 : 1),
        if (!loadMore) _loadSosPage(),
      ]);
      final reportResult = results.first as _ReportLoadResult;
      final sosResult = loadMore ? null : results[1] as _SosLoadResult;

      if (reportResult.sessionExpired || sosResult?.sessionExpired == true) {
        if (mounted) {
          Navigator.of(
            context,
          ).pushNamedAndRemoveUntil('/welcome', (route) => false);
        }
        return;
      }

      if (!mounted) return;

      setState(() {
        if (reportResult.page != null) {
          if (loadMore) {
            _reports.addAll(reportResult.page!.reports);
          } else {
            _reports
              ..clear()
              ..addAll(reportResult.page!.reports);
          }
          _currentPage = reportResult.page!.currentPage;
          _lastPage = reportResult.page!.lastPage;
          _reportsFromCache = _reportService.lastReadFromCache;
        }
        _error = reportResult.error;
        if (sosResult?.page != null) {
          _sosRequests = sosResult!.page!.requests;
          _sosFromCache = _sosService.lastReadFromCache;
        }
        _sosError = sosResult?.error;
      });
    } finally {
      if (mounted) {
        setState(() {
          _isLoading = false;
          _isLoadingMore = false;
        });
      }
    }
  }

  Future<_ReportLoadResult> _loadReportPage({required int page}) async {
    try {
      return _ReportLoadResult(
        page: await _reportService.fetchReports(page: page),
      );
    } on ReportApiException catch (exception) {
      return _ReportLoadResult(
        error: exception.message,
        sessionExpired: exception.statusCode == 401,
      );
    } catch (error) {
      debugPrint('Gagal memuat laporan kejadian: $error');
      return const _ReportLoadResult(
        error: 'Laporan belum dapat dimuat. Periksa koneksi lalu coba lagi.',
      );
    }
  }

  Future<_SosLoadResult> _loadSosPage() async {
    try {
      return _SosLoadResult(page: await _sosService.fetchRequests());
    } on SosSessionExpired {
      return const _SosLoadResult(sessionExpired: true);
    } on SosApiException catch (exception) {
      return _SosLoadResult(error: exception.message);
    } catch (error) {
      debugPrint('Gagal memuat riwayat SOS: $error');
      return const _SosLoadResult(
        error:
            'Riwayat SOS belum dapat dimuat. Tarik halaman ke bawah untuk mencoba lagi.',
      );
    }
  }

  Future<void> _openCreateForm() async {
    final created = await Navigator.of(context).push<bool>(
      MaterialPageRoute<bool>(builder: (_) => const ReportFormPage()),
    );

    if (created == true && mounted) {
      await _loadReports();
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Laporan berhasil dikirim dan menunggu verifikasi.'),
          ),
        );
      }
    }
  }

  Future<void> _openReport(Map<String, dynamic> report) async {
    final id = int.tryParse(report['id']?.toString() ?? '');
    if (id == null) return;

    await Navigator.of(context).push<void>(
      MaterialPageRoute<void>(builder: (_) => ReportDetailPage(reportId: id)),
    );
  }

  Widget _sectionHeading(String code, String title) => Padding(
    padding: const EdgeInsets.only(top: 4, bottom: 10),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          code,
          style: const TextStyle(
            fontSize: 9.5,
            fontWeight: FontWeight.w700,
            letterSpacing: 0.7,
            color: SigapColors.sigap,
          ),
        ),
        const SizedBox(height: 1),
        Text(
          title,
          style: const TextStyle(
            fontSize: 17,
            fontWeight: FontWeight.w700,
            letterSpacing: -0.25,
            color: SigapColors.ink,
          ),
        ),
      ],
    ),
  );

  Widget _reportCard(Map<String, dynamic> report) {
    final verified = report['verification_status']?.toString() == 'verified';
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: SigapCivicCard(
        onTap: () => _openReport(report),
        borderRadius: 12,
        padding: EdgeInsets.zero,
        child: IntrinsicHeight(
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Container(
                width: 4,
                color: verified ? SigapColors.emerald : SigapColors.sigap,
              ),
              Expanded(
                child: Padding(
                  padding: const EdgeInsets.all(14),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Text(
                            reportTypeLabel(
                              report['disaster_type'],
                            ).toUpperCase(),
                            style: const TextStyle(
                              color: red,
                              fontWeight: FontWeight.w700,
                              fontSize: 10,
                              letterSpacing: 0.5,
                            ),
                          ),
                          const Spacer(),
                          const Icon(
                            Icons.chevron_right,
                            size: 18,
                            color: SigapColors.muted,
                          ),
                        ],
                      ),
                      const SizedBox(height: 4),
                      Text(
                        report['title']?.toString() ?? 'Laporan kejadian',
                        style: const TextStyle(
                          fontSize: 15,
                          fontWeight: FontWeight.w700,
                          letterSpacing: -0.2,
                          color: SigapColors.ink,
                        ),
                      ),
                      const SizedBox(height: 8),
                      Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Icon(
                            Icons.location_on_outlined,
                            size: 15,
                            color: red,
                          ),
                          const SizedBox(width: 4),
                          Expanded(
                            child: Text(
                              report['address']?.toString().trim().isNotEmpty ==
                                      true
                                  ? report['address'].toString()
                                  : 'Alamat tidak tersedia',
                              style: const TextStyle(
                                fontSize: 12,
                                color: SigapColors.slate,
                              ),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 10),
                      Wrap(
                        spacing: 6,
                        runSpacing: 6,
                        children: [
                          _statusChip(
                            verificationStatusLabel(
                              report['verification_status'],
                            ),
                            verified
                                ? SigapColors.emeraldSoft
                                : SigapColors.blush,
                            verified
                                ? SigapColors.emerald
                                : SigapColors.sigapDark,
                          ),
                          _statusChip(
                            handlingStatusLabel(report['handling_status']),
                            const Color(0xFFF1F5F9),
                            SigapColors.slate,
                          ),
                        ],
                      ),
                      const Padding(
                        padding: EdgeInsets.symmetric(vertical: 8),
                        child: Divider(
                          height: 1,
                          color: SigapColors.blushBorder,
                        ),
                      ),
                      Text(
                        'Dilaporkan ${reportDateLabel(report['created_at'])}',
                        style: const TextStyle(
                          fontSize: 11,
                          color: SigapColors.muted,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _statusChip(String label, Color background, Color foreground) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
      decoration: BoxDecoration(
        color: background,
        borderRadius: BorderRadius.circular(6),
      ),
      child: Text(
        label,
        style: TextStyle(
          fontSize: 10,
          fontWeight: FontWeight.w600,
          color: foreground,
        ),
      ),
    );
  }

  Widget _body() {
    if (_isLoading) {
      return const SingleChildScrollView(
        physics: AlwaysScrollableScrollPhysics(),
        padding: EdgeInsets.all(16),
        child: AppSkeletonList(rows: 5),
      );
    }

    if (_error != null &&
        _reports.isEmpty &&
        _sosRequests.isEmpty &&
        _pendingSosRequests.isEmpty) {
      return Padding(
        padding: const EdgeInsets.all(20),
        child: Center(
          child: AppErrorState(message: _error!, onAction: _loadReports),
        ),
      );
    }

    if (_reports.isEmpty &&
        _sosRequests.isEmpty &&
        _pendingSosRequests.isEmpty &&
        _sosError == null) {
      return Padding(
        padding: const EdgeInsets.all(20),
        child: Center(
          child: AppEmptyState(
            icon: Icons.assignment_outlined,
            title: 'Belum ada laporan',
            message: 'Laporan yang kamu kirim akan muncul di sini.',
            actionLabel: 'Buat laporan',
            onAction: _openCreateForm,
          ),
        ),
      );
    }

    return RefreshIndicator(
      onRefresh: _loadReports,
      color: red,
      child: ListView(
        key: const PageStorageKey('reports-list-scroll'),
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(16, 14, 16, 24),
        children: [
          if (_reportsFromCache || _sosFromCache)
            Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: Container(
                padding: const EdgeInsets.symmetric(
                  horizontal: 12,
                  vertical: 9,
                ),
                decoration: BoxDecoration(
                  color: SigapColors.amberSoft,
                  borderRadius: BorderRadius.circular(8),
                ),
                child: const Text(
                  'Offline · riwayat berasal dari data terakhir yang tersimpan.',
                  style: TextStyle(fontSize: 11.5, color: Color(0xFF92400E)),
                ),
              ),
            ),
          if (_error != null)
            Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: Text(
                'Pembaruan laporan gagal: $_error',
                style: const TextStyle(color: red, fontSize: 12),
              ),
            ),
          if (_sosError != null)
            Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: Text(
                _sosError!,
                style: const TextStyle(color: SigapColors.muted, fontSize: 12),
              ),
            ),
          if (_sosRequests.isNotEmpty || _sosError == null) ...[
            _sectionHeading('01 / DARURAT TERKIRIM', 'Permintaan SOS'),
            if (_sosRequests.isNotEmpty)
              ..._sosRequests.map(_sosCard)
            else
              const Padding(
                padding: EdgeInsets.only(bottom: 14),
                child: SigapCivicCard(
                  padding: EdgeInsets.all(14),
                  child: Text(
                    'Belum ada permintaan SOS yang dikirim.',
                    style: TextStyle(color: SigapColors.muted, fontSize: 12.5),
                  ),
                ),
              ),
          ],
          if (_pendingSosRequests.isNotEmpty) ...[
            _sectionHeading(
              '02 / ANTREAN OFFLINE',
              'Belum Terkirim dari Perangkat',
            ),
            ..._pendingSosRequests.map(_pendingSosCard),
          ],
          if (_reports.isNotEmpty)
            _sectionHeading('03 / PARTISIPASI WARGA', 'Laporan Kejadian'),
          ..._reports.map(_reportCard),
          if (_currentPage < _lastPage)
            Center(
              child: TextButton(
                onPressed: _isLoadingMore
                    ? null
                    : () => _loadReports(loadMore: true),
                child: _isLoadingMore
                    ? const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(strokeWidth: 2),
                      )
                    : const Text('Muat laporan lainnya'),
              ),
            ),
        ],
      ),
    );
  }

  Widget _sosCard(SosRequest request) => Padding(
    padding: const EdgeInsets.only(bottom: 12),
    child: SigapCivicCard(
      onTap: () => Navigator.of(context).push<void>(
        MaterialPageRoute<void>(
          builder: (_) =>
              SosStatusPage(sosRequestId: request.id, initialRequest: request),
        ),
      ),
      borderRadius: 12,
      borderColor: SigapColors.sigap,
      borderWidth: 1.2,
      padding: const EdgeInsets.all(14),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                  color: SigapColors.sigap,
                  borderRadius: BorderRadius.circular(5),
                ),
                child: const Text(
                  'SOS',
                  style: TextStyle(
                    color: Colors.white,
                    fontSize: 10,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
              const SizedBox(width: 8),
              Text(
                request.reference,
                style: const TextStyle(
                  color: red,
                  fontWeight: FontWeight.w700,
                  fontSize: 12,
                ),
              ),
              const Spacer(),
              const Icon(Icons.chevron_right, color: SigapColors.muted),
            ],
          ),
          const SizedBox(height: 8),
          Text(
            sosDisasterTypeLabel(request.disasterType),
            style: const TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.w700,
              color: SigapColors.ink,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            request.statusLabel,
            style: const TextStyle(color: SigapColors.slate, fontSize: 12),
          ),
          if (request.address?.isNotEmpty == true) ...[
            const SizedBox(height: 5),
            Text(
              request.address!,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(fontSize: 12, color: SigapColors.muted),
            ),
          ],
        ],
      ),
    ),
  );

  Widget _pendingSosCard(Map<String, dynamic> request) {
    final disasterType = request['disaster_type']?.toString() ?? '';
    final clientRequestId = request['client_request_id']?.toString() ?? '';
    final latitude = (request['latitude'] as num?)?.toDouble();
    final longitude = (request['longitude'] as num?)?.toDouble();

    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: SigapCivicCard(
        backgroundColor: SigapColors.amberSoft,
        borderColor: const Color(0xFFFDE68A),
        padding: EdgeInsets.zero,
        child: ListTile(
          leading: const Icon(Icons.cloud_off_outlined, color: red),
          title: Text(
            sosDisasterTypeLabel(disasterType),
            style: const TextStyle(fontWeight: FontWeight.w600),
          ),
          subtitle: const Text(
            'Tersimpan di perangkat. Belum terkirim ke server atau diterima petugas.',
            style: TextStyle(fontSize: 11.5),
          ),
          trailing: const Icon(Icons.chevron_right),
          onTap:
              clientRequestId.isEmpty || latitude == null || longitude == null
              ? null
              : () => Navigator.of(context).push<void>(
                  MaterialPageRoute<void>(
                    builder: (_) => SosSendingPage(
                      disasterType: disasterType,
                      latitude: latitude,
                      longitude: longitude,
                      address: request['address']?.toString() ?? '',
                      clientRequestId: clientRequestId,
                    ),
                  ),
                ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: blush,
      appBar: AppBar(
        backgroundColor: SigapColors.paper,
        title: const Text('Riwayat Laporan Saya'),
        bottom: const PreferredSize(
          preferredSize: Size.fromHeight(2),
          child: ColoredBox(
            color: SigapColors.sigap,
            child: SizedBox(height: 2, width: double.infinity),
          ),
        ),
      ),
      body: SigapCivicBackdrop(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Container(
              width: double.infinity,
              padding: const EdgeInsets.fromLTRB(16, 10, 16, 10),
              color: const Color(0xB8FFFFFF),
              child: const Text(
                'Pantau status verifikasi dan penanganan laporan kejadian serta permintaan SOS Anda.',
                style: TextStyle(fontSize: 12, color: SigapColors.slate),
              ),
            ),
            Expanded(child: _body()),
          ],
        ),
      ),
      bottomNavigationBar: SafeArea(
        minimum: const EdgeInsets.fromLTRB(16, 8, 16, 12),
        child: FilledButton.icon(
          onPressed: _openCreateForm,
          icon: const Icon(Icons.add),
          label: const Text('Lapor Kejadian'),
          style: FilledButton.styleFrom(
            backgroundColor: red,
            minimumSize: const Size.fromHeight(50),
          ),
        ),
      ),
    );
  }
}
