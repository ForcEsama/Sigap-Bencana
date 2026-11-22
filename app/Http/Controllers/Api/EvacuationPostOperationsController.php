<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EvacuationPost;
use App\Models\EvacuationPostOperationalEvent;
use App\Services\EvacuationPostOperationalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class EvacuationPostOperationsController extends Controller
{
    public function updateStatus(Request $request, EvacuationPost $evacuationPost, EvacuationPostOperationalService $operations): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['active', 'available', 'almost_full', 'full', 'inactive'])],
            'reason' => ['required', 'string', 'min:3', 'max:2000'],
            'request_uuid' => ['required', 'uuid'],
        ]);
        $event = $operations->changeStatus($evacuationPost, $request->user(), $validated['status'], $validated['reason'], 'mobile', $validated['request_uuid']);
        $updatedPost = $evacuationPost->fresh();

        return response()->json([
            'message' => 'Status operasional berhasil diperbarui.',
            'data' => [
                'post_id' => $evacuationPost->getKey(),
                'status' => $updatedPost->status,
                'event_id' => $event?->getKey(),
                'occurred_at' => $event?->occurred_at?->toISOString(),
            ],
        ]);
    }

    public function updateOccupancy(Request $request, EvacuationPost $evacuationPost, EvacuationPostOperationalService $operations): JsonResponse
    {
        $validated = $request->validate([
            'current_occupancy' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'reason' => ['required', 'string', 'min:3', 'max:2000'],
            'request_uuid' => ['required', 'uuid'],
        ]);
        $event = $operations->updateOccupancy($evacuationPost, $request->user(), (int) $validated['current_occupancy'], $validated['reason'], 'mobile', $validated['request_uuid']);
        $updatedPost = $evacuationPost->fresh();

        return response()->json([
            'message' => 'Jumlah penghuni berhasil diperbarui.',
            'data' => [
                'post_id' => $evacuationPost->getKey(),
                'current_occupancy' => $updatedPost->current_occupancy,
                'capacity' => $updatedPost->capacity,
                'event_id' => $event?->getKey(),
                'occurred_at' => $event?->occurred_at?->toISOString(),
            ],
        ]);
    }

    public function history(EvacuationPost $evacuationPost): JsonResponse
    {
        abort_unless(Schema::hasTable('evacuation_post_operational_events'), 503, 'Riwayat audit operasional belum tersedia.');
        $events = $evacuationPost->operationalEvents()->with('actor:id,name')->latest('occurred_at')->paginate(30);

        return response()->json([
            'data' => $events->getCollection()->map(fn (EvacuationPostOperationalEvent $event): array => [
                'id' => $event->getKey(),
                'action_type' => $event->action_type,
                'before' => $event->before_values,
                'after' => $event->after_values,
                'reason' => $event->reason,
                'source_channel' => $event->source_channel,
                'actor' => $event->actor?->name,
                'occurred_at' => $event->occurred_at?->toISOString(),
                'source_proposal_record_id' => $event->source_proposal_record_id,
            ]),
            'links' => [
                'first' => $events->url(1),
                'last' => $events->url($events->lastPage()),
                'next' => $events->nextPageUrl(),
                'prev' => $events->previousPageUrl(),
            ],
            'meta' => [
                'current_page' => $events->currentPage(),
                'last_page' => $events->lastPage(),
                'per_page' => $events->perPage(),
                'total' => $events->total(),
            ],
        ]);
    }
}
