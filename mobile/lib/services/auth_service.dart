import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:flutter/foundation.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:http/http.dart' as http;

import '../config/api_config.dart';
import 'offline_cache.dart';

enum SessionRestoreStatus {
  signedOut,
  authenticated,
  accessDenied,
  networkUnavailable,
}

abstract interface class AuthSessionStorage {
  Future<void> write({required String key, required String value});

  Future<String?> read({required String key});

  Future<void> delete({required String key});
}

class _FlutterSecureAuthSessionStorage implements AuthSessionStorage {
  const _FlutterSecureAuthSessionStorage();

  static const FlutterSecureStorage _storage = FlutterSecureStorage();

  @override
  Future<void> write({required String key, required String value}) =>
      _storage.write(key: key, value: value);

  @override
  Future<String?> read({required String key}) => _storage.read(key: key);

  @override
  Future<void> delete({required String key}) => _storage.delete(key: key);
}

class AuthServiceException implements Exception {
  const AuthServiceException(this.message, {this.statusCode});

  final String message;
  final int? statusCode;

  @override
  String toString() => message;
}

class AuthService {
  static AuthSessionStorage _storage = const _FlutterSecureAuthSessionStorage();
  static http.Client _client = http.Client();
  static String? _memoryToken;
  static Map<String, dynamic>? _memoryUser;

  static const String _tokenKey = 'auth_token';
  static const String _userKey = 'auth_user';

  static bool get _useMemoryCache =>
      _storage is _FlutterSecureAuthSessionStorage;

  @visibleForTesting
  static void configureForTesting({
    required http.Client client,
    required AuthSessionStorage storage,
  }) {
    _client.close();
    _client = client;
    _storage = storage;
    _memoryToken = null;
    _memoryUser = null;
    OfflineCache.clearMemory();
  }

  @visibleForTesting
  static void resetTestingDependencies() {
    _client.close();
    _client = http.Client();
    _storage = const _FlutterSecureAuthSessionStorage();
    _memoryToken = null;
    _memoryUser = null;
    OfflineCache.clearMemory();
  }

  static Future<Map<String, dynamic>> login({
    required String email,
    required String password,
  }) async {
    final response = await _sendJson(
      ApiConfig.login,
      body: {'email': email.trim(), 'password': password},
    );
    final data = _decodeResponse(response, successStatuses: const {200});
    final token = data['token'];
    final user = data['user'];
    if (token is! String || token.isEmpty || user is! Map<String, dynamic>) {
      throw const AuthServiceException(
        'Data autentikasi dari server tidak lengkap. Coba lagi.',
      );
    }

    await saveSession(token: token, user: user);

    return user;
  }

  static Future<String> register({
    required String name,
    required String email,
    required String phone,
    required String password,
    required String passwordConfirmation,
  }) async {
    final response = await _sendJson(
      ApiConfig.register,
      body: {
        'name': name.trim(),
        'email': email.trim(),
        'phone': phone.trim(),
        'password': password,
        'password_confirmation': passwordConfirmation,
      },
    );
    final data = _decodeResponse(response, successStatuses: const {200, 201});

    return data['message']?.toString() ?? 'Registrasi berhasil. Silakan masuk.';
  }

  static Future<void> saveSession({
    required String token,
    required Map<String, dynamic> user,
  }) async {
    if (_useMemoryCache) {
      _memoryToken = token;
      _memoryUser = Map<String, dynamic>.from(user);
    }
    await _storage.write(key: _tokenKey, value: token);
    await _storage.write(key: _userKey, value: jsonEncode(user));
  }

  static Future<String?> getToken() async {
    if (_useMemoryCache && _memoryToken != null) {
      return _memoryToken;
    }
    final token = await _storage.read(key: _tokenKey);
    if (_useMemoryCache && token != null && token.isNotEmpty) {
      _memoryToken = token;
    }
    return token;
  }

  static Future<Map<String, dynamic>?> getSavedUser() async {
    if (_useMemoryCache && _memoryUser != null) {
      return Map<String, dynamic>.from(_memoryUser!);
    }
    final value = await _storage.read(key: _userKey);

    if (value == null) return null;

    try {
      final decoded = jsonDecode(value);

      if (decoded is Map<String, dynamic>) {
        if (_useMemoryCache) {
          _memoryUser = Map<String, dynamic>.from(decoded);
        }
        return decoded;
      }
    } catch (_) {
      return null;
    }

    return null;
  }

  static Future<Map<String, dynamic>?> fetchUser() async {
    if (await restoreSession() != SessionRestoreStatus.authenticated) {
      return null;
    }

    return getSavedUser();
  }

  static Future<SessionRestoreStatus> restoreSession() async {
    try {
      final token = await getToken();

      if (token == null || token.isEmpty) {
        return SessionRestoreStatus.signedOut;
      }

      final response = await _client
          .get(
            Uri.parse(ApiConfig.user),
            headers: {
              'Accept': 'application/json',
              'Authorization': 'Bearer $token',
            },
          )
          .timeout(const Duration(seconds: 8));

      if (response.statusCode == 200) {
        final decoded = jsonDecode(response.body);

        if (decoded is Map<String, dynamic>) {
          await saveSession(token: token, user: decoded);
          return SessionRestoreStatus.authenticated;
        }

        return SessionRestoreStatus.networkUnavailable;
      }

      if (response.statusCode == 401) {
        await clearSession();
        return SessionRestoreStatus.signedOut;
      }
      if (response.statusCode == 403) {
        await clearSession();
        return SessionRestoreStatus.accessDenied;
      }
    } catch (_) {
      // Retain the stored token when the server cannot be reached.
    }

    return SessionRestoreStatus.networkUnavailable;
  }

  static Future<bool> logout() async {
    var serverRevoked = false;

    try {
      final token = await getToken();

      if (token == null || token.isEmpty) {
        serverRevoked = true;
      } else {
        final response = await _client
            .post(
              Uri.parse(ApiConfig.logout),
              headers: {
                'Accept': 'application/json',
                'Authorization': 'Bearer $token',
              },
            )
            .timeout(const Duration(seconds: 10));

        serverRevoked =
            response.statusCode == 200 || response.statusCode == 401;
      }
    } catch (_) {
      // Local logout still proceeds; the server revocation is unconfirmed.
    } finally {
      await clearSession();
    }

    return serverRevoked;
  }

  static Future<void> clearSession() async {
    _memoryToken = null;
    _memoryUser = null;
    OfflineCache.clearMemory();
    await _storage.delete(key: _tokenKey);
    await _storage.delete(key: _userKey);
  }

  static Future<http.Response> _sendJson(
    String url, {
    required Map<String, Object?> body,
  }) async {
    try {
      return await _client
          .post(
            Uri.parse(url),
            headers: const {
              'Accept': 'application/json',
              'Content-Type': 'application/json',
            },
            body: jsonEncode(body),
          )
          .timeout(const Duration(seconds: 15));
    } on TimeoutException {
      throw const AuthServiceException(
        'Koneksi ke server terlalu lama. Periksa jaringan lalu coba lagi.',
      );
    } on SocketException {
      throw const AuthServiceException(
        'Server tidak dapat dihubungi. Periksa koneksi internet lalu coba lagi.',
      );
    } on http.ClientException {
      throw const AuthServiceException(
        'Server tidak dapat dihubungi. Periksa koneksi internet lalu coba lagi.',
      );
    } on AuthServiceException {
      rethrow;
    } catch (_) {
      throw const AuthServiceException(
        'Permintaan ke server gagal. Coba lagi beberapa saat.',
      );
    }
  }

  static Map<String, dynamic> _decodeResponse(
    http.Response response, {
    required Set<int> successStatuses,
  }) {
    final Object? decoded;
    try {
      decoded = jsonDecode(response.body);
    } on FormatException {
      throw const AuthServiceException(
        'Server mengirim respons yang tidak dapat dibaca.',
      );
    }

    final data = decoded is Map<String, dynamic>
        ? decoded
        : const <String, dynamic>{};
    if (!successStatuses.contains(response.statusCode)) {
      final errors = data['errors'];
      if (errors is Map && errors.isNotEmpty) {
        final firstError = errors.values.first;
        if (firstError is List && firstError.isNotEmpty) {
          throw AuthServiceException(
            firstError.first.toString(),
            statusCode: response.statusCode,
          );
        }
      }

      final fallback = switch (response.statusCode) {
        401 => 'Email atau kata sandi salah.',
        403 => 'Akun tidak diizinkan untuk masuk. Hubungi administrator.',
        422 => 'Data yang dimasukkan belum valid. Periksa kembali formulir.',
        _ => 'Permintaan gagal (HTTP ${response.statusCode}). Coba lagi.',
      };
      throw AuthServiceException(
        response.statusCode < 500
            ? data['message']?.toString() ?? fallback
            : fallback,
        statusCode: response.statusCode,
      );
    }

    if (decoded is! Map<String, dynamic>) {
      throw const AuthServiceException('Format respons server tidak valid.');
    }

    return data;
  }
}
