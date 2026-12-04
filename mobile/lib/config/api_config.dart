import 'package:flutter/foundation.dart';

class ApiConfig {
  /// Chrome runs on the developer machine, so it reaches Laravel through
  /// localhost. Android still needs the emulator host bridge or a LAN IP.
  /// Physical devices and other environments should pass API_BASE_URL.
  static const String chromeDevelopmentBaseUrl = 'http://localhost:8000/api';
  static const String androidDevelopmentBaseUrl = 'http://192.168.18.31:8000/api';

  static const String developmentBaseUrl = kIsWeb
      ? chromeDevelopmentBaseUrl
      : androidDevelopmentBaseUrl;

  static const String baseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: developmentBaseUrl,
  );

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

  static const String register = '$baseUrl/register';
  static const String login = '$baseUrl/login';
  static const String user = '$baseUrl/user';
  static const String updateUser = '$baseUrl/user';
  static const String logout = '$baseUrl/logout';
  static const String reports = '$baseUrl/reports';
  static const String news = '$baseUrl/v1/mobile/news';
  static const String warnings = '$baseUrl/v1/mobile/warnings';
  static const String notifications = '$baseUrl/v1/me/notifications';
  static const String sos = '$baseUrl/v1/sos';
  static const String mySos = '$baseUrl/v1/me/sos';
  static const String fieldTasks = '$baseUrl/v1/field/tasks';
  static const String adminQueue = '$baseUrl/v1/operations/queue';
  static const String adminEvacuationPosts =
      '$baseUrl/v1/operations/evacuation-posts';
  static const String adminEvacuationCandidates =
      '$baseUrl/v1/operations/evacuation-candidates';
  static const String adminEarlyWarnings =
      '$baseUrl/v1/operations/early-warnings';
  static const String evacuationPosts = '$baseUrl/v1/evacuation-posts';
  static const String nearbyEvacuationPosts = '$evacuationPosts/nearby';
  static const String emergencyContacts = '$baseUrl/v1/emergency-contacts';
  static const String riskLayers = '$baseUrl/v1/map/risk-layers';
  static const String irbiDistrictMap = '$baseUrl/v1/map/irbi-districts';
  static const String locationAnalysis = '$baseUrl/v1/location-analysis';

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
