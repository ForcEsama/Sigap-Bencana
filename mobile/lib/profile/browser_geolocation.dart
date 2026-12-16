/// Memilih sumber lokasi sesuai platform.
///
/// Di web (Chrome) lokasi diambil dari Geolocation API browser supaya
/// debugging tidak perlu perangkat Android. Di Android/iOS tetap memakai
/// MethodChannel native `sigap/location`.
library;

export 'browser_geolocation_stub.dart'
    if (dart.library.js_interop) 'browser_geolocation_web.dart';
