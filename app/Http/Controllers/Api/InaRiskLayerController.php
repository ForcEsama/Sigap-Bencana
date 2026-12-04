<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\InaRiskLayerProxy;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Meneruskan metadata, legenda, dan raster ImageServer InaRISK lewat server
 * aplikasi agar layer tetap tampil saat gis.bnpb.go.id sesekali gagal.
 */
class InaRiskLayerController extends Controller
{
    public function __construct(private readonly InaRiskLayerProxy $proxy) {}

    public function metadata(Request $request, string $layer): Response
    {
        $this->assertKnownLayer($layer);

        return $this->respond($layer, $this->proxy->metadata($layer, $request->boolean('refresh')));
    }

    public function legend(Request $request, string $layer): Response
    {
        $this->assertKnownLayer($layer);

        return $this->respond($layer, $this->proxy->legend($layer, $request->boolean('refresh')));
    }

    public function raster(Request $request, string $layer): Response
    {
        $this->assertKnownLayer($layer);

        return $this->respond($layer, $this->proxy->raster($layer, $request->query(), $request->boolean('refresh')));
    }

    /**
     * @param  array{body: ?string, content_type: string, cache: string}  $result
     */
    private function respond(string $layer, array $result): Response
    {
        $status = $result['body'] === null
            ? SymfonyResponse::HTTP_SERVICE_UNAVAILABLE
            : SymfonyResponse::HTTP_OK;

        return response($result['body'], $status, [
            'Content-Type' => $result['content_type'],
            'Cache-Control' => $status === SymfonyResponse::HTTP_OK
                ? 'public, max-age='.max(60, (int) config('risk_map.raster_proxy.browser_cache_ttl_seconds', 900))
                : 'no-store',
            'X-InaRisk-Cache' => $result['cache'],
        ]);
    }

    private function assertKnownLayer(string $layer): void
    {
        if (! $this->proxy->hasLayer($layer)) {
            abort(SymfonyResponse::HTTP_NOT_FOUND);
        }
    }
}
