import 'dart:convert';
import 'dart:math';

import 'package:http/http.dart' as http;

import '../config/api_config.dart';
import '../evacuation/evacuation_post.dart';
import '../services/auth_service.dart';

class AdminEvacuationEvent {
  const AdminEvacuationEvent({
    required this.actionType,
    required this.reason,
    required this.occurredAt,
    this.before,
    this.after,
    this.actor,
  });

  final String actionType;
  final String reason;
  final String occurredAt;
  final Map<String, dynamic>? before;
  final Map<String, dynamic>? after;
  final String? actor;

  factory AdminEvacuationEvent.fromJson(Map<String, dynamic> json) {
    return AdminEvacuationEvent(
      actionType: json['action_type']?.toString() ?? 'Perubahan operasional',
      reason: json['reason']?.toString() ?? '',
      occurredAt: json['occurred_at']?.toString() ?? '',
      before: json['before'] is Map<String, dynamic>
          ? json['before'] as Map<String, dynamic>
          : null,
      after: json['after'] is Map<String, dynamic>
          ? json['after'] as Map<String, dynamic>
          : null,
      actor: json['actor']?.toString(),
    );
  }
}

class AdminEvacuationException implements Exception {
  const AdminEvacuationException(this.message, {this.statusCode});

  final String message;
  final int? statusCode;
}

class AdminEvacuationService {
  AdminEvacuationService({
    http.Client? client,
    Future<String?> Function()? tokenProvider,
    String Function()? requestUuidProvider,
  }) : _client = client ?? http.Client(),
       _tokenProvider = tokenProvider ?? AuthService.getToken,
       _requestUuidProvider = requestUuidProvider ?? _uuidV4;

  final http.Client _client;
  final Future<String?> Function() _tokenProvider;
  final String Function() _requestUuidProvider;

  void close() => _client.close();

  Future<List<EvacuationPost>> fetchInventory({
    String? status,
    String? search,
  }) async {
    final uri = Uri.parse(ApiConfig.adminEvacuationPosts).replace(
      queryParameters: {
        if (status != null && status.isNotEmpty) 'status': status,
        if (search != null && search.isNotEmpty) 'search': search,
      },
    );
    final decoded = await _request('GET', uri.toString());
    final data = decoded['data'];
    if (data is! List) {
      throw const AdminEvacuationException(
        'Daftar tempat evakuasi dari server tidak valid.',
      );
    }

    return data
        .whereType<Map<String, dynamic>>()
        .map(EvacuationPost.fromJson)
        .toList(growable: false);
  }

  Future<List<EvacuationPost>> fetchPubliclyAvailablePosts() =>
      fetchInventory();

  Future<Map<String, dynamic>> fetchPost(int postId) async {
    final decoded = await _request(
      'GET',
      ApiConfig.adminEvacuationPost(postId),
    );
    final data = decoded['data'];
    if (data is! Map<String, dynamic>) {
      throw const AdminEvacuationException(
        'Detail tempat evakuasi tidak valid.',
      );
    }
    return data;
  }

  Future<void> updateStatus(
    int postId, {
    required String status,
    required String reason,
  }) async {
    await _request(
      'PATCH',
      ApiConfig.evacuationOperationalStatus(postId),
      body: {
        'status': status,
        'reason': reason,
        'request_uuid': _requestUuidProvider(),
      },
    );
  }

  Future<void> updateOccupancy(
    int postId, {
    required int currentOccupancy,
    required String reason,
  }) async {
    await _request(
      'PATCH',
      ApiConfig.evacuationOperationalOccupancy(postId),
      body: {
        'current_occupancy': currentOccupancy,
        'reason': reason,
        'request_uuid': _requestUuidProvider(),
      },
    );
  }

  Future<List<AdminEvacuationEvent>> fetchHistory(int postId) async {
    final decoded = await _request(
      'GET',
      ApiConfig.evacuationOperationalHistory(postId),
    );
    final data = decoded['data'];
    if (data is! List) {
      throw const AdminEvacuationException(
        'Riwayat operasional dari server tidak valid.',
      );
    }

    return data
        .whereType<Map<String, dynamic>>()
        .map(AdminEvacuationEvent.fromJson)
        .toList(growable: false);
  }

  Future<Map<String, dynamic>> _request(
    String method,
    String url, {
    Map<String, Object?>? body,
  }) async {
    final token = await _tokenProvider();
    if (token == null || token.isEmpty) {
      throw const AdminEvacuationException(
        'Sesi masuk tidak ditemukan. Silakan masuk kembali.',
        statusCode: 401,
      );
    }

    try {
      final headers = {
        'Accept': 'application/json',
        'Authorization': 'Bearer $token',
      };
      final response = method == 'GET'
          ? await _client
                .get(Uri.parse(url), headers: headers)
                .timeout(const Duration(seconds: 20))
          : await _client
                .patch(
                  Uri.parse(url),
                  headers: {...headers, 'Content-Type': 'application/json'},
                  body: jsonEncode(body),
                )
                .timeout(const Duration(seconds: 20));

      if (response.statusCode == 401) {
        throw const AdminEvacuationException(
          'Sesi masuk telah berakhir. Silakan masuk kembali.',
          statusCode: 401,
        );
      }
      if (response.statusCode == 403) {
        throw const AdminEvacuationException(
          'Aksi ini hanya tersedia untuk admin aktif.',
          statusCode: 403,
        );
      }

      dynamic decoded;
      try {
        decoded = jsonDecode(response.body);
      } on FormatException {
        decoded = null;
      }
      if (response.statusCode < 200 || response.statusCode >= 300) {
        final message = decoded is Map<String, dynamic>
            ? decoded['message']?.toString()
            : null;
        throw AdminEvacuationException(
          message ?? 'Permintaan gagal (HTTP ${response.statusCode}).',
          statusCode: response.statusCode,
        );
      }
      if (decoded is! Map<String, dynamic>) {
        throw const AdminEvacuationException('Respons server tidak valid.');
      }
      return decoded;
    } on AdminEvacuationException {
      rethrow;
    } on Exception {
      throw const AdminEvacuationException(
        'Server tidak dapat dihubungi. Periksa koneksi lalu coba lagi.',
      );
    }
  }

  static String _uuidV4() {
    final random = Random.secure();
    final bytes = List<int>.generate(16, (_) => random.nextInt(256));
    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;
    final hex = bytes.map((byte) => byte.toRadixString(16).padLeft(2, '0'));
    final value = hex.join();
    return '${value.substring(0, 8)}-${value.substring(8, 12)}-'
        '${value.substring(12, 16)}-${value.substring(16, 20)}-'
        '${value.substring(20)}';
  }
}
