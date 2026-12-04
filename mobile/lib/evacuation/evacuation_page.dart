import 'dart:convert';
import 'dart:async';
import 'dart:io';

import 'package:material_ui/material_ui.dart';
import 'package:flutter/services.dart';

import '../profile/location_service.dart';
import '../risk_map/location_analysis_service.dart';
import 'evacuation_post.dart';
import 'evacuation_service.dart';

class EvacuationPage extends StatefulWidget {
  const EvacuationPage({super.key});

  @override
  State<EvacuationPage> createState() => _EvacuationPageState();
}

class _EvacuationPageState extends State<EvacuationPage> {
  static const Color _pink = Color(0xFFFFEEF1);
  static const Color _red = Color(0xFFD50032);

  final EvacuationService _service = EvacuationService();
  final LocationService _locationService = LocationService();
  final LocationAnalysisService _locationAnalysisService =
      LocationAnalysisService();
  final TextEditingController _searchController = TextEditingController();

  List<EvacuationPost> _posts = const [];
  List<EvacuationPost> _mapPosts = const [];
  List<EvacuationPost> _nearbyPosts = const [];
  Map<String, String> _thumbnailDataByPath = const {};
  Timer? _searchDebounce;
  CurrentLocation? _currentLocation;
  LocationAnalysisResult? _locationAnalysis;
  String? _locationAnalysisError;
  String? _error;
  String _search = '';
  String? _areaFilter;
  String? _statusFilter;
  bool _isLoading = true;
  bool _isOffline = false;
  bool _isDetectingLocation = false;
  bool _nearbyMode = false;
  double? _nearbyRadiusKm;
  double _radiusKm = 25;
  _RouteSummary? _activeRoute;
  int _routeRevision = 0;
  late final ValueNotifier<_EvacuationSheetView?> _sheetState;
  final DraggableScrollableController _sheetController =
      DraggableScrollableController();

  @override
  void initState() {
    super.initState();
    _sheetState = ValueNotifier<_EvacuationSheetView?>(null);
    _loadPlaces();
  }

  @override
  void dispose() {
    _sheetState.dispose();
    _sheetController.dispose();
    _searchDebounce?.cancel();
    _searchController.dispose();
    _service.close();
    super.dispose();
  }

  Future<void> _loadPlaces() async {
    setState(() {
      _isLoading = true;
      _error = null;
    });

    try {
      final result = await _service.fetchPlaces();
      final thumbnailDataByPath = await _loadThumbnailData(result.posts);
      if (!mounted) return;
      setState(() {
        _posts = result.posts;
        _mapPosts = result.posts;
        _nearbyMode = false;
        _nearbyPosts = const [];
        _nearbyRadiusKm = null;
        _thumbnailDataByPath = thumbnailDataByPath;
        _isOffline = result.isOffline;
        _isLoading = false;
      });
    } on EvacuationServiceException catch (error) {
      if (!mounted) return;
      setState(() {
        _error = error.message;
        _isLoading = false;
      });
    }
  }

  Future<Map<String, String>> _loadThumbnailData(
    List<EvacuationPost> posts,
  ) async {
    final thumbnails = <String, String>{};
    for (final post in posts) {
      final imagePath = post.imagePath;
      final assetPath = _evacuationThumbnailAsset(imagePath);
      if (imagePath == null ||
          assetPath == null ||
          thumbnails.containsKey(imagePath)) {
        continue;
      }

      try {
        final imageData = await rootBundle.load(assetPath);
        final bytes = imageData.buffer.asUint8List(
          imageData.offsetInBytes,
          imageData.lengthInBytes,
        );
        thumbnails[imagePath] = base64Encode(bytes);
      } on Exception {
        // A missing optional thumbnail should not prevent the map from loading.
      }
    }

    return thumbnails;
  }

  Future<void> _detectLocation() async {
    if (_isDetectingLocation) return;
    setState(() {
      _isDetectingLocation = true;
      _error = null;
    });
    try {
      final location = await _locationService.getCurrentLocation();
      LocationAnalysisResult? locationAnalysis;
      String? locationAnalysisError;
      try {
        locationAnalysis = await _locationAnalysisService.analyze(location);
      } on LocationAnalysisException catch (error) {
        locationAnalysisError = error.message;
      }
      if (!mounted) return;
      setState(() {
        _currentLocation = location;
        _locationAnalysis = locationAnalysis;
        _locationAnalysisError = locationAnalysisError;
      });
      await _loadNearby(location);
      try {
        await _locationService.saveLastDetectedLocation(location);
      } on Exception {
        // Saving is a convenience for the home page; detection still succeeded.
      }
    } on LocationServiceException catch (error) {
      if (!mounted) return;
      setState(() => _isDetectingLocation = false);
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(error.message)));
    } catch (_) {
      if (!mounted) return;
      setState(() => _isDetectingLocation = false);
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Lokasi belum dapat dianalisis. Coba lagi.'),
        ),
      );
    }
  }

  Future<void> _loadNearby(CurrentLocation location, {double? radiusKm}) async {
    final effectiveRadius = radiusKm ?? _radiusKm;
    setState(() {
      _isDetectingLocation = true;
      _error = null;
    });
    try {
      final nearby = await _service.fetchNearby(
        latitude: location.latitude,
        longitude: location.longitude,
        radiusKm: effectiveRadius,
      );
      final thumbnailDataByPath = await _loadThumbnailData(nearby.posts);
      if (!mounted) return;
      setState(() {
        _radiusKm = nearby.radiusKm;
        _nearbyPosts = nearby.posts;
        _nearbyRadiusKm = nearby.radiusKm;
        _nearbyMode = true;
        _mapPosts = nearby.posts;
        _thumbnailDataByPath = {
          ..._thumbnailDataByPath,
          ...thumbnailDataByPath,
        };
        _isDetectingLocation = false;
      });
      if (nearby.posts.isEmpty) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              'Tidak ada titik evakuasi dalam radius ${nearby.radiusKm.toStringAsFixed(0)} km.',
            ),
          ),
        );
      }
    } on EvacuationServiceException catch (error) {
      if (!mounted) return;
      setState(() => _isDetectingLocation = false);
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(error.message)));
    }
  }

  Future<void> _changeRadius(double radiusKm) async {
    if (_radiusKm == radiusKm && _nearbyMode) return;
    setState(() => _radiusKm = radiusKm);
    final location = _currentLocation;
    if (location == null) return;
    await _loadNearby(location, radiusKm: radiusKm);
  }

  List<EvacuationPost> get _visiblePosts {
    return (_nearbyMode ? _nearbyPosts : _posts)
        .where((post) {
          final query = _search.trim().toLowerCase();
          final matchesQuery =
              query.isEmpty ||
              post.name.toLowerCase().contains(query) ||
              post.address.toLowerCase().contains(query) ||
              (post.districtName?.toLowerCase().contains(query) ?? false) ||
              (post.provinceName?.toLowerCase().contains(query) ?? false);
          final matchesArea =
              _areaFilter == null || post.address == _areaFilter;
          final matchesStatus =
              _statusFilter == null ||
              post.status.toLowerCase() == _statusFilter;
          return matchesQuery && matchesArea && matchesStatus;
        })
        .toList(growable: false);
  }

  List<String> get _areas =>
      _posts
          .map((post) => post.address.trim())
          .where((address) => address.isNotEmpty)
          .toSet()
          .toList()
        ..sort();

  List<String> get _statuses =>
      _posts
          .map((post) => post.status.toLowerCase())
          .where((status) => status.isNotEmpty)
          .toSet()
          .toList()
        ..sort();

  double? _distanceFromCurrentLocation(EvacuationPost post) {
    return post.distanceKm;
  }

  void _applyMapFilters() {
    setState(() => _mapPosts = _visiblePosts);
  }

  void _showFilters() {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      builder: (sheetContext) => StatefulBuilder(
        builder: (context, setSheetState) => SafeArea(
          child: Padding(
            padding: const EdgeInsets.fromLTRB(20, 12, 20, 22),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Center(
                  child: Container(
                    width: 40,
                    height: 4,
                    decoration: BoxDecoration(
                      color: Colors.black26,
                      borderRadius: BorderRadius.circular(8),
                    ),
                  ),
                ),
                const SizedBox(height: 18),
                const Text(
                  'Filter tempat evakuasi',
                  style: TextStyle(fontSize: 18, fontWeight: FontWeight.w600),
                ),
                const SizedBox(height: 14),
                const Text('Wilayah'),
                const SizedBox(height: 8),
                DropdownButtonFormField<String?>(
                  initialValue: _areaFilter,
                  decoration: const InputDecoration(
                    border: OutlineInputBorder(),
                    isDense: true,
                  ),
                  items: [
                    const DropdownMenuItem<String?>(
                      value: null,
                      child: Text('Semua wilayah'),
                    ),
                    ..._areas.map(
                      (area) => DropdownMenuItem<String?>(
                        value: area,
                        child: Text(
                          area,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                    ),
                  ],
                  onChanged: (value) {
                    setSheetState(() => _areaFilter = value);
                    setState(() {});
                    _applyMapFilters();
                  },
                ),
                if (_statuses.isNotEmpty) ...[
                  const SizedBox(height: 16),
                  const Text('Status'),
                  Wrap(
                    spacing: 8,
                    children: [
                      for (final status in _statuses)
                        FilterChip(
                          label: Text(_statusLabel(status)),
                          selected: _statusFilter == status,
                          onSelected: (selected) {
                            setSheetState(
                              () => _statusFilter = selected ? status : null,
                            );
                            setState(() {});
                            _applyMapFilters();
                          },
                        ),
                    ],
                  ),
                ],
                const SizedBox(height: 10),
                SizedBox(
                  width: double.infinity,
                  child: TextButton(
                    onPressed: () {
                      setState(() {
                        _areaFilter = null;
                        _statusFilter = null;
                        _mapPosts = _visiblePosts;
                      });
                      Navigator.of(sheetContext).pop();
                    },
                    child: const Text('Hapus filter'),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  String _statusLabel(String status) {
    switch (status.replaceAll(' ', '_')) {
      case 'available':
        return 'Tersedia';
      case 'almost_full':
        return 'Hampir penuh';
      case 'full':
        return 'Penuh';
      case 'inactive':
        return 'Tidak aktif';
      case 'active':
        return 'Aktif';
      default:
        return status;
    }
  }

  void _showDetails(EvacuationPost post) {
    _sheetState.value = _EvacuationSheetView(post: post, view: 1);
  }

  Future<void> _openDirections(EvacuationPost post) async {
    final location = _currentLocation;
    if (!post.hasValidCoordinates ||
        post.isPlanningCandidate ||
        post.recordId == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text(
            'Lokasi perencanaan belum diverifikasi dan tidak dapat digunakan sebagai tujuan evakuasi.',
          ),
        ),
      );
      return;
    }
    if (location == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text(
            'Aktifkan lokasi saya terlebih dahulu untuk menghitung rute.',
          ),
        ),
      );
      return;
    }

    _RouteSummary? summary;
    String? failureMessage;
    try {
      final result = await _service.fetchDirections(
        post.recordId!,
        latitude: location.latitude,
        longitude: location.longitude,
      );
      if (result['status'] == 'available') {
        final geometry = _parseRouteGeometry(result['geometry']);
        if (geometry.length > 1) {
          summary = _RouteSummary(
            post: post,
            distanceKm: _routeNumber(result['distance_km']) ?? 0,
            durationMinutes: (result['duration_minutes'] as num?)?.toInt() ?? 0,
            provider: result['provider']?.toString() ?? 'Penyedia rute',
            geometry: geometry,
          );
        } else {
          failureMessage = 'Geometri rute belum tersedia dari penyedia rute.';
        }
      } else {
        failureMessage =
            result['message']?.toString() ?? 'Rute jalan belum dapat dimuat.';
      }
    } on EvacuationServiceException catch (error) {
      failureMessage = error.message;
    }

    if (summary == null) {
      if (mounted && failureMessage != null) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(failureMessage)));
      }
      await _openExternalNavigation(post, location);
      return;
    }

    if (!mounted) return;
    _routeRevision++;
    setState(() => _activeRoute = summary);
    _sheetState.value = _EvacuationSheetView(
      post: post,
      view: 2,
      route: summary,
    );
  }

  void _showRouteSheet(_RouteSummary route) {
    _sheetState.value = _EvacuationSheetView(
      post: route.post,
      view: 2,
      route: route,
    );
  }

  Future<void> _openExternalNavigation(
    EvacuationPost post,
    CurrentLocation location,
  ) async {
    final uri = Uri.https('www.google.com', '/maps/dir/', {
      'api': '1',
      'origin': '${location.latitude},${location.longitude}',
      'destination': '${post.latitude},${post.longitude}',
    });
    try {
      await const MethodChannel('sigap/emergency-contacts')
          .invokeMethod<void>('openWebsite', {'url': uri.toString()});
    } on PlatformException {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Aplikasi navigasi eksternal tidak dapat dibuka.'),
          ),
        );
      }
    }
  }

  Widget _sheetDragHandle(BuildContext context) {
    return GestureDetector(
      behavior: HitTestBehavior.translucent,
      onVerticalDragUpdate: (details) {
        final screenHeight = MediaQuery.sizeOf(context).height;
        if (screenHeight <= 0) return;
        final next = _sheetController.size - details.delta.dy / screenHeight;
        _sheetController.animateTo(
          next.clamp(0.20, 0.92),
          duration: Duration.zero,
          curve: Curves.linear,
        );
      },
      child: Center(
        child: SizedBox(
          width: 40,
          height: 20,
          child: Center(
            child: Container(
              width: 40,
              height: 4,
              decoration: BoxDecoration(
                color: const Color(0xFFBDBDBD),
                borderRadius: BorderRadius.circular(10),
              ),
            ),
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final mapPlaces = _mapPosts
        .where((post) => post.hasValidCoordinates)
        .map(
          (post) => {
            'id': post.locationCode ?? post.recordId?.toString(),
            'name': post.name,
            'latitude': post.latitude,
            'longitude': post.longitude,
            'is_planning_candidate': post.isPlanningCandidate,
            'location_code': post.locationCode,
            'image_data': post.imagePath == null
                ? null
                : _thumbnailDataByPath[post.imagePath],
            'recommended_capacity': post.recommendedCapacity,
            'address': post.address,
            'category': post.category,
            'capacity': post.capacity,
            'facilities': post.facilities,
            'contact_person': post.contactPerson,
            'contact_phone': post.contactPhone,
            'status': post.statusLabel,
            'district_name': post.districtName,
            'province_name': post.provinceName,
            'source_name': post.sourceName,
            'source_url': post.sourceUrl,
            'source_document': post.sourceDocument,
            'source_page': post.sourcePage,
          },
        )
        .toList(growable: false);
    final mapKey = ValueKey<String>(
      '${mapPlaces.map((place) => place['id']).join(',')}'
      '-${_currentLocation?.latitude}-${_currentLocation?.longitude}'
      '-$_radiusKm-${_currentLocation?.accuracyMeters}-$_routeRevision',
    );

    return Scaffold(
      backgroundColor: _pink,
      body: Stack(
        children: [
          Positioned.fill(
            child: Platform.isAndroid
                ? AndroidView(
                    key: mapKey,
                    viewType: 'sigap/evacuation-map',
                    layoutDirection: TextDirection.ltr,
                    creationParams: {
                      'places': mapPlaces,
                      'latitude': _currentLocation?.latitude,
                      'longitude': _currentLocation?.longitude,
                      'radius_km': _currentLocation == null ? null : _radiusKm,
                      'accuracy_m': _currentLocation?.accuracyMeters,
                      'route': _activeRoute?.geometry
                          .map((point) => [point[0], point[1]])
                          .toList(),
                    },
                    creationParamsCodec: const StandardMessageCodec(),
                  )
                : const ColoredBox(
                    color: Color(0xFFE8E7E5),
                    child: Center(
                      child: Text('Peta tempat evakuasi tersedia di Android.'),
                    ),
                  ),
          ),
          SafeArea(
            bottom: false,
            child: Column(
              children: [
                _buildHeader(),
                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 8, 16, 0),
                  child: Row(
                    children: [
                      Expanded(child: _buildSearch()),
                      const SizedBox(width: 10),
                      _roundButton(
                        icon: Icons.tune_rounded,
                        label: 'Filter tempat evakuasi',
                        onPressed: _showFilters,
                      ),
                    ],
                  ),
                ),
                _buildLocationControls(),
                if (_isOffline)
                  Container(
                    margin: const EdgeInsets.fromLTRB(16, 8, 16, 0),
                    padding: const EdgeInsets.symmetric(
                      horizontal: 12,
                      vertical: 7,
                    ),
                    decoration: BoxDecoration(
                      color: Colors.white.withValues(alpha: 0.92),
                      borderRadius: BorderRadius.circular(18),
                    ),
                    child: const Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Icon(Icons.cloud_off, size: 15, color: Colors.black54),
                        SizedBox(width: 6),
                        Text(
                          'Offline · menampilkan data tersimpan',
                          style: TextStyle(fontSize: 11),
                        ),
                      ],
                    ),
                  ),
              ],
            ),
          ),
          Positioned(
            right: 16,
            bottom: MediaQuery.sizeOf(context).height * 0.39 + 18,
            child: _roundButton(
              icon: _isDetectingLocation
                  ? Icons.hourglass_top_rounded
                  : Icons.my_location_rounded,
              label: 'Deteksi lokasi saya',
              onPressed: _isDetectingLocation ? null : _detectLocation,
            ),
          ),
          DraggableScrollableSheet(
            controller: _sheetController,
            initialChildSize: 0.38,
            minChildSize: 0.20,
            maxChildSize: 0.92,
            builder: (context, scrollController) =>
                ValueListenableBuilder<_EvacuationSheetView?>(
                  valueListenable: _sheetState,
                  builder: (context, state, _) {
                    if (state != null &&
                        state.view == 2 &&
                        state.route != null) {
                      final route = state.route!;
                      final location = _currentLocation;
                      return _RouteSheet(
                        route: route,
                        dragHandle: _sheetDragHandle(context),
                        scrollController: scrollController,
                        onOpenNavigation: location == null
                            ? null
                            : () =>
                                  _openExternalNavigation(route.post, location),
                        onBack: () => _sheetState.value = _EvacuationSheetView(
                          post: route.post,
                          view: 1,
                        ),
                        onDismiss: () => _sheetState.value = null,
                        onClear: () {
                          _routeRevision++;
                          setState(() => _activeRoute = null);
                          _sheetState.value = null;
                        },
                      );
                    }
                    if (state != null && state.view == 1) {
                      return _EvacuationDetailsSheet(
                        post: state.post,
                        distanceKm: _distanceFromCurrentLocation(state.post),
                        dragHandle: _sheetDragHandle(context),
                        scrollController: scrollController,
                        onBackToList: () => _sheetState.value = null,
                        onDirections: () => _openDirections(state.post),
                      );
                    }
                    return Container(
                      decoration: const BoxDecoration(
                        color: _pink,
                        borderRadius: BorderRadius.vertical(
                          top: Radius.circular(22),
                        ),
                        boxShadow: [
                          BoxShadow(
                            color: Color(0x26000000),
                            blurRadius: 12,
                            offset: Offset(0, -2),
                          ),
                        ],
                      ),
                      child: Column(
                        children: [
                          _sheetDragHandle(context),
                          Expanded(child: _buildList(scrollController)),
                        ],
                      ),
                    );
                  },
                ),
          ),
        ],
      ),
    );
  }

  Widget _buildLocationAnalysisSummary() {
    final analysis = _locationAnalysis;
    final area = [
      analysis?.district,
      analysis?.province,
    ].whereType<String>().join(', ');
    final irbiText = analysis?.score == null
        ? analysis?.irbiStatus == 'unavailable'
              ? 'Indeks IRBI belum dapat ditampilkan dari data yang tersedia.'
              : 'Data IRBI belum tersedia untuk wilayah ini.'
        : 'IRBI ${analysis!.year ?? ''}: ${analysis.score!.toStringAsFixed(2)}'
              '${analysis.riskClass == null ? '' : ' (${analysis.riskClass})'}';
    final areaNote = analysis?.administrativeStatus == 'not_found'
        ? 'Wilayah tidak ditemukan pada batas yang tersedia; ini bukan pernyataan bahwa lokasi aman.'
        : null;
    final warningText = switch (analysis?.warningStatus) {
      'available' =>
        analysis!.warnings.isEmpty
            ? 'Tidak ada peringatan terstruktur yang cocok.'
            : '${analysis.warnings.length} peringatan cocok dengan wilayah ini.',
      'unavailable' => 'Informasi peringatan belum dapat diperiksa.',
      _ => 'Status peringatan belum tersedia.',
    };

    return Container(
      width: double.infinity,
      margin: const EdgeInsets.fromLTRB(16, 0, 16, 8),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            area.isNotEmpty ? area : 'Wilayah administratif belum ditemukan',
            style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13),
          ),
          if (areaNote != null)
            Text(areaNote, style: const TextStyle(fontSize: 10)),
          if (_currentLocation != null)
            Text(
              'Lokasi ${_currentLocation!.latitude.toStringAsFixed(5)}, '
              '${_currentLocation!.longitude.toStringAsFixed(5)} · akurasi ±'
              '${_currentLocation!.accuracyMeters.toStringAsFixed(0)} m',
              style: const TextStyle(fontSize: 10, color: Colors.black54),
            ),
          const SizedBox(height: 3),
          Text(irbiText, style: const TextStyle(fontSize: 11)),
          if (analysis?.score != null)
            const Text(
              'Indeks tingkat kabupaten/kota; bukan risiko pasti pada titik GPS.',
              style: TextStyle(fontSize: 10, color: Colors.black54),
            ),
          Text(warningText, style: const TextStyle(fontSize: 11)),
          if (_nearbyMode)
            const Text(
              'Diurutkan dari yang terdekat · jarak garis lurus, bukan jarak tempuh.',
              style: TextStyle(fontSize: 10, color: Colors.black54),
            ),
          if (analysis?.warningStatus == 'available')
            for (final warning in analysis!.warnings.take(3))
              Padding(
                padding: const EdgeInsets.only(top: 2),
                child: Text(
                  '• ${warning.title}${warning.source == null ? '' : ' · ${warning.source}'}',
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontSize: 10),
                ),
              ),
          if (_locationAnalysisError != null)
            Text(
              'Analisis lokasi: $_locationAnalysisError',
              style: const TextStyle(fontSize: 10, color: Colors.black54),
            ),
          if (_nearbyMode && _nearbyPosts.isEmpty)
            Text(
              'Tidak ada titik evakuasi dalam radius ${_nearbyRadiusKm?.toStringAsFixed(0) ?? '25'} km.',
              style: const TextStyle(fontSize: 11, color: Colors.black54),
            ),
        ],
      ),
    );
  }

  Widget _buildHeader() {
    return Container(
      height: 48,
      padding: const EdgeInsets.symmetric(horizontal: 12),
      child: Row(
        children: [
          IconButton(
            onPressed: () => Navigator.of(context).maybePop(),
            tooltip: 'Kembali',
            icon: const Icon(Icons.arrow_back),
          ),
          const Expanded(
            child: Text(
              'Tempat Evakuasi',
              style: TextStyle(fontSize: 18, fontWeight: FontWeight.w500),
            ),
          ),
          if (_isLoading)
            const SizedBox(
              width: 17,
              height: 17,
              child: CircularProgressIndicator(strokeWidth: 2, color: _red),
            ),
        ],
      ),
    );
  }

  Widget _buildLocationControls() {
    final location = _currentLocation;
    return SizedBox(
      height: 46,
      child: SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 0),
        child: Row(
          children: [
            Material(
              color: _red,
              borderRadius: BorderRadius.circular(20),
              child: InkWell(
                borderRadius: BorderRadius.circular(20),
                onTap: _isDetectingLocation ? null : _detectLocation,
                child: Padding(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 12,
                    vertical: 7,
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      if (_isDetectingLocation)
                        const SizedBox(
                          width: 13,
                          height: 13,
                          child: CircularProgressIndicator(
                            strokeWidth: 2,
                            color: Colors.white,
                          ),
                        )
                      else
                        const Icon(
                          Icons.my_location_rounded,
                          size: 15,
                          color: Colors.white,
                        ),
                      const SizedBox(width: 6),
                      Text(
                        _isDetectingLocation
                            ? 'Mencari lokasi…'
                            : location == null
                            ? 'Gunakan lokasi saya'
                            : 'Perbarui lokasi saya',
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 12,
                          fontWeight: FontWeight.w500,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
            if (_activeRoute != null) ...[
              const SizedBox(width: 8),
              ActionChip(
                avatar: const Icon(
                  Icons.route_rounded,
                  size: 14,
                  color: Color(0xFFD50032),
                ),
                label: const Text('Rute aktif', style: TextStyle(fontSize: 11)),
                visualDensity: VisualDensity.compact,
                backgroundColor: Colors.white.withValues(alpha: 0.95),
                side: const BorderSide(color: Color(0xFFD50032)),
                onPressed: () => _showRouteSheet(_activeRoute!),
              ),
            ],
            if (location != null) ...[
              const SizedBox(width: 8),
              for (final radius in const [5, 10, 25, 50])
                Padding(
                  padding: const EdgeInsets.only(right: 6),
                  child: ChoiceChip(
                    label: Text('$radius km'),
                    selected: _radiusKm.round() == radius,
                    showCheckmark: false,
                    visualDensity: VisualDensity.compact,
                    labelStyle: TextStyle(
                      fontSize: 11,
                      color: _radiusKm.round() == radius
                          ? _red
                          : Colors.black87,
                      fontWeight: _radiusKm.round() == radius
                          ? FontWeight.w600
                          : FontWeight.normal,
                    ),
                    selectedColor: Colors.white,
                    backgroundColor: Colors.white.withValues(alpha: 0.9),
                    side: BorderSide(
                      color: _radiusKm.round() == radius
                          ? _red
                          : Colors.transparent,
                    ),
                    onSelected: _isDetectingLocation
                        ? null
                        : (_) => _changeRadius(radius.toDouble()),
                  ),
                ),
            ],
          ],
        ),
      ),
    );
  }

  Widget _buildSearch() {
    return Container(
      height: 48,
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        boxShadow: const [
          BoxShadow(
            color: Color(0x18000000),
            blurRadius: 7,
            offset: Offset(0, 2),
          ),
        ],
      ),
      child: TextField(
        controller: _searchController,
        onChanged: (value) {
          setState(() => _search = value);
          _searchDebounce?.cancel();
          _searchDebounce = Timer(const Duration(milliseconds: 350), () {
            if (mounted) _applyMapFilters();
          });
        },
        decoration: InputDecoration(
          hintText: 'Cari tempat evakuasi...',
          prefixIcon: const Icon(Icons.search_rounded),
          suffixIcon: _search.isEmpty
              ? null
              : IconButton(
                  onPressed: () {
                    _searchController.clear();
                    setState(() {
                      _search = '';
                      _mapPosts = _visiblePosts;
                    });
                  },
                  icon: const Icon(Icons.close),
                ),
          border: InputBorder.none,
          contentPadding: const EdgeInsets.symmetric(vertical: 12),
        ),
      ),
    );
  }

  Widget _roundButton({
    required IconData icon,
    required String label,
    required VoidCallback? onPressed,
  }) {
    return Material(
      color: Colors.white,
      shape: const CircleBorder(),
      elevation: 3,
      child: SizedBox(
        width: 48,
        height: 48,
        child: IconButton(
          onPressed: onPressed,
          tooltip: label,
          icon: Icon(icon, color: _red, size: 22),
        ),
      ),
    );
  }

  List<Widget> _buildListHeader() {
    return [
      Padding(
        padding: const EdgeInsets.fromLTRB(18, 2, 18, 6),
        child: Row(
          children: [
            const Expanded(
              child: Text(
                'Tempat Evakuasi',
                style: TextStyle(fontSize: 17, fontWeight: FontWeight.w600),
              ),
            ),
            if (!_isLoading && _error == null)
              Flexible(
                child: Text(
                  _nearbyMode
                      ? '${_visiblePosts.length} lokasi · radius ${_nearbyRadiusKm?.toStringAsFixed(0) ?? '25'} km'
                      : '${_visiblePosts.length} lokasi',
                  overflow: TextOverflow.ellipsis,
                  textAlign: TextAlign.right,
                  style: const TextStyle(fontSize: 12, color: Colors.black54),
                ),
              ),
            IconButton(
              onPressed: _loadPlaces,
              tooltip: 'Muat ulang',
              visualDensity: VisualDensity.compact,
              icon: const Icon(Icons.refresh_rounded),
            ),
          ],
        ),
      ),
      if (_posts.any((post) => post.isPlanningCandidate))
        const Padding(
          padding: EdgeInsets.fromLTRB(18, 0, 18, 7),
          child: Row(
            children: [
              Icon(Icons.info_outline, size: 14, color: Color(0xFF9B6200)),
              SizedBox(width: 5),
              Expanded(
                child: Text(
                  'Pin merah: data server · pin kuning: kandidat TEA dengan koordinat dan operasional belum diverifikasi.',
                  style: TextStyle(fontSize: 10, color: Color(0xFF745100)),
                ),
              ),
            ],
          ),
        ),
      if (_currentLocation != null) _buildLocationAnalysisSummary(),
    ];
  }

  Widget _buildList(ScrollController scrollController) {
    if (_isLoading && _posts.isEmpty) {
      return ListView(
        controller: scrollController,
        children: [
          ..._buildListHeader(),
          const Center(child: CircularProgressIndicator(color: _red)),
        ],
      );
    }
    if (_error != null && _posts.isEmpty) {
      return ListView(
        controller: scrollController,
        children: [
          ..._buildListHeader(),
          const SizedBox(height: 34),
          const Icon(Icons.cloud_off_outlined, size: 42, color: Colors.black38),
          const SizedBox(height: 12),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 24),
            child: Text(_error!, textAlign: TextAlign.center),
          ),
          TextButton.icon(
            onPressed: _loadPlaces,
            icon: const Icon(Icons.refresh),
            label: const Text('Coba lagi'),
          ),
        ],
      );
    }
    if (_posts.isEmpty) {
      return ListView(
        controller: scrollController,
        children: [
          ..._buildListHeader(),
          const SizedBox(height: 32),
          const Icon(
            Icons.location_off_outlined,
            size: 42,
            color: Colors.black38,
          ),
          SizedBox(height: 10),
          Text(
            'Belum ada tempat evakuasi yang tersedia.',
            textAlign: TextAlign.center,
          ),
          SizedBox(height: 5),
          Padding(
            padding: EdgeInsets.symmetric(horizontal: 25),
            child: Text(
              'Lokasi akan muncul setelah data tempat evakuasi tersedia di server.',
              textAlign: TextAlign.center,
              style: TextStyle(fontSize: 12, color: Colors.black54),
            ),
          ),
        ],
      );
    }
    final visiblePosts = _visiblePosts;
    if (visiblePosts.isEmpty) {
      final canExpandRadius = _nearbyMode && _radiusKm < 50;
      return ListView(
        controller: scrollController,
        children: [
          ..._buildListHeader(),
          const SizedBox(height: 28),
          const Icon(Icons.search_off_rounded, size: 38, color: Colors.black38),
          const SizedBox(height: 8),
          Text(
            _nearbyMode
                ? 'Tidak ada titik evakuasi dalam radius ${_nearbyRadiusKm?.toStringAsFixed(0) ?? '25'} km.'
                : 'Tidak ada lokasi yang cocok dengan pencarian.',
            textAlign: TextAlign.center,
          ),
          if (canExpandRadius)
            Center(
              child: TextButton.icon(
                onPressed: _isDetectingLocation
                    ? null
                    : () => _changeRadius(50),
                icon: const Icon(Icons.zoom_out_map_rounded),
                label: const Text('Perluas radius ke 50 km'),
              ),
            ),
        ],
      );
    }

    final header = _buildListHeader();
    return ListView.builder(
      key: const PageStorageKey('evacuation-list-scroll'),
      controller: scrollController,
      padding: const EdgeInsets.fromLTRB(14, 4, 14, 22),
      itemCount: header.length + visiblePosts.length,
      itemBuilder: (context, index) {
        if (index < header.length) return header[index];
        final postIndex = index - header.length;
        final post = visiblePosts[postIndex];
        return Column(
          children: [
            _EvacuationPostCard(
              post: post,
              distanceKm: _distanceFromCurrentLocation(post),
              onTap: () => _showDetails(post),
            ),
            if (postIndex < visiblePosts.length - 1) const SizedBox(height: 9),
          ],
        );
      },
    );
  }
}

String? _evacuationThumbnailAsset(String? imagePath) {
  if (imagePath == null) return null;
  final filename = imagePath.split('/').last;
  if (!RegExp(r'^tea-[a-i][12]\.jpg$').hasMatch(filename)) return null;

  return 'assets/images/evacuation/$filename';
}

class _EvacuationPostCard extends StatelessWidget {
  const _EvacuationPostCard({
    required this.post,
    required this.distanceKm,
    required this.onTap,
  });

  final EvacuationPost post;
  final double? distanceKm;
  final VoidCallback onTap;

  String _formatCapacity(int value) {
    return value.toString().replaceAllMapped(
      RegExp(r'\B(?=(\d{3})+(?!\d))'),
      (_) => '.',
    );
  }

  @override
  Widget build(BuildContext context) {
    return Material(
      color: Colors.white,
      borderRadius: BorderRadius.circular(14),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(14),
        child: Padding(
          padding: const EdgeInsets.all(11),
          child: Row(
            children: [
              Container(
                width: 68,
                height: 68,
                decoration: BoxDecoration(
                  color: const Color(0xFFF0E7E7),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: _evacuationThumbnailAsset(post.imagePath) == null
                    ? const Icon(
                        Icons.location_city_rounded,
                        color: Color(0xFF9B8588),
                        size: 30,
                      )
                    : ClipRRect(
                        borderRadius: BorderRadius.circular(10),
                        child: Image.asset(
                          _evacuationThumbnailAsset(post.imagePath)!,
                          fit: BoxFit.cover,
                          errorBuilder: (context, error, stackTrace) =>
                              const Icon(
                                Icons.location_city_rounded,
                                color: Color(0xFF9B8588),
                                size: 30,
                              ),
                        ),
                      ),
              ),
              const SizedBox(width: 11),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Expanded(
                          child: Text(
                            post.isPlanningCandidate
                                ? 'Kandidat TEA'
                                : 'Tempat Evakuasi',
                            style: TextStyle(
                              color: post.isPlanningCandidate
                                  ? Color(0xFF9B6200)
                                  : Color(0xFFD50032),
                              fontSize: 11,
                            ),
                          ),
                        ),
                        if (distanceKm != null)
                          Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 7,
                              vertical: 2,
                            ),
                            decoration: BoxDecoration(
                              color: const Color(0xFFFFEEF1),
                              borderRadius: BorderRadius.circular(20),
                            ),
                            child: Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                const Icon(
                                  Icons.near_me_rounded,
                                  size: 10,
                                  color: Color(0xFFD50032),
                                ),
                                const SizedBox(width: 3),
                                Text(
                                  '${distanceKm!.toStringAsFixed(1)} km',
                                  style: const TextStyle(
                                    color: Color(0xFFD50032),
                                    fontSize: 10,
                                    fontWeight: FontWeight.w600,
                                  ),
                                ),
                              ],
                            ),
                          ),
                      ],
                    ),
                    const SizedBox(height: 3),
                    Text(
                      post.name,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontWeight: FontWeight.w600,
                        fontSize: 13,
                      ),
                    ),
                    if (post.category != null) ...[
                      const SizedBox(height: 2),
                      Text(
                        post.category!,
                        style: const TextStyle(
                          fontSize: 11,
                          color: Colors.black54,
                        ),
                      ),
                    ],
                    if (post.address.isNotEmpty) ...[
                      const SizedBox(height: 2),
                      Text(
                        post.address,
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          fontSize: 11,
                          color: Colors.black54,
                        ),
                      ),
                    ],
                    if (post.districtName != null ||
                        post.provinceName != null) ...[
                      const SizedBox(height: 2),
                      Text(
                        [
                          post.districtName,
                          post.provinceName,
                        ].whereType<String>().join(', '),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          fontSize: 10,
                          color: Colors.black54,
                        ),
                      ),
                    ],
                    if (post.recommendedCapacity != null) ...[
                      const SizedBox(height: 3),
                      Text(
                        'Daya tampung rencana: ${_formatCapacity(post.recommendedCapacity!)} jiwa',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          fontSize: 10,
                          color: Color(0xFF745100),
                        ),
                      ),
                    ],
                    const SizedBox(height: 5),
                    _StatusBadge(status: post.statusLabel),
                    if (post.sourceName != null) ...[
                      const SizedBox(height: 3),
                      Text(
                        'Sumber: ${post.sourceName}',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          fontSize: 10,
                          color: Colors.black54,
                        ),
                      ),
                    ],
                  ],
                ),
              ),
              const Icon(Icons.chevron_right_rounded, color: Colors.black87),
            ],
          ),
        ),
      ),
    );
  }
}

class _StatusBadge extends StatelessWidget {
  const _StatusBadge({required this.status});

  final String status;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: const Color(0xFFF2F2F2),
        borderRadius: BorderRadius.circular(20),
      ),
      child: Text(
        status,
        maxLines: 1,
        overflow: TextOverflow.ellipsis,
        style: const TextStyle(fontSize: 9, color: Colors.black87),
      ),
    );
  }
}

class _EvacuationDetailsSheet extends StatelessWidget {
  const _EvacuationDetailsSheet({
    required this.post,
    required this.distanceKm,
    required this.dragHandle,
    required this.scrollController,
    required this.onBackToList,
    required this.onDirections,
  });

  final EvacuationPost post;
  final double? distanceKm;
  final Widget dragHandle;
  final ScrollController scrollController;
  final VoidCallback onBackToList;
  final VoidCallback onDirections;

  String _formatCapacity(int value) {
    return value.toString().replaceAllMapped(
      RegExp(r'\B(?=(\d{3})+(?!\d))'),
      (_) => '.',
    );
  }

  @override
  Widget build(BuildContext context) {
    final capacity = post.capacity;
    final occupancy = post.currentOccupancy;
    return Container(
      decoration: const BoxDecoration(
        color: Color(0xFFFFEEF1),
        borderRadius: BorderRadius.vertical(top: Radius.circular(22)),
      ),
      child: SafeArea(
        child: ListView(
          controller: scrollController,
          padding: const EdgeInsets.fromLTRB(20, 18, 20, 24),
          children: [
            dragHandle,
            const SizedBox(height: 4),
            Align(
              alignment: Alignment.centerLeft,
              child: TextButton.icon(
                onPressed: onBackToList,
                icon: const Icon(Icons.arrow_back_rounded, size: 15),
                label: const Text('Kembali ke daftar'),
              ),
            ),
            Text(
              post.name,
              style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w600),
            ),
            if (post.isPlanningCandidate) ...[
              const SizedBox(height: 10),
              Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: const Color(0xFFFFF1CF),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: const Text(
                  'Kandidat TEA dari dokumen perencanaan. Status operasional dan titik koordinat belum diverifikasi. Jangan gunakan marker ini sebagai panduan evakuasi.',
                  style: TextStyle(fontSize: 12, color: Color(0xFF694800)),
                ),
              ),
            ],
            const SizedBox(height: 6),
            if (post.address.isNotEmpty)
              Text(post.address, style: const TextStyle(color: Colors.black54)),
            if (post.districtName != null || post.provinceName != null) ...[
              const SizedBox(height: 4),
              Text(
                [
                  post.districtName,
                  post.provinceName,
                ].whereType<String>().join(', '),
                style: const TextStyle(color: Colors.black54),
              ),
            ],
            if (distanceKm != null) ...[
              const SizedBox(height: 5),
              Text(
                post.isPlanningCandidate
                    ? 'Perkiraan jarak dari koordinat awal: ~${distanceKm!.toStringAsFixed(1)} km; lokasi belum diverifikasi'
                    : 'Jarak garis lurus sekitar ${distanceKm!.toStringAsFixed(1)} km; bukan jarak perjalanan',
                style: const TextStyle(color: Colors.black54),
              ),
            ],
            const SizedBox(height: 12),
            _StatusBadge(status: post.statusLabel),
            if (post.description != null) ...[
              const SizedBox(height: 17),
              const Text(
                'Keterangan',
                style: TextStyle(fontWeight: FontWeight.w600),
              ),
              const SizedBox(height: 4),
              Text(post.description!),
            ],
            if (post.isPlanningCandidate &&
                post.recommendedCapacity != null) ...[
              const SizedBox(height: 15),
              const Text(
                'Daya tampung rekomendasi dokumen',
                style: TextStyle(fontWeight: FontWeight.w600),
              ),
              const SizedBox(height: 4),
              Text(
                '${_formatCapacity(post.recommendedCapacity!)} jiwa · angka rencana, bukan kapasitas aktif terverifikasi',
              ),
            ] else if (capacity != null) ...[
              const SizedBox(height: 15),
              const Text(
                'Kapasitas',
                style: TextStyle(fontWeight: FontWeight.w600),
              ),
              const SizedBox(height: 4),
              Text(
                occupancy == null
                    ? 'Kapasitas tercatat: ${_formatCapacity(capacity)} orang'
                    : '${_formatCapacity(occupancy)} dari ${_formatCapacity(capacity)} orang tercatat',
              ),
            ],
            if (post.facilities != null) ...[
              const SizedBox(height: 15),
              const Text(
                'Fasilitas',
                style: TextStyle(fontWeight: FontWeight.w600),
              ),
              const SizedBox(height: 4),
              Text(post.facilities!),
            ],
            if (post.sourceName != null || post.sourceDocument != null) ...[
              const SizedBox(height: 15),
              const Text(
                'Sumber',
                style: TextStyle(fontWeight: FontWeight.w600),
              ),
              const SizedBox(height: 4),
              if (post.sourceName != null) Text(post.sourceName!),
              if (post.sourceDocument != null) Text(post.sourceDocument!),
              if (post.sourcePage != null) Text('Halaman ${post.sourcePage}'),
              if (post.sourceUrl != null)
                SelectableText(
                  post.sourceUrl!,
                  style: const TextStyle(fontSize: 11, color: Colors.black54),
                ),
            ],
            if (post.manualReviewNote != null) ...[
              const SizedBox(height: 12),
              Text(
                post.manualReviewNote!,
                style: const TextStyle(fontSize: 11, color: Colors.black54),
              ),
            ],
            if (post.contactPerson != null || post.contactPhone != null) ...[
              const SizedBox(height: 15),
              const Text(
                'Kontak pengelola',
                style: TextStyle(fontWeight: FontWeight.w600),
              ),
              const SizedBox(height: 4),
              Text(
                [
                  post.contactPerson,
                  post.contactPhone,
                ].whereType<String>().join(' · '),
              ),
            ],
            if (!post.isPlanningCandidate && post.hasValidCoordinates) ...[
              const SizedBox(height: 18),
              FilledButton.icon(
                onPressed: onDirections,
                icon: const Icon(Icons.directions_rounded),
                label: const Text('Lihat rute / navigasi'),
                style: FilledButton.styleFrom(
                  backgroundColor: const Color(0xFFD50032),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

class _EvacuationSheetView {
  const _EvacuationSheetView({
    required this.post,
    required this.view,
    this.route,
  });

  final EvacuationPost post;
  final int view;
  final _RouteSummary? route;
}

class _RouteSummary {
  const _RouteSummary({
    required this.post,
    required this.distanceKm,
    required this.durationMinutes,
    required this.provider,
    required this.geometry,
  });

  final EvacuationPost post;
  final double distanceKm;
  final int durationMinutes;
  final String provider;
  final List<List<double>> geometry;
}

double? _routeNumber(Object? value) =>
    value is num ? value.toDouble() : double.tryParse(value?.toString() ?? '');

List<List<double>> _parseRouteGeometry(Object? value) {
  if (value is! List) return const <List<double>>[];

  final points = <List<double>>[];
  for (final item in value) {
    if (item is! List || item.length < 2) continue;
    final latitude = _routeNumber(item[0]);
    final longitude = _routeNumber(item[1]);
    if (latitude == null || longitude == null) continue;
    points.add(<double>[latitude, longitude]);
  }
  return List<List<double>>.unmodifiable(points);
}

String _formatRouteDistance(double kilometers) =>
    kilometers.toStringAsFixed(1).replaceAll('.', ',');

class _RouteSheet extends StatelessWidget {
  const _RouteSheet({
    required this.route,
    required this.dragHandle,
    required this.scrollController,
    required this.onOpenNavigation,
    required this.onBack,
    required this.onDismiss,
    required this.onClear,
  });

  final _RouteSummary route;
  final Widget dragHandle;
  final ScrollController scrollController;
  final VoidCallback? onOpenNavigation;
  final VoidCallback onBack;
  final VoidCallback onDismiss;
  final VoidCallback onClear;

  Widget _figure(String label, String value) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: const Color(0xFFFBF7F7),
          borderRadius: BorderRadius.circular(12),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              label,
              style: const TextStyle(fontSize: 11, color: Color(0xFF6B6565)),
            ),
            const SizedBox(height: 4),
            Text(
              value,
              style: const TextStyle(
                fontSize: 20,
                fontWeight: FontWeight.w500,
                fontFeatures: [FontFeature.tabularFigures()],
              ),
            ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Container(
      decoration: const BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.vertical(top: Radius.circular(16)),
      ),
      child: SafeArea(
        child: SingleChildScrollView(
          controller: scrollController,
          child: Padding(
            padding: const EdgeInsets.fromLTRB(20, 12, 20, 20),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                dragHandle,
                const SizedBox(height: 8),
                Row(
                  children: [
                    const Icon(
                      Icons.route_rounded,
                      size: 18,
                      color: Color(0xFFD50032),
                    ),
                    const SizedBox(width: 8),
                    const Expanded(
                      child: Text(
                        'Rute jalan',
                        style: TextStyle(
                          fontSize: 12,
                          color: Color(0xFF6B6565),
                        ),
                      ),
                    ),
                    IconButton(
                      onPressed: onClear,
                      tooltip: 'Hapus rute dari peta',
                      visualDensity: VisualDensity.compact,
                      icon: const Icon(Icons.close_rounded, size: 18),
                    ),
                  ],
                ),
                const SizedBox(height: 4),
                Text(
                  route.post.name,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    fontSize: 17,
                    fontWeight: FontWeight.w500,
                  ),
                ),
                const SizedBox(height: 20),
                Row(
                  children: [
                    _figure(
                      'Jarak tempuh',
                      '${_formatRouteDistance(route.distanceKm)} km',
                    ),
                    const SizedBox(width: 16),
                    _figure('Estimasi', '${route.durationMinutes} menit'),
                  ],
                ),
                const SizedBox(height: 16),
                Text(
                  'Dihitung oleh ${route.provider}. Garis merah pada peta menunjukkan rute jalan, bukan jarak garis lurus.',
                  style: const TextStyle(
                    fontSize: 11,
                    color: Color(0xFF6B6565),
                    height: 1.4,
                  ),
                ),
                const SizedBox(height: 20),
                if (onOpenNavigation != null)
                  SizedBox(
                    width: double.infinity,
                    child: FilledButton.icon(
                      onPressed: onOpenNavigation,
                      icon: const Icon(Icons.navigation_rounded, size: 18),
                      label: const Text('Buka navigasi'),
                      style: FilledButton.styleFrom(
                        backgroundColor: const Color(0xFFD50032),
                        padding: const EdgeInsets.symmetric(vertical: 12),
                      ),
                    ),
                  ),
                Center(
                  child: TextButton.icon(
                    onPressed: onBack,
                    icon: const Icon(Icons.arrow_back_rounded, size: 14),
                    label: const Text(
                      'Kembali ke detail',
                      style: TextStyle(fontSize: 12),
                    ),
                  ),
                ),
                Center(
                  child: TextButton(
                    onPressed: onDismiss,
                    child: const Text(
                      'Lihat peta',
                      style: TextStyle(fontSize: 12),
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
