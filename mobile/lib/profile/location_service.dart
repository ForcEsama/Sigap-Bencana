import 'dart:convert';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter/services.dart';

import 'browser_geolocation.dart';

class CurrentLocation {
  const CurrentLocation({
    required this.latitude,
    required this.longitude,
    required this.accuracyMeters,
    required this.capturedAt,
    this.address,
  });

  final double latitude;
  final double longitude;
  final double accuracyMeters;
  final DateTime capturedAt;
  final String? address;

  factory CurrentLocation.fromMap(Map<Object?, Object?> value) {
    return CurrentLocation(
      latitude: (value['latitude'] as num).toDouble(),
      longitude: (value['longitude'] as num).toDouble(),
      accuracyMeters: (value['accuracy'] as num).toDouble(),
      capturedAt: DateTime.fromMillisecondsSinceEpoch(
        value['captured_at'] as int,
      ),
      address: (value['address'] as String?)?.trim().isNotEmpty == true
          ? (value['address'] as String).trim()
          : null,
    );
  }

  Map<String, Object?> toMap() => {
    'latitude': latitude,
    'longitude': longitude,
    'accuracy': accuracyMeters,
    'captured_at': capturedAt.millisecondsSinceEpoch,
    'address': address,
  };

  String get formattedCoordinates =>
      '${latitude.toStringAsFixed(6)}, ${longitude.toStringAsFixed(6)}';

  String get displayLabel => address ?? formattedCoordinates;

  /// Kota atau kabupaten tempat perangkat berada, dibaca dari [address] hasil
  /// geocoding balik (contoh "Kota Padang"). Mengembalikan null bila alamat
  /// tidak memuat komponen kota atau kabupaten.
  String? get displayCity {
    final parts = _addressParts;

    for (final part in parts) {
      if (_cityOrRegencyPattern.hasMatch(part)) {
        return part;
      }
    }

    // Alamat tanpa awalan "Kota"/"Kabupaten" tetap menyimpan kota tepat
    // sebelum komponen provinsi, misalnya "Padang, Sumatera Barat".
    return parts.length >= 2 ? parts[parts.length - 2] : null;
  }

  List<String> get _addressParts {
    final value = address;
    if (value == null || value.trim().isEmpty) {
      return const [];
    }

    return value
        .split(',')
        .map((part) => part.trim())
        .where((part) => part.isNotEmpty)
        .where((part) => part.toLowerCase() != 'indonesia')
        .where((part) => !_purePostalCodePattern.hasMatch(part))
        .toList(growable: false);
  }

  static final RegExp _cityOrRegencyPattern = RegExp(
    r'^(kota|kabupaten|kab)\b',
    caseSensitive: false,
  );

  static final RegExp _purePostalCodePattern = RegExp(r'^\d{4,6}$');
}

class LocationService {
  static const MethodChannel _channel = MethodChannel('sigap/location');
  static const FlutterSecureStorage _storage = FlutterSecureStorage();
  static const String _lastLocationKey = 'last_detected_current_location';

  Future<CurrentLocation?> readLastDetectedLocation() async {
    try {
      final encoded = await _storage.read(key: _lastLocationKey);
      if (encoded == null) return null;

      final decoded = jsonDecode(encoded);
      if (decoded is! Map<String, dynamic> ||
          decoded['latitude'] is! num ||
          decoded['longitude'] is! num ||
          decoded['accuracy'] is! num ||
          decoded['captured_at'] is! int) {
        return null;
      }

      return CurrentLocation.fromMap(decoded);
    } on Exception {
      return null;
    }
  }

  Future<void> saveLastDetectedLocation(CurrentLocation location) async {
    await _storage.write(
      key: _lastLocationKey,
      value: jsonEncode(location.toMap()),
    );
  }

  Future<CurrentLocation> getCurrentLocation() async {
    try {
      final result = await _readLocationFromPlatform();
      if (result == null ||
          result['latitude'] is! num ||
          result['longitude'] is! num ||
          result['accuracy'] is! num ||
          result['captured_at'] is! int ||
          (result['address'] != null && result['address'] is! String)) {
        throw const LocationServiceException(
          'Perangkat mengirim data lokasi dengan format tidak valid.',
        );
      }
      return CurrentLocation.fromMap(result);
    } on PlatformException catch (error) {
      throw LocationServiceException(
        error.message ?? 'Lokasi saat ini tidak dapat diambil.',
        code: error.code,
      );
    } on MissingPluginException {
      throw const LocationServiceException(
        'Deteksi lokasi tidak tersedia pada perangkat ini.',
      );
    }
  }

  Future<Map<Object?, Object?>?> _readLocationFromPlatform() {
    if (supportsBrowserGeolocation) {
      return readBrowserLocation();
    }

    return _channel.invokeMapMethod<Object?, Object?>('getCurrentLocation');
  }
}

class LocationServiceException implements Exception {
  const LocationServiceException(this.message, {this.code});

  final String message;
  final String? code;
}
