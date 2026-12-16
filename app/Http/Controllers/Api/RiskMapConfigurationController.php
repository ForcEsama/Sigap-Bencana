<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class RiskMapConfigurationController extends Controller
{
    public function index(): JsonResponse
    {
        $configuration = config('risk_map');
        $layers = [];

        $studyLayers = array_merge(
            $configuration['hazard_layers'] ?? [],
            $configuration['vulnerability_layers'] ?? []
        );

        foreach ($studyLayers as $id => $layer) {
            $layers[] = [
                'id' => $id,
                'name' => $layer['service_name'],
                'label' => $layer['label'],
                'disaster_type' => $layer['disaster_type'] ?? (explode('_', $id, 2)[1] ?? $id),
                'classification' => $layer['classification'],
                'classification_label' => $layer['classification_label'],
                'service_url' => $layer['service_url'],
                'service_type' => $layer['service_type'],
                'metadata_url' => $layer['metadata_url'],
                'legend_url' => $layer['legend_url'],
                'legend_fallback' => $layer['legend_fallback'],
                'source' => $layer['source']['name'],
                'catalog_url' => $layer['source']['catalog_url'],
                'data_date' => $layer['data_date'],
            ];
        }

        return response()->json([
            'data' => $layers,
            'meta' => [
                'default_layer' => $configuration['default_hazard_layer'] ?? 'bahaya_banjir',
                'source' => $configuration['catalog_url'],
            ],
        ]);
    }
}
