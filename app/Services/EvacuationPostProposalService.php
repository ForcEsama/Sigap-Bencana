<?php

namespace App\Services;

use App\Models\EvacuationPost;
use App\Models\EvacuationPostMetadata;
use Illuminate\Support\Facades\Schema;

class EvacuationPostProposalService
{
    /** @return array{post: list<string>, metadata: list<string>} */
    public function fieldManifest(): array
    {
        $postFields = [
            'name', 'description', 'address', 'latitude', 'longitude', 'capacity',
            'facilities', 'contact_person', 'contact_phone',
        ];

        if (Schema::hasColumn('evacuation_posts', 'category')) {
            $postFields[] = 'category';
        }

        return [
            'post' => $postFields,
            'metadata' => [
                'district_code', 'district_name', 'province_name', 'source_name',
                'source_url', 'source_document', 'source_page',
            ],
        ];
    }

    /** @return array{schema_manifest: array{post: list<string>, metadata: list<string>}, post: array<string, mixed>, metadata: array<string, mixed>} */
    public function baselineSnapshot(EvacuationPost $post, ?EvacuationPostMetadata $metadata): array
    {
        $manifest = $this->fieldManifest();

        return [
            'schema_manifest' => $manifest,
            'post' => $this->values($post, $manifest['post']),
            'metadata' => $metadata === null ? array_fill_keys($manifest['metadata'], null) : $this->values($metadata, $manifest['metadata']),
        ];
    }

    /** @param array{post: list<string>, metadata: list<string>} $manifest
     * @param  array<string, mixed>  $post
     * @param  array<string, mixed>  $metadata
     * @return array{post: array<string, mixed>, metadata: array<string, mixed>}
     */
    public function proposedPayload(array $manifest, array $post, array $metadata): array
    {
        return [
            'post' => $this->canonicalValues($post, $manifest['post']),
            'metadata' => $this->canonicalValues($metadata, $manifest['metadata']),
        ];
    }

    /** @param array<string, mixed> $value */
    public function fingerprint(array $value): string
    {
        return hash('sha256', json_encode($this->sortRecursively($value), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION));
    }

    /** @param array{post: list<string>, metadata: list<string>} $manifest
     * @param  array{post: array<string, mixed>, metadata: array<string, mixed>}  $payload
     * @return list<string>
     */
    public function changedFields(array $manifest, array $baseline, array $payload): array
    {
        $changed = [];

        foreach (['post', 'metadata'] as $section) {
            foreach ($manifest[$section] as $field) {
                if (($baseline[$section][$field] ?? null) !== ($payload[$section][$field] ?? null)) {
                    $changed[] = $section.'.'.$field;
                }
            }
        }

        return $changed;
    }

    /** @param array<string, mixed> $values
     * @param  list<string>  $fields
     * @return array<string, mixed>
     */
    private function canonicalValues(array $values, array $fields): array
    {
        $canonical = [];
        foreach ($fields as $field) {
            $value = $values[$field] ?? null;
            if (in_array($field, ['latitude', 'longitude'], true) && $value !== null && $value !== '') {
                $value = number_format((float) $value, 7, '.', '');
            } elseif ($field === 'capacity' && $value !== null && $value !== '') {
                $value = (int) $value;
            } elseif (is_string($value)) {
                $value = trim($value);
                if ($value === '') {
                    $value = null;
                }
            }

            $canonical[$field] = $value;
        }

        return $canonical;
    }

    /** @param list<string> $fields
     * @return array<string, mixed>
     */
    private function values(EvacuationPost|EvacuationPostMetadata $model, array $fields): array
    {
        return $this->canonicalValues($model->only($fields), $fields);
    }

    /** @param array<string, mixed> $value
     * @return array<string, mixed>
     */
    private function sortRecursively(array $value): array
    {
        foreach ($value as &$item) {
            if (is_array($item)) {
                $item = $this->sortRecursively($item);
            }
        }
        unset($item);

        if (! array_is_list($value)) {
            ksort($value);
        }

        return $value;
    }
}
