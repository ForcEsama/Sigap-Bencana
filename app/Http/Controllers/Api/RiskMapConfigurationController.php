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

        foreach ($configuration['layers'] as $id => $layer) {
            $layers[] = [
                'id' => $id,
                'name' => $layer['service_name'],
                'label' => $layer['label'],
                'disaster_type' => $id,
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
                'default_layer' => $configuration['default_layer'],
                'source' => $configuration['catalog_url'],
            ],
        ]);
    }
}
