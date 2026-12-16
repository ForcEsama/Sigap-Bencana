<?php

namespace Tests\Feature;

use Tests\TestCase;

class RiskMapConfigurationApiTest extends TestCase
{
    public function test_public_endpoint_returns_the_centralized_safe_layer_catalog(): void
    {
        $response = $this->getJson(route('api.v1.map.risk-layers.index'));

        $response->assertOk()
            ->assertJsonPath('meta.default_layer', 'bahaya_banjir')
            ->assertJsonPath('meta.source', 'https://gis.bnpb.go.id/server/rest/services/inarisk')
            ->assertJsonCount(24, 'data')
            ->assertJsonPath('data.0.id', 'bahaya_banjir')
            ->assertJsonPath('data.0.service_type', 'ImageServer')
            ->assertJsonPath('data.0.service_url', 'https://gis.bnpb.go.id/server/rest/services/inarisk/layer_bahaya_banjir/ImageServer');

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

    public function test_layer_catalog_is_gzip_encoded_when_the_client_accepts_it(): void
    {
        $response = $this->get(route('api.v1.map.risk-layers.index'), [
            'Accept' => 'application/json',
            'Accept-Encoding' => 'gzip',
        ]);

        $response->assertOk()->assertHeader('Content-Encoding', 'gzip');

        $compressed = $response->getContent();
        $decoded = json_decode(gzdecode($compressed), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('bahaya_banjir', $decoded['meta']['default_layer']);
        $this->assertCount(24, $decoded['data']);
        $this->assertLessThan(strlen(json_encode($decoded)), strlen($compressed));
    }
}
