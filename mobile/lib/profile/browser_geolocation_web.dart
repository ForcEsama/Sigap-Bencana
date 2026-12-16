import 'dart:async';
import 'dart:js_interop';

import 'package:flutter/services.dart';
import 'package:web/web.dart' as web;

/// Web (Chrome) memakai Geolocation API browser.
const bool supportsBrowserGeolocation = true;

/// Mengambil posisi perangkat lewat `navigator.geolocation`.
///
/// Chrome hanya mengizinkan geolocation pada secure context: `localhost`
/// atau HTTPS. Bila halaman dibuka lewat IP LAN dengan `http://`, browser
/// langsung menolak permintaan dan pesan di bawah menjelaskan penyebabnya.
Future<Map<Object?, Object?>> readBrowserLocation() {
  final completer = Completer<Map<Object?, Object?>>();
  final geolocation = web.window.navigator.geolocation;

  void fail(String code, String message) {
    if (completer.isCompleted) {
      return;
    }
    completer.completeError(PlatformException(code: code, message: message));
  }

  void succeed(web.GeolocationPosition position) {
    if (completer.isCompleted) {
      return;
    }
    final coords = position.coords;
    completer.complete(<Object?, Object?>{
      'latitude': coords.latitude,
      'longitude': coords.longitude,
      'accuracy': coords.accuracy,
      'captured_at': position.timestamp,
      'address': null,
    });
  }

  try {
    geolocation.getCurrentPosition(
      succeed.toJS,
      ((web.GeolocationPositionError error) {
        if (error.code == web.GeolocationPositionError.PERMISSION_DENIED) {
          fail(
            'PERMISSION_DENIED',
            'Izin lokasi ditolak browser. Klik ikon lokasi di address bar '
                'Chrome, pilih Allow, lalu coba lagi. Geolocation hanya aktif '
                'pada localhost atau HTTPS.',
          );
        } else if (error.code ==
            web.GeolocationPositionError.POSITION_UNAVAILABLE) {
          fail(
            'POSITION_UNAVAILABLE',
            'Browser tidak dapat menentukan lokasi. Aktifkan layanan lokasi '
                'di pengaturan Windows, lalu coba lagi.',
          );
        } else if (error.code == web.GeolocationPositionError.TIMEOUT) {
          fail('TIMEOUT', 'Permintaan lokasi melebihi batas waktu. Coba lagi.');
        } else {
          fail(
            'UNKNOWN',
            error.message.isEmpty
                ? 'Lokasi saat ini tidak dapat diambil.'
                : error.message,
          );
        }
      }).toJS,
      web.PositionOptions(
        enableHighAccuracy: true,
        timeout: 20000,
        maximumAge: 0,
      ),
    );
  } on Object catch (error) {
    fail('UNKNOWN', 'Lokasi browser tidak dapat diakses: $error');
  }

  return completer.future;
}
