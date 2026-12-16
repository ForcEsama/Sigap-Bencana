import 'package:flutter/services.dart';

/// Platform non-web memakai MethodChannel native, bukan Geolocation API browser.
const bool supportsBrowserGeolocation = false;

Future<Map<Object?, Object?>> readBrowserLocation() {
  throw MissingPluginException('Geolocation browser tidak tersedia.');
}
