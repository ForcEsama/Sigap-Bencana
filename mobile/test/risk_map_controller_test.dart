import 'dart:convert';

import 'package:flutter/widgets.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:mobile/risk_map/inarisk_layer_service.dart';
import 'package:mobile/risk_map/irbi_map_service.dart';
import 'package:mobile/risk_map/risk_map_controller.dart';
import 'package:mobile/risk_map/risk_map_models.dart';
import 'package:mobile/risk_map/risk_map_service.dart';

void main() {
  setUp(IrbiMapService.clearCache);

  testWidgets('switches studies and reports the relay fallback explicitly', (
    tester,
  ) async {
    await tester.pumpWidget(const SizedBox());
    final controller = RiskMapController(
      catalogService: RiskMapService(client: _catalogClient()),
      irbiService: IrbiMapService(client: _irbiClient()),
      inaRiskService: InaRiskLayerService(client: _inaRiskClient()),
    );
    addTearDown(controller.dispose);

    await controller.loadCatalog();
    await controller.loadIrbiDistricts();
    await tester.pump();

    expect(controller.layers, hasLength(2));
    expect(controller.defaultLayerId, 'bahaya_banjir');
    expect(controller.irbiData, isNotNull);
    expect(controller.irbiIndex, 'multi_bahaya');
    expect(controller.irbiCounts['tinggi'], 1);
    expect(controller.legendKind, RiskLegendKind.irbiSummary);
    expect(controller.legendTitle, 'Ringkasan Risiko');
    expect(controller.statusKind, RiskStatusKind.success);

    controller.selectMode(RiskMapMode.inaRisk);
    await tester.pumpAndSettle();

    expect(controller.mode, RiskMapMode.inaRisk);
    expect(controller.inaRiskTileSource, InaRiskTileSource.direct);
    expect(controller.legendKind, RiskLegendKind.raster);
    expect(controller.legendTitle, 'Legenda resmi — Banjir');
    expect(controller.legendEntries, hasLength(1));
    expect(controller.statusText, contains('Memuat peta'));

    var failures = 0;
    controller.onInaRiskLoadFailed = () => failures++;

    controller.onInaRiskTileError(InaRiskTileSource.direct);
    await tester.pump();
    expect(controller.inaRiskTileSource, InaRiskTileSource.relay);
    expect(controller.statusText, contains('Mencoba jalur relay SIGAP'));

    controller.onInaRiskTileError(InaRiskTileSource.relay);
    await tester.pumpAndSettle();

    expect(controller.inaRiskTileSource, InaRiskTileSource.none);
    expect(controller.inaRiskRetryVisible, isTrue);
    expect(controller.statusKind, RiskStatusKind.error);
    expect(controller.statusText, contains('Server GIS InaRISK/BNPB'));
    expect(controller.legendEntries, hasLength(1));
    expect(failures, 1);
  });

  testWidgets('IRBI mode restores its summary and hides the status line', (
    tester,
  ) async {
    await tester.pumpWidget(const SizedBox());
    final controller = RiskMapController(
      catalogService: RiskMapService(client: _catalogClient()),
      irbiService: IrbiMapService(client: _irbiClient()),
      inaRiskService: InaRiskLayerService(client: _inaRiskClient()),
    );
    addTearDown(controller.dispose);

    await controller.loadCatalog();
    await controller.loadIrbiDistricts();
    await tester.pump();

    controller.selectMode(RiskMapMode.inaRisk);
    await tester.pumpAndSettle();
    expect(controller.mode, RiskMapMode.inaRisk);

    controller.selectMode(RiskMapMode.irbi);
    await tester.pump();

    expect(controller.mode, RiskMapMode.irbi);
    expect(controller.legendKind, RiskLegendKind.irbiSummary);
    expect(controller.statusKind, RiskStatusKind.success);
    expect(controller.statusText, contains('poligon kabupaten/kota'));
  });

  testWidgets('handles catalog still loading and catalog failure recovery', (
    tester,
  ) async {
    await tester.pumpWidget(const SizedBox());
    var failCatalog = true;
    final controller = RiskMapController(
      catalogService: RiskMapService(
        client: MockClient((request) async {
          if (failCatalog) {
            return http.Response('unavailable', 503);
          }
          return http.Response(
            jsonEncode({
              'data': [
                _layerJson(
                  id: 'bahaya_banjir',
                  classification: 'bahaya',
                  classificationLabel: 'Kajian bahaya',
                ),
                _layerJson(
                  id: 'kerentanan_banjir',
                  classification: 'kerentanan',
                  classificationLabel: 'Kajian kerentanan',
                ),
              ],
              'meta': {'default_layer': 'bahaya_banjir'},
            }),
            200,
          );
        }),
      ),
      irbiService: IrbiMapService(client: _irbiClient()),
      inaRiskService: InaRiskLayerService(client: _inaRiskClient()),
    );
    addTearDown(controller.dispose);

    var failures = 0;
    controller.onInaRiskLoadFailed = () => failures++;

    // Switching before the catalog request finishes should show loading, not
    // fail prematurely.
    controller.selectMode(RiskMapMode.inaRisk);
    expect(controller.legendKind, RiskLegendKind.raster);
    expect(controller.legendLoading, isTrue);
    expect(controller.statusKind, RiskStatusKind.info);
    expect(failures, 0);

    // Once the catalog fails, the disruption state becomes explicit.
    await controller.loadCatalog();
    await tester.pump();
    expect(controller.catalogFailed, isTrue);
    expect(controller.statusKind, RiskStatusKind.error);
    expect(controller.inaRiskRetryVisible, isTrue);
    expect(failures, 1);

    // Retrying reloads the catalog and activates the default layer + study type.
    failCatalog = false;
    controller.retryInaRisk();
    await tester.pumpAndSettle();

    expect(controller.catalogAvailable, isTrue);
    expect(controller.inaRiskLayerId, 'bahaya_banjir');
    expect(controller.inaRiskTileSource, InaRiskTileSource.direct);

    controller.selectStudyType('kerentanan');
    await tester.pumpAndSettle();
    expect(controller.inaRiskStudyType, 'kerentanan');
    expect(controller.inaRiskLayerId, 'kerentanan_banjir');
  });
}

MockClient _catalogClient() {
  return MockClient((request) async {
    if (!request.url.path.endsWith('/risk-layers')) {
      return http.Response('{}', 404);
    }
    return http.Response(
      jsonEncode({
        'data': [
          _layerJson(
            id: 'bahaya_banjir',
            classification: 'bahaya',
            classificationLabel: 'Kajian bahaya',
          ),
          _layerJson(
            id: 'kerentanan_banjir',
            classification: 'kerentanan',
            classificationLabel: 'Kajian kerentanan',
          ),
        ],
        'meta': {'default_layer': 'bahaya_banjir'},
      }),
      200,
    );
  });
}

Map<String, Object?> _layerJson({
  required String id,
  required String classification,
  required String classificationLabel,
}) {
  return {
    'id': id,
    'name': 'layer_$id',
    'label': 'Banjir',
    'disaster_type': 'banjir',
    'classification': classification,
    'classification_label': classificationLabel,
    'service_url':
        'https://gis.bnpb.go.id/server/rest/services/inarisk/layer_$id/ImageServer',
    'service_type': 'ImageServer',
    'metadata_url':
        'https://gis.bnpb.go.id/server/rest/services/inarisk/layer_$id/ImageServer?f=json',
    'legend_url':
        'https://gis.bnpb.go.id/server/rest/services/inarisk/layer_$id/ImageServer/legend?f=json',
    'legend_fallback': 'Legenda tidak tersedia',
    'source': 'InaRISK / BNPB',
    'catalog_url': 'https://gis.bnpb.go.id/server/rest/services/inarisk',
    'data_date': null,
  };
}

MockClient _irbiClient() {
  return MockClient((request) async {
    return http.Response(
      jsonEncode({
        'type': 'FeatureCollection',
        'status': 'available',
        'meta': {
          'year': 2025,
          'disaster_types': [
            {'key': 'multi_bahaya', 'label': 'Multi-Bahaya'},
            {'key': 'banjir', 'label': 'Banjir'},
          ],
          'unavailable_disaster_types': [],
          'score_records': 1,
          'boundary_records': 1,
          'boundary_records_skipped': 0,
          'matched_records': 1,
          'boundaries_without_score': 0,
          'scores_without_boundary': 0,
          'boundary_source_status': 'available',
          'score_source_status': 'available',
        },
        'features': [
          {
            'type': 'Feature',
            'properties': {
              'district_code': '1371',
              'district_name': 'KOTA PADANG',
              'province_name': 'SUMATERA BARAT',
              'irbi_2025': {
                'year': 2025,
                'scores': {
                  'multi_bahaya': {
                    'label': 'Multi-Bahaya',
                    'score': 30.5,
                    'risk_class': 'tinggi',
                  },
                  'banjir': {
                    'label': 'Banjir',
                    'score': 20,
                    'risk_class': 'sedang',
                  },
                },
              },
            },
            'geometry': {
              'type': 'Polygon',
              'coordinates': [
                [
                  [100.0, 0.0],
                  [101.0, 0.0],
                  [101.0, 1.0],
                  [100.0, 1.0],
                  [100.0, 0.0],
                ],
              ],
            },
          },
        ],
      }),
      200,
    );
  });
}

MockClient _inaRiskClient() {
  return MockClient((request) async {
    if (request.url.path.endsWith('/legend')) {
      return http.Response(
        jsonEncode({
          'layers': [
            {
              'legend': [
                {
                  'label': 'Risiko tinggi',
                  'imageData': base64Encode(const [1, 2, 3]),
                  'contentType': 'image/png',
                },
              ],
            },
          ],
        }),
        200,
      );
    }

    return http.Response(
      jsonEncode({
        'fullExtent': {
          'xmin': -20037508.0,
          'ymin': -20037508.0,
          'xmax': 20037508.0,
          'ymax': 20037508.0,
          'spatialReference': {'wkid': 3395},
        },
      }),
      200,
    );
  });
}
