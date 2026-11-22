import 'dart:convert';

import 'package:http/http.dart' as http;

import '../config/api_config.dart';
import '../services/offline_cache.dart';
import 'evacuation_post.dart';

class EvacuationServiceException implements Exception {
  const EvacuationServiceException(this.message, {this.statusCode});

  final String message;
  final int? statusCode;
}

class EvacuationPlacesResult {
  const EvacuationPlacesResult({required this.posts, required this.isOffline});

  final List<EvacuationPost> posts;
  final bool isOffline;
}

class NearbyEvacuationPlacesResult {
  const NearbyEvacuationPlacesResult({
    required this.posts,
    required this.radiusKm,
  });

  final List<EvacuationPost> posts;
  final double radiusKm;
}

class EvacuationService {
  static const String _cacheKey = 'evacuation_posts';

  EvacuationService({http.Client? client}) : _client = client ?? http.Client();

  final http.Client _client;

  void close() => _client.close();

  Future<EvacuationPlacesResult> fetchPlaces() async {
    try {
      final response = await _client
          .get(
            Uri.parse(ApiConfig.evacuationPosts),
            headers: {'Accept': 'application/json'},
          )
          .timeout(const Duration(seconds: 12));

      if (response.statusCode == 401) {
        throw const EvacuationServiceException(
          'Sesi masuk telah berakhir. Silakan masuk kembali.',
          statusCode: 401,
        );
      }
      if (response.statusCode != 200) {
        throw EvacuationServiceException(
          'Tempat evakuasi belum dapat dimuat (HTTP ${response.statusCode}).',
          statusCode: response.statusCode,
        );
      }

      final decoded = jsonDecode(response.body);
      if (decoded is! Map<String, dynamic> || decoded['data'] is! List) {
        throw const EvacuationServiceException(
          'Data tempat evakuasi dari server tidak valid.',
        );
      }

      final posts = _postsFrom(decoded);
      await OfflineCache.write(
        _cacheKey,
        decoded,
        accountScoped: false,
        maxCharacters: 300000,
      );

      return EvacuationPlacesResult(posts: posts, isOffline: false);
    } on EvacuationServiceException catch (error) {
      return _cachedOrThrow(error);
    } catch (_) {
      return _cachedOrThrow(
        const EvacuationServiceException(
          'Server tidak dapat dihubungi. Periksa koneksi lalu coba lagi.',
        ),
      );
    }
  }

  Future<NearbyEvacuationPlacesResult> fetchNearby({
    required double latitude,
    required double longitude,
    double radiusKm = 25,
  }) {
    return _fetchNearbyFrom(
      Uri.parse(ApiConfig.nearbyEvacuationPosts),
      latitude: latitude,
      longitude: longitude,
      radiusKm: radiusKm,
    );
  }

  Future<NearbyEvacuationPlacesResult> _fetchNearbyFrom(
    Uri uri, {
    required double latitude,
    required double longitude,
    required double radiusKm,
  }) async {
    try {
      final response = await _client
          .post(
            uri,
            headers: {
              'Accept': 'application/json',
              'Content-Type': 'application/json',
            },
            body: jsonEncode({
              'latitude': latitude,
              'longitude': longitude,
              'radius_km': radiusKm,
            }),
          )
          .timeout(const Duration(seconds: 12));
      if (response.statusCode != 200) {
        throw EvacuationServiceException(
          response.statusCode == 422
              ? 'Koordinat lokasi berada di luar cakupan Indonesia.'
              : 'Tempat evakuasi terdekat belum dapat dimuat (HTTP ${response.statusCode}).',
          statusCode: response.statusCode,
        );
      }
      final decoded = jsonDecode(response.body);
      if (decoded is! Map<String, dynamic> || decoded['data'] is! List) {
        throw const EvacuationServiceException(
          'Data lokasi terdekat dari server tidak valid.',
        );
      }
      final posts = (decoded['data'] as List)
          .whereType<Map<String, dynamic>>()
          .map(EvacuationPost.fromJson)
          .toList(growable: false);
      final meta = decoded['meta'];
      return NearbyEvacuationPlacesResult(
        posts: posts,
        radiusKm: meta is Map<String, dynamic> && meta['radius_km'] is num
            ? (meta['radius_km'] as num).toDouble()
            : radiusKm,
      );
    } on EvacuationServiceException {
      rethrow;
    } catch (_) {
      throw const EvacuationServiceException(
        'Server tidak dapat dihubungi untuk mencari tempat evakuasi. Periksa koneksi lalu coba lagi.',
      );
    }
  }

  Future<Map<String, dynamic>> fetchDirections(
    int postId, {
    required double latitude,
    required double longitude,
  }) async {
    final uri = Uri.parse('${ApiConfig.evacuationPosts}/$postId/directions');
    try {
      final response = await _client
          .post(
            uri,
            headers: {
              'Accept': 'application/json',
              'Content-Type': 'application/json',
            },
            body: jsonEncode({'latitude': latitude, 'longitude': longitude}),
          )
          .timeout(const Duration(seconds: 10));
      final decoded = jsonDecode(response.body);
      if (decoded is! Map<String, dynamic>) {
        throw const EvacuationServiceException(
          'Informasi rute dari server tidak valid.',
        );
      }
      if (response.statusCode < 200 || response.statusCode >= 300) {
        throw EvacuationServiceException(
          'Informasi rute belum dapat dimuat (HTTP ${response.statusCode}).',
        );
      }
      return decoded;
    } on EvacuationServiceException {
      rethrow;
    } catch (_) {
      throw const EvacuationServiceException(
        'Informasi rute belum dapat dimuat. Anda dapat mencoba navigasi eksternal.',
      );
    }
  }

  Future<EvacuationPlacesResult> _cachedOrThrow(
    EvacuationServiceException error,
  ) async {
    final cached = await OfflineCache.read(_cacheKey, accountScoped: false);
    if (cached is Map<String, dynamic> && cached['data'] is List) {
      final posts = _postsFrom(cached);
      return EvacuationPlacesResult(posts: posts, isOffline: true);
    }

    throw error;
  }

  List<EvacuationPost> _postsFrom(Map<String, dynamic> response) {
    final data = response['data'] as List;

    return data
        .whereType<Map<String, dynamic>>()
        .map(EvacuationPost.fromJson)
        .toList(growable: false);
  }
}
