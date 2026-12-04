<?php

namespace Tests\Feature;

use Tests\TestCase;

class RiskMapConfigurationApiTest extends TestCase
{
    public function test_public_endpoint_returns_the_centralized_safe_layer_catalog(): void
    {
        $response = $this->getJson(route('api.v1.map.risk-layers.index'));

        $response->assertOk()
            ->assertJsonPath('meta.default_layer', 'banjir')
            ->assertJsonPath('meta.source', 'https://gis.bnpb.go.id/server/rest/services/inarisk')
            ->assertJsonCount(12, 'data')
            ->assertJsonPath('data.0.id', 'banjir')
            ->assertJsonPath('data.0.service_type', 'ImageServer')
            ->assertJsonPath('data.0.service_url', 'https://gis.bnpb.go.id/server/rest/services/inarisk/layer_risiko_banjir/ImageServer');

        foreach ($response->json('data') as $layer) {
            $this->assertSame([
                'id', 'name', 'label', 'disaster_type', 'classification', 'classification_label',
                'service_url', 'service_type', 'metadata_url', 'legend_url', 'legend_fallback',
                'source', 'catalog_url', 'data_date',
            ], array_keys($layer));
            $this->assertSame('ImageServer', $layer['service_type']);
            $this->assertStringStartsWith('https://gis.bnpb.go.id/', $layer['service_url']);
        }
    }
}
