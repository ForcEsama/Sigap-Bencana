import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:mobile/risk_map/risk_map_service.dart';

Map<String, Object?> layer({
  String id = 'bahaya_banjir',
  String serviceType = 'ImageServer',
  String classification = 'bahaya',
  String classificationLabel = 'Kajian bahaya',
  String serviceUrl = 'https://gis.bnpb.go.id/server/rest/services/inarisk/layer_bahaya_banjir/ImageServer',
}) => {
  'id': id,
  'name': 'layer_bahaya_banjir',
  'label': 'Banjir',
  'disaster_type': 'banjir',
  'classification': classification,
  'classification_label': classificationLabel,
  'service_url': serviceUrl,
  'service_type': serviceType,
  'metadata_url': '$serviceUrl?f=json',
  'legend_url': '$serviceUrl/legend?f=json',
  'legend_fallback': 'Legenda resmi tidak tersedia untuk layer ini',
  'source': 'InaRISK / BNPB',
  'catalog_url': 'https://gis.bnpb.go.id/server/rest/services/inarisk',
  'data_date': null,
};

void main() {
  test('parses public layer catalog and default layer from API', () async {
    final client = MockClient(
      (_) async => http.Response(
        jsonEncode({
          'data': [layer()],
          'meta': {'default_layer': 'bahaya_banjir'},
        }),
        200,
      ),
    );

    final catalog = await RiskMapService(client: client).fetchCatalog();

    expect(catalog.defaultLayerId, 'bahaya_banjir');
    expect(catalog.layers.single.serviceType, 'ImageServer');
    expect(catalog.layers.single.classification, 'bahaya');
    expect(catalog.layers.single.serviceUrl.host, 'gis.bnpb.go.id');
  });

  test('rejects unsupported service types and non-BNPB URLs', () async {
    Future<RiskMapCatalog> fetch(Map<String, Object?> invalidLayer) {
      final client = MockClient(
        (_) async => http.Response(
          jsonEncode({
            'data': [invalidLayer],
            'meta': {},
          }),
          200,
        ),
      );
      return RiskMapService(client: client).fetchCatalog();
    }

    await expectLater(
      fetch(layer(serviceType: 'MapServer')),
      throwsA(isA<RiskMapServiceException>()),
    );
    await expectLater(
      fetch(layer(serviceUrl: 'https://example.com/risk/ImageServer')),
      throwsA(isA<RiskMapServiceException>()),
    );
  });

  test(
    'returns a useful exception when catalog endpoint is unavailable',
    () async {
      final client = MockClient((_) async => http.Response('unavailable', 503));

      await expectLater(
        RiskMapService(client: client).fetchCatalog(),
        throwsA(isA<RiskMapServiceException>()),
      );
    },
  );
}
