<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\EvacuationPost;
use Illuminate\View\View;

class EvacuationPostController extends Controller
{
    public function index(): View
    {
        $posts = EvacuationPost::query()
            ->publiclyAvailable()
            ->with('externalRecords')
            ->orderBy('name')
            ->get();

        $destinations = $posts->map(function (EvacuationPost $post): array {
            $candidate = $post->externalRecords->first();
            $locationCode = $candidate?->import_location_code ?: 'P'.$post->id;
            $imageFilename = 'tea-'.strtolower($locationCode).'.jpg';
            $imagePath = is_file(public_path('images/evacuation/'.$imageFilename))
                ? 'images/evacuation/'.$imageFilename
                : null;

            return [
                'location_code' => $locationCode,
                'site_type' => 'TEA',
                'name' => $post->name,
                'address' => $post->address ?? '',
                'description' => $post->description ?? '',
                'capacity' => null,
                'latitude' => $post->latitude,
                'longitude' => $post->longitude,
                'has_candidate_coordinates' => $post->latitude !== null && $post->longitude !== null,
                'image_path' => $imagePath,
                'image_url' => $imagePath === null ? null : asset($imagePath),
                'status' => $post->status,
                'status_label' => $post->status === 'available' ? 'Tersedia' : 'Aktif',
                'source_document' => data_get($candidate?->normalized_payload, 'source_files.0.source_document')
                    ?? 'Dokumen perencanaan TEA Kota Padang',
                'source_page' => data_get($candidate?->normalized_payload, 'source_files.0.source_pages', '-'),
                'detail_url' => route('evacuation-posts.show', $post),
            ];
        })->all();

        return view('evacuation-posts.index', [
            'planningDestinations' => $destinations,
        ]);
    }

    public function show(int $evacuationPost): View
    {
        $post = EvacuationPost::query()
            ->publiclyAvailable()
            ->with(['metadata', 'externalRecords'])
            ->findOrFail($evacuationPost);

        $viewData = $this->toViewData($post);
        $candidate = $post->externalRecords->first();
        $viewData['location_code'] = $candidate?->import_location_code;
        $viewData['source_document'] = data_get($candidate?->normalized_payload, 'source_files.0.source_document')
            ?? $viewData['source']['document'] ?? null;
        $viewData['source_page'] = data_get($candidate?->normalized_payload, 'source_files.0.source_pages')
            ?? $viewData['source']['page'] ?? null;
        $viewData['manual_review_note'] = data_get($candidate?->normalized_payload, 'planning_document.manual_review_note');
        $imageFilename = 'tea-'.strtolower((string) $viewData['location_code']).'.jpg';
        $viewData['image_path'] = is_file(public_path('images/evacuation/'.$imageFilename))
            ? 'images/evacuation/'.$imageFilename
            : null;

        return view('evacuation-posts.show', [
            'post' => $viewData,
        ]);
    }

    /** @return array<string, mixed> */
    private function toViewData(EvacuationPost $post): array
    {
        $latitude = is_numeric($post->latitude) ? (float) $post->latitude : null;
        $longitude = is_numeric($post->longitude) ? (float) $post->longitude : null;
        $coordinatesAreValid = $latitude !== null
            && $longitude !== null
            && $latitude >= -90
            && $latitude <= 90
            && $longitude >= -180
            && $longitude <= 180;

        return [
            'id' => $post->id,
            'name' => $post->name,
            'category' => $post->category,
            'administrative_area' => $post->metadata === null ? null : [
                'district_name' => $post->metadata->district_name,
                'province_name' => $post->metadata->province_name,
            ],
            'source' => $post->metadata === null ? null : [
                'name' => $post->metadata->source_name,
                'url' => $post->metadata->source_url,
                'document' => $post->metadata->source_document,
                'page' => $post->metadata->source_page,
            ],
            'description' => $post->description,
            'address' => $post->address,
            'latitude' => $coordinatesAreValid ? $latitude : null,
            'longitude' => $coordinatesAreValid ? $longitude : null,
            'has_valid_coordinates' => $coordinatesAreValid,
            'capacity' => $post->capacity,
            'current_occupancy' => $post->current_occupancy,
            'facilities' => $post->facilities,
            'contact_person' => $post->contact_person,
            'contact_phone' => $post->contact_phone,
            'status' => $post->status,
            'distance_km' => null,
            'detail_url' => route('evacuation-posts.show', $post->id),
        ];
    }
}
