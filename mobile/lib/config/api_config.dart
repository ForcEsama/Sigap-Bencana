import 'package:flutter/foundation.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:http/http.dart' as http;

import 'lan_discovery.dart';

class ApiConfig {
  /// Chrome runs on the developer machine. The default points at the Laragon
  /// Apache vhost because it handles concurrent requests; `php artisan serve`
  /// is single threaded, so one slow feed request blocks every other call.
  /// Android uses the LAN IP or a runtime-configured URL (Wi-Fi / ngrok) so
  /// no USB cable or rebuild is required when the network changes.
  static const String chromeDevelopmentBaseUrl =
      'http://sigap-bencana.test/api';
  static const String androidDevelopmentBaseUrl =
      'http://192.168.18.31:8000/api';

  static const String developmentBaseUrl = kIsWeb
      ? chromeDevelopmentBaseUrl
      : androidDevelopmentBaseUrl;

  static const String defaultBaseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: developmentBaseUrl,
  );

  static const String _storageKey = 'sigap_api_base_url';
  static const FlutterSecureStorage _storage = FlutterSecureStorage();

  static String? _overrideBaseUrl;

  static String get baseUrl => _overrideBaseUrl ?? defaultBaseUrl;

  static bool get hasCustomBaseUrl => _overrideBaseUrl != null;

  /// Normalizes user input such as `192.168.1.5:8000` or
  /// `https://abc.ngrok-free.app` into a valid `.../api` URL.
  static String? normalizeBaseUrl(String raw) {
    var trimmed = raw.trim();
    if (trimmed.isEmpty || RegExp(r'\s').hasMatch(trimmed)) {
      return null;
    }

    if (!trimmed.contains('://')) {
      final lower = trimmed.toLowerCase();
      final isPublicHost =
          lower.contains('.ngrok') ||
          lower.contains('.trycloudflare.com') ||
          (!RegExp(r'^\d{1,3}(\.\d{1,3}){3}(:\d+)?(/|$)').hasMatch(lower) &&
              !lower.startsWith('localhost') &&
              !lower.endsWith('.test'));
      trimmed = '${isPublicHost ? 'https' : 'http'}://$trimmed';
    }

    final uri = Uri.tryParse(trimmed);
    if (uri == null ||
        !uri.hasAuthority ||
        uri.host.isEmpty ||
        uri.userInfo.isNotEmpty ||
        (uri.scheme != 'http' && uri.scheme != 'https')) {
      return null;
    }

    var path = uri.path.replaceAll(RegExp(r'/+$'), '');
    if (path.isEmpty) {
      path = '/api';
    } else if (!path.endsWith('/api')) {
      path = '$path/api';
    }

    return uri.replace(path: path, query: null, fragment: null).toString();
  }

  static Future<void> loadSavedBaseUrl() async {
    try {
      final saved = await _storage.read(key: _storageKey);
      if (saved == null || saved.trim().isEmpty) {
        _overrideBaseUrl = null;
        return;
      }
      _overrideBaseUrl = normalizeBaseUrl(saved);
    } catch (_) {
      _overrideBaseUrl = null;
    }
  }

  static Future<String> setCustomBaseUrl(String raw) async {
    final normalized = normalizeBaseUrl(raw);
    if (normalized == null) {
      throw FormatException(
        'Alamat server tidak valid. Contoh: 192.168.18.31:8000 atau https://domain-anda.ngrok-free.app',
      );
    }

    _overrideBaseUrl = normalized;
    try {
      await _storage.write(key: _storageKey, value: normalized);
    } catch (_) {
      // Runtime override still applies for the active session.
    }

    return normalized;
  }

  static Future<void> resetBaseUrl() async {
    _overrideBaseUrl = null;
    try {
      await _storage.delete(key: _storageKey);
    } catch (_) {
      // Ignore storage cleanup error.
    }
  }

  /// Actively searches the local Wi-Fi/LAN for a running `dev.ps1` beacon and
  /// saves the discovered server URL automatically.
  static Future<String?> discoverLanServer({
    Duration timeout = const Duration(seconds: 3),
  }) async {
    if (kIsWeb) {
      return null;
    }

    final discovered = await discoverLanApiUrl(timeout: timeout);
    if (discovered == null) {
      return null;
    }

    final normalized = normalizeBaseUrl(discovered);
    if (normalized == null) {
      return null;
    }

    return setCustomBaseUrl(normalized);
  }

  /// Checks whether the current server URL responds quickly; if not (for
  /// example after switching Wi-Fi), automatically discovers the laptop's
  /// current LAN IP from `dev.ps1` without requiring manual IP input.
  static Future<bool> ensureReachableServer({
    Duration pingTimeout = const Duration(milliseconds: 1500),
    Duration discoveryTimeout = const Duration(seconds: 3),
  }) async {
    if (await _isUrlReachable(baseUrl, timeout: pingTimeout)) {
      return true;
    }

    final discovered = await discoverLanServer(timeout: discoveryTimeout);
    if (discovered == null) {
      return false;
    }

    return _isUrlReachable(discovered, timeout: const Duration(seconds: 3));
  }

  static Future<bool> _isUrlReachable(
    String url, {
    required Duration timeout,
  }) async {
    try {
      final response = await http
          .get(
            Uri.parse('$url/v1/map/risk-layers'),
            headers: const {
              'Accept': 'application/json',
              'ngrok-skip-browser-warning': 'true',
            },
          )
          .timeout(timeout);

      return response.statusCode == 200;
    } catch (_) {
      return false;
    }
  }

  @visibleForTesting
  static void setOverrideForTest(String? url) {
    _overrideBaseUrl = url == null ? null : normalizeBaseUrl(url);
  }

  static void validate({bool releaseMode = kReleaseMode}) {
    final uri = Uri.tryParse(baseUrl);
    if (uri == null ||
        !uri.hasAuthority ||
        uri.host.isEmpty ||
        uri.userInfo.isNotEmpty ||
        (uri.scheme != 'http' && uri.scheme != 'https')) {
      throw StateError(
        'API_BASE_URL harus berupa URL HTTP/HTTPS yang valid dan tanpa kredensial.',
      );
    }

    if (releaseMode && uri.scheme != 'https') {
      throw StateError('Build release SIGAP BENCANA wajib menggunakan HTTPS.');
    }
  }

  static String get register => '$baseUrl/register';
  static String get login => '$baseUrl/login';
  static String get user => '$baseUrl/user';
  static String get updateUser => '$baseUrl/user';
  static String get logout => '$baseUrl/logout';
  static String get reports => '$baseUrl/reports';
  static String get news => '$baseUrl/v1/mobile/news';
  static String get warnings => '$baseUrl/v1/mobile/warnings';
  static String get notifications => '$baseUrl/v1/me/notifications';
  static String get sos => '$baseUrl/v1/sos';
  static String get mySos => '$baseUrl/v1/me/sos';
  static String get fieldTasks => '$baseUrl/v1/field/tasks';
  static String get adminQueue => '$baseUrl/v1/operations/queue';
  static String get adminEvacuationPosts =>
      '$baseUrl/v1/operations/evacuation-posts';
  static String get adminEvacuationCandidates =>
      '$baseUrl/v1/operations/evacuation-candidates';
  static String get adminEarlyWarnings =>
      '$baseUrl/v1/operations/early-warnings';
  static String get evacuationPosts => '$baseUrl/v1/evacuation-posts';
  static String get nearbyEvacuationPosts => '$evacuationPosts/nearby';
  static String get emergencyContacts => '$baseUrl/v1/emergency-contacts';
  static String get riskLayers => '$baseUrl/v1/map/risk-layers';
  static String get irbiDistrictMap => '$baseUrl/v1/map/irbi-districts';
  static String get locationAnalysis => '$baseUrl/v1/location-analysis';

  static String report(int id) => '$reports/$id';

  static String newsArticle(String source, String item) =>
      '$news/$source/$item';

  static String warning(int id) => '$warnings/$id';

  static String sosRequest(int id) => '$mySos/$id';

  static String reportHandling(int id) => '$reports/$id/handling';

  static String reportVerification(int id) => '$reports/$id/verification';

  static String reportAssignment(int id) =>
      '$baseUrl/v1/operations/reports/$id/assignment';

  static String sosOperationStatus(int id) =>
      '$baseUrl/v1/operations/sos/$id/status';

  static String evacuationOperationalStatus(int id) =>
      '$baseUrl/v1/operations/evacuation-posts/$id/status';

  static String evacuationOperationalOccupancy(int id) =>
      '$baseUrl/v1/operations/evacuation-posts/$id/occupancy';

  static String evacuationOperationalHistory(int id) =>
      '$baseUrl/v1/operations/evacuation-posts/$id/history';

  static String adminEvacuationPost(int id) => '$adminEvacuationPosts/$id';

  static String adminEvacuationCandidate(int id) =>
      '$adminEvacuationCandidates/$id';

  static String adminCandidateAction(int id, String action) =>
      '$adminEvacuationCandidates/$id/$action';

  static String adminEarlyWarning(int id) => '$adminEarlyWarnings/$id';

  static String adminWarningDistricts(int id) =>
      '$adminEarlyWarnings/$id/districts';

  static String adminWarningDistrict(int id, String code) =>
      '$adminEarlyWarnings/$id/districts/$code';
}
