<?php

namespace Tests\Feature;

use Tests\TestCase;

class ApiResponseEncodingTest extends TestCase
{
    /**
     * A byte-order mark or leading whitespace before the PHP opening tag in any
     * bootstrap file is echoed straight into the response body. Plain JSON still
     * parses, but a gzip payload that starts with that byte is rejected by HTTP
     * clients such as the Flutter mobile app. Change the separator, never the
     * file's first bytes.
     */
    public function test_route_files_start_immediately_with_the_php_opening_tag(): void
    {
        $files = [
            base_path('routes/api.php'),
            base_path('routes/web.php'),
            base_path('routes/console.php'),
            base_path('public/index.php'),
        ];

        foreach ($files as $file) {
            $prefix = substr((string) file_get_contents($file), 0, 5);
            $this->assertSame('<?php', $prefix, "{$file} must begin with the PHP opening tag and no leading whitespace or byte-order mark.");
        }
    }

    public function test_compressed_json_response_has_a_valid_gzip_stream(): void
    {
        $response = $this->get(route('api.v1.map.risk-layers.index'), [
            'Accept' => 'application/json',
            'Accept-Encoding' => 'gzip',
        ]);

        $response->assertOk()->assertHeader('Content-Encoding', 'gzip');

        $compressed = $response->getContent();
        $this->assertSame("\x1f\x8b", substr($compressed, 0, 2), 'The first two bytes must be the gzip magic header, not stray output.');

        $decoded = json_decode(gzdecode($compressed), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('bahaya_banjir', $decoded['meta']['default_layer']);
    }
}
