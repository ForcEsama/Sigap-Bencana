<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EvacuationPost;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminEvacuationPostController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['active', 'available', 'almost_full', 'full', 'inactive'])],
            'search' => ['nullable', 'string', 'max:120'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $posts = EvacuationPost::query()
            ->with(['metadata', 'externalRecords' => fn ($query) => $query->where('verification_status', 'verified')->with('source')])
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(fn ($builder) => $builder
                ->where('name', 'like', '%'.$search.'%')->orWhere('address', 'like', '%'.$search.'%')))
            ->orderBy('name')
            ->paginate($filters['per_page'] ?? 20)
            ->through(fn (EvacuationPost $post): array => $this->serialize($post));

        return response()->json($posts);
    }

    public function show(EvacuationPost $evacuationPost): JsonResponse
    {
        $evacuationPost->load(['metadata', 'externalRecords' => fn ($query) => $query->where('verification_status', 'verified')->with('source')]);

        return response()->json(['data' => $this->serialize($evacuationPost, true)]);
    }

    /** @return array<string, mixed> */
    private function serialize(EvacuationPost $post, bool $detail = false): array
    {
        $metadata = $post->metadata;
        $records = $post->externalRecords->map(fn ($record): array => [
            'id' => $record->getKey(),
            'source' => $record->source?->name,
            'verification_status' => $record->verification_status,
            'reviewed_at' => $record->reviewed_at?->toISOString(),
        ])->values();

        return [
            'id' => $post->getKey(), 'name' => $post->name, 'category' => $post->category,
            'description' => $post->description, 'address' => $post->address,
            'latitude' => $post->latitude === null ? null : (float) $post->latitude,
            'longitude' => $post->longitude === null ? null : (float) $post->longitude,
            'has_valid_coordinates' => $post->latitude !== null && $post->longitude !== null,
            'capacity' => $post->capacity, 'current_occupancy' => $post->current_occupancy,
            'facilities' => $post->facilities, 'contact_person' => $post->contact_person,
            'contact_phone' => $post->contact_phone, 'status' => $post->status,
            'administrative_area' => $metadata === null ? null : [
                'district_code' => $metadata->district_code, 'district_name' => $metadata->district_name,
                'province_name' => $metadata->province_name,
            ],
            'source' => $metadata === null ? null : [
                'name' => $metadata->source_name, 'url' => $metadata->source_url,
                'document' => $metadata->source_document, 'page' => $metadata->source_page,
            ],
            'verified_provenance' => $records,
            ...($detail ? ['created_at' => $post->created_at?->toISOString(), 'updated_at' => $post->updated_at?->toISOString()] : []),
        ];
    }
}
