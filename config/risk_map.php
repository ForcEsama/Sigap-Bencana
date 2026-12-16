<?php

$catalogUrl = 'https://gis.bnpb.go.id/server/rest/services/inarisk';
$serviceBaseUrl = $catalogUrl;

$definitions = [
    'banjir' => ['label' => 'Banjir', 'service' => 'layer_risiko_banjir'],
    'banjir_bandang' => ['label' => 'Banjir Bandang', 'service' => 'layer_risiko_banjir_bandang'],
    'gempa_bumi' => ['label' => 'Gempa Bumi', 'service' => 'layer_risiko_gempabumi'],
    'tsunami' => ['label' => 'Tsunami', 'service' => 'layer_risiko_tsunami'],
    'tanah_longsor' => ['label' => 'Tanah Longsor', 'service' => 'layer_risiko_tanah_longsor'],
    'letusan_gunung_api' => ['label' => 'Letusan Gunung Api', 'service' => 'layer_risiko_letusan_gunungapi'],
    'kekeringan' => ['label' => 'Kekeringan', 'service' => 'layer_risiko_kekeringan'],
    'cuaca_ekstrem' => ['label' => 'Cuaca Ekstrem', 'service' => 'layer_risiko_cuaca_ekstrim'],
    'kebakaran_hutan_lahan' => ['label' => 'Kebakaran Hutan dan Lahan', 'service' => 'layer_risiko_kebakaran_hutan_dan_lahan'],
    'likuefaksi' => ['label' => 'Likuefaksi', 'service' => 'layer_risiko_likuefaksi'],
    'gelombang_abrasi' => ['label' => 'Gelombang Ekstrem dan Abrasi', 'service' => 'layer_risiko_gelombang_ekstrim_dan_abrasi'],
    'multi_bahaya' => ['label' => 'Multi-Bahaya', 'service' => 'layer_risiko_multi'],
];

$layers = [];

foreach ($definitions as $key => $definition) {
    $serviceUrl = $serviceBaseUrl.'/'.$definition['service'].'/ImageServer';

    $layers[$key] = [
        'key' => $key,
        'label' => $definition['label'],
        'classification' => 'risk',
        'classification_label' => 'Peta risiko',
        'service_type' => 'ImageServer',
        'service_name' => $definition['service'],
        'service_url' => $serviceUrl,
        'metadata_url' => $serviceUrl.'?f=json',
        'legend_url' => $serviceUrl.'/legend?f=json',
        'legend' => [
            'source' => 'ArcGIS ImageServer legend operation',
            'fallback' => 'Legenda resmi tidak tersedia untuk layer ini',
        ],
        'legend_fallback' => 'Legenda resmi tidak tersedia untuk layer ini',
        'source' => [
            'name' => 'InaRISK / BNPB',
            'catalog_url' => $catalogUrl,
            'service_url' => $serviceUrl,
        ],
        'data_date' => null,
    ];
}

$buildStudyLayers = static function (array $definitions, string $classification, string $classificationLabel): array {
    $studyLayers = [];

    foreach ($definitions as $key => $definition) {
        $serviceUrl = 'https://gis.bnpb.go.id/server/rest/services/inarisk/'.$definition['service'].'/ImageServer';

        $studyLayers[$classification.'_'.$key] = [
            'key' => $classification.'_'.$key,
            'disaster_type' => $key,
            'label' => $definition['label'],
            'classification' => $classification,
            'classification_label' => $classificationLabel,
            'service_type' => 'ImageServer',
            'service_name' => $definition['service'],
            'service_url' => $serviceUrl,
            'metadata_url' => $serviceUrl.'?f=json',
            'legend_url' => $serviceUrl.'/legend?f=json',
            'legend_fallback' => 'Legenda resmi tidak tersedia untuk layer ini',
            'source' => [
                'name' => 'InaRISK / BNPB',
                'catalog_url' => 'https://gis.bnpb.go.id/server/rest/services/inarisk',
                'service_url' => $serviceUrl,
            ],
            'data_date' => null,
        ];
    }

    return $studyLayers;
};

$hazardServices = [
    'banjir' => 'layer_bahaya_banjir',
    'banjir_bandang' => 'layer_bahaya_banjir_bandang',
    'gempa_bumi' => 'layer_bahaya_gempabumi',
    'tsunami' => 'layer_bahaya_tsunami',
    'tanah_longsor' => 'layer_bahaya_tanah_longsor',
    'letusan_gunung_api' => 'layer_bahaya_letusan_gunungapi',
    'kekeringan' => 'layer_bahaya_kekeringan',
    'cuaca_ekstrem' => 'layer_bahaya_cuaca_ekstrim',
    'kebakaran_hutan_lahan' => 'layer_bahaya_kebakaran_hutan_dan_lahan',
    'likuefaksi' => 'layer_bahaya_likuefaksi',
    'gelombang_abrasi' => 'layer_bahaya_gelombang_ekstrim_dan_abrasi',
    'multi_bahaya' => 'layer_bahaya_multi',
];

$vulnerabilityServices = [
    'banjir' => 'layer_kerentanan_banjir',
    'banjir_bandang' => 'layer_kerentanan_banjir_bandang',
    'gempa_bumi' => 'layer_kerentanan_gempabumi',
    'tsunami' => 'layer_kerentanan_tsunami',
    'tanah_longsor' => 'layer_kerentanan_tanah_longsor',
    'letusan_gunung_api' => 'layer_kerentanan_letusan_gunungapi',
    'kekeringan' => 'layer_kerentanan_kekeringan',
    'cuaca_ekstrem' => 'layer_kerentanan_cuaca_ekstrim',
    'kebakaran_hutan_lahan' => 'layer_kerentanan_kebakaran_hutan_dan_lahan',
    'likuefaksi' => 'layer_kerentanan_likuefaksi',
    'gelombang_abrasi' => 'layer_kerentanan_gelombang_ekstrim_dan_abrasi',
    'multi_bahaya' => 'layer_kerentanan_multi',
];

$makeStudyDefinitions = static function (array $baseDefinitions, array $services): array {
    $studyDefinitions = [];

    foreach ($services as $key => $service) {
        $studyDefinitions[$key] = [...$baseDefinitions[$key], 'service' => $service];
    }

    return $studyDefinitions;
};

$hazardLayers = $buildStudyLayers($makeStudyDefinitions($definitions, $hazardServices), 'bahaya', 'Kajian bahaya');
$vulnerabilityLayers = $buildStudyLayers($makeStudyDefinitions($definitions, $vulnerabilityServices), 'kerentanan', 'Kajian kerentanan');

return [
    'irbi_url' => 'https://inarisk.bnpb.go.id/irbi',
    'irbi_2025' => [
        'snapshot_file' => 'data/irbi/irbi_2025_districts.geojson',
        'rankings_file' => 'data/irbi/irbi_2025_rankings.json',
        'district_map_source_url' => 'https://inarisk2.bnpb.go.id/v4/irbi',
        'district_boundaries_url' => 'https://inarisk2.bnpb.go.id/v4/topojson/kabupaten-small.geojson',
        'province_boundary_query_url' => 'https://gis.bnpb.go.id/server/rest/services/inarisk/batas_administrasi/MapServer/1/query',
        'supplemental_boundary_query_url' => 'https://gis.bnpb.go.id/server/rest/services/inarisk/batas_administrasi/MapServer/2/query',
        'supplemental_boundary_where' => "KDPKAB IN ('74.13', '74.14', '74.15')",
        'expected_district_score_count' => 514,
        'source_url' => 'https://inarisk.bnpb.go.id/IRBI-2025/files/basic-html/page40.html',
    ],
    'irbi_years' => [
        2024 => [
            'rankings_file' => 'data/irbi/irbi_2024_rankings.json',
            'source' => 'InaRISK / BNPB - Buku IRBI 2024',
            'source_url' => 'https://inarisk.bnpb.go.id/IRBI-2024/files/basic-html/page38.html',
            'record_count' => 514,
        ],
        2025 => [
            'rankings_file' => 'data/irbi/irbi_2025_rankings.json',
            'source' => 'InaRISK / BNPB - Buku IRBI 2025',
            'source_url' => 'https://inarisk.bnpb.go.id/IRBI-2025/files/basic-html/page40.html',
            'record_count' => 514,
        ],
    ],
    'default_layer' => 'bahaya_banjir',
    'default_hazard_layer' => 'bahaya_banjir',
    'catalog_url' => $catalogUrl,
    'layers' => $layers,
    'hazard_layers' => $hazardLayers,
    'vulnerability_layers' => $vulnerabilityLayers,

    /*
    | Server InaRISK/BNPB kerap membalas 520/521/525 atau tidak menjawab.
    | Metadata, legenda, dan raster diteruskan lewat aplikasi agar hasil yang
    | pernah berhasil dimuat tetap tampil ketika sumber sedang bermasalah.
    */
    'raster_proxy' => [
        'cache_store' => env('INARISK_PROXY_CACHE_STORE', 'file'),
        'attempts' => (int) env('INARISK_PROXY_ATTEMPTS', 2),
        'retry_delay_ms' => (int) env('INARISK_PROXY_RETRY_DELAY_MS', 200),
        'connect_timeout' => (int) env('INARISK_PROXY_CONNECT_TIMEOUT', 3),
        'timeout' => (int) env('INARISK_PROXY_TIMEOUT', 10),
        'cache_ttl_seconds' => (int) env('INARISK_PROXY_CACHE_TTL', 43200),
        'raster_cache_ttl_seconds' => (int) env('INARISK_PROXY_RASTER_CACHE_TTL', 3600),
        'failure_cooldown_seconds' => (int) env('INARISK_PROXY_COOLDOWN', 30),
        'browser_cache_ttl_seconds' => (int) env('INARISK_PROXY_BROWSER_CACHE_TTL', 900),
        'warmup' => [
            'enabled' => (bool) env('INARISK_WARMUP_ENABLED', true),
            'bbox' => (string) env('INARISK_WARMUP_BBOX', '10575007,-1223772,15694711,668792'),
            'size' => (string) env('INARISK_WARMUP_SIZE', '800,600'),
        ],
    ],
];
