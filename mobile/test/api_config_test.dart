import 'package:flutter_test/flutter_test.dart';
import 'package:mobile/config/api_config.dart';

void main() {
  test('uses centralized API base URL for every endpoint', () {
    expect(ApiConfig.baseUrl, isNotEmpty);
    expect(ApiConfig.login, startsWith('${ApiConfig.baseUrl}/'));
    expect(ApiConfig.locationAnalysis, startsWith('${ApiConfig.baseUrl}/'));
    expect(ApiConfig.evacuationPosts, startsWith('${ApiConfig.baseUrl}/'));
    expect(
      ApiConfig.nearbyEvacuationPosts,
      startsWith('${ApiConfig.baseUrl}/'),
    );
    expect(ApiConfig.warnings, startsWith('${ApiConfig.baseUrl}/'));
    expect(() => ApiConfig.validate(releaseMode: false), returnsNormally);
  });

  test('development fallback is a local HTTP API URL', () {
    final fallback = Uri.parse(ApiConfig.developmentBaseUrl);

    expect(fallback.scheme, 'http');
    expect(fallback.host, isNotEmpty);
    expect(fallback.path, '/api');
  });

  test('release configuration requires HTTPS', () {
    final scheme = Uri.parse(ApiConfig.baseUrl).scheme;

    if (scheme == 'https') {
      expect(() => ApiConfig.validate(releaseMode: true), returnsNormally);
    } else {
      expect(() => ApiConfig.validate(releaseMode: true), throwsStateError);
    }
  });
}
