import 'dart:convert';

import 'package:http/http.dart' as http;

import '../config/api_config.dart';
import '../services/auth_service.dart';

class AdminExtendedException implements Exception {
  const AdminExtendedException(this.message, {this.statusCode});
  final String message;
  final int? statusCode;
  @override
  String toString() => message;
}

class AdminExtendedService {
  AdminExtendedService({
    http.Client? client,
    Future<String?> Function()? tokenProvider,
  }) : _client = client ?? http.Client(),
       _tokenProvider = tokenProvider ?? AuthService.getToken;

  final http.Client _client;
  final Future<String?> Function() _tokenProvider;
  void close() => _client.close();

  Future<Map<String, dynamic>> get(String url) => _send('GET', url);
  Future<Map<String, dynamic>> post(String url, Map<String, Object?> body) =>
      _send('POST', url, body);
  Future<Map<String, dynamic>> delete(String url) => _send('DELETE', url);

  Future<List<Map<String, dynamic>>> fetchVerifiedEvacuationTargets({
    String search = '',
  }) async {
    final uri = Uri.parse(ApiConfig.adminEvacuationPosts).replace(
      queryParameters: {
        'per_page': '100',
        if (search.trim().isNotEmpty) 'search': search.trim(),
      },
    );
    final response = await get(uri.toString());
    final data = response['data'];
    if (data is! List) {
      throw const AdminExtendedException(
        'Daftar lokasi evakuasi dari server tidak valid.',
      );
    }

    return data
        .whereType<Map<String, dynamic>>()
        .where((post) {
          final provenance = post['verified_provenance'];
          return provenance is List && provenance.isNotEmpty;
        })
        .toList(growable: false);
  }

  Future<Map<String, dynamic>> _send(
    String method,
    String url, [
    Map<String, Object?>? body,
  ]) async {
    final token = await _tokenProvider();
    if (token == null || token.isEmpty) {
      throw const AdminExtendedException(
        'Sesi masuk tidak ditemukan.',
        statusCode: 401,
      );
    }
    try {
      final headers = {
        'Accept': 'application/json',
        'Authorization': 'Bearer $token',
      };
      final uri = Uri.parse(url);
      final response = switch (method) {
        'GET' =>
          await _client
              .get(uri, headers: headers)
              .timeout(const Duration(seconds: 20)),
        'DELETE' =>
          await _client
              .delete(uri, headers: headers)
              .timeout(const Duration(seconds: 20)),
        _ =>
          await _client
              .post(
                uri,
                headers: {...headers, 'Content-Type': 'application/json'},
                body: jsonEncode(body),
              )
              .timeout(const Duration(seconds: 20)),
      };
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
        throw AdminExtendedException(
          message ?? 'Permintaan gagal (HTTP ${response.statusCode}).',
          statusCode: response.statusCode,
        );
      }
      if (decoded is! Map<String, dynamic>) {
        throw const AdminExtendedException('Respons server tidak valid.');
      }
      return decoded;
    } on AdminExtendedException {
      rethrow;
    } on Exception {
      throw const AdminExtendedException(
        'Server tidak dapat dihubungi. Periksa koneksi lalu coba lagi.',
      );
    }
  }
}
