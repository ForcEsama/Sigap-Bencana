import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;

import 'config/api_config.dart';

Future<void> testApiConnection() async {
  try {
    final response = await http
        .get(
          Uri.parse(ApiConfig.riskLayers),
          headers: const {'Accept': 'application/json'},
        )
        .timeout(const Duration(seconds: 10));

    debugPrint(
      response.statusCode == 200
          ? 'Server Laravel berhasil dihubungi.'
          : 'Server merespons dengan HTTP ${response.statusCode}.',
    );
  } catch (_) {
    debugPrint('Server Laravel tidak dapat dihubungi.');
  }
}
