<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\EvacuationPost;
use App\Models\EvacuationPostMetadata;
use App\Models\ExternalDataSource;
use App\Models\ExternalEvacuationRecord;
use App\Services\AdministrativeLocationResolver;
use App\Services\EvacuationPostOperationalService;
use App\Services\EvacuationPostProposalService;
use App\Services\IrbiDistrictMapService;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EvacuationPostManagementController extends Controller
{
    public function index(Request $request): View
    {
        $metadataTableAvailable = Schema::hasTable('evacuation_post_metadata');
        $posts = EvacuationPost::query();

        if ($metadataTableAvailable) {
            $posts->with('metadata');
        }
        if (Schema::hasTable('external_evacuation_records')) {
            $posts->withCount(['externalRecords as verified_provenance_count' => function ($records): void {
                $records->where('verification_status', 'verified');
            }]);
        }

        $inactiveCount = EvacuationPost::query()->where('status', 'inactive')->count();
        $statusFilter = (string) $request->query('status', '');
        if (in_array($statusFilter, ['active', 'available', 'almost_full', 'full', 'inactive'], true)) {
            $posts->where('status', $statusFilter);
        }

        return view('operational-dashboard.evacuation-posts.index', [
            'posts' => $posts->orderBy('name')->paginate(20),
            'categoryColumnAvailable' => Schema::hasColumn('evacuation_posts', 'category'),
            'metadataTableAvailable' => $metadataTableAvailable,
            'manualSubmissionAvailable' => $this->manualSubmissionAvailable(),
            'inactiveCount' => $inactiveCount,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function create(IrbiDistrictMapService $districtMap): View
    {
        $this->ensureManualSubmissionAvailable();

        return view('operational-dashboard.evacuation-candidates.create', [
            'districts' => $this->districtCatalog($districtMap),
            'submissionToken' => (string) Str::uuid(),
        ]);
    }

    public function store(Request $request, IrbiDistrictMapService $districtMap, AdministrativeLocationResolver $locationResolver): RedirectResponse
    {
        $this->ensureManualSubmissionAvailable();
        $catalog = $this->districtCatalog($districtMap);
        $validated = $request->validate($this->candidateRules($catalog));
        $validated['latitude'] = number_format((float) $validated['latitude'], 7, '.', '');
        $validated['longitude'] = number_format((float) $validated['longitude'], 7, '.', '');
        $this->ensureDistrictMatchesCoordinates($validated, $locationResolver);
        $manualSubmission = $this->manualSubmissionPayload($validated, $catalog);
        $fingerprint = hash('sha256', json_encode($manualSubmission, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        $manualSubmission['submission_fingerprint'] = $fingerprint;

        try {
            $candidate = DB::transaction(function () use ($validated, $manualSubmission, $fingerprint, $request): ExternalEvacuationRecord {
                $source = ExternalDataSource::query()->firstOrCreate(
                    ['slug' => ExternalDataSource::MANUAL_ADMIN_SLUG],
                    [
                        'name' => 'Input Manual Admin SIGAP BENCANA',
                        'source_type' => 'manual',
                        'provider_name' => 'Admin SIGAP BENCANA',
                        'is_active' => true,
                    ],
                );

                abort_unless($source->source_type === 'manual' && $source->is_active, 409, 'Sumber input manual tidak tersedia.');

                $record = ExternalEvacuationRecord::query()->firstOrCreate(
                    [
                        'external_data_source_id' => $source->id,
                        'record_key' => 'manual:'.$validated['submission_token'],
                    ],
                    [
                        'name' => $validated['name'],
                        'address' => $validated['address'],
                        'description' => $validated['description'] ?? null,
                        'latitude' => $validated['latitude'],
                        'longitude' => $validated['longitude'],
                        'import_location_code' => $manualSubmission['administrative_area']['district_code'],
                        'normalized_payload' => ['manual_submission' => $manualSubmission],
                        'verification_status' => 'pending_review',
                    ],
                );

                if ($record->wasRecentlyCreated) {
                    $record->forceFill([
                        'submitted_by' => $request->user()->getAuthIdentifier(),
                        'revision_group_key' => (string) Str::uuid(),
                        'revision_number' => 1,
                        'revision_of_record_id' => null,
                        'proposal_target_evacuation_post_id' => null,
                        'evacuation_post_id' => null,
                    ])->save();
                }

                if (! $record->wasRecentlyCreated) {
                    $storedFingerprint = data_get($record->normalized_payload, 'manual_submission.submission_fingerprint');

                    if (! is_string($storedFingerprint) || ! hash_equals($storedFingerprint, $fingerprint)) {
                        throw ValidationException::withMessages([
                            'submission_token' => 'Token pengajuan ini sudah digunakan untuk data berbeda. Form baru disiapkan untuk pengajuan ini.',
                        ]);
                    }
                }

                return $record;
            });
        } catch (ValidationException $exception) {
            return redirect()->route('operational.evacuation-posts.create')->withErrors($exception->errors());
        }

        return redirect()->route('operational.evacuation-candidates.show', $candidate)
            ->with('success', 'Pengajuan lokasi tersimpan untuk ditinjau. Lokasi belum aktif dan belum tampil kepada masyarakat.');
    }

    public function resubmissionForm(int $candidate, IrbiDistrictMapService $districtMap): View
    {
        $this->ensureManualSubmissionAvailable();
        $candidate = ExternalEvacuationRecord::query()->with('source')->findOrFail($candidate);
        abort_unless($this->isManualCreateCandidate($candidate), 404);
        $candidate->load('reviews.reviewer');

        $root = $this->revisionRoot($candidate);
        abort_if($root->submitted_by === null, 409, 'Pengaju awal tidak tercatat. Kandidat lama perlu direkonsiliasi sebelum dapat diresubmit.');
        abort_if($candidate->revision_group_key === null || $candidate->revision_number === null, 409, 'Data versi kandidat lama tidak tersedia. Resubmission ditahan sampai data direkonsiliasi.');
        abort_unless((string) $root->submitted_by === (string) request()->user()->getAuthIdentifier(), 403);
        abort_unless($candidate->verification_status === 'needs_revision', 409, 'Hanya kandidat yang diminta revisi yang dapat dikirim ulang.');
        abort_unless($this->latestRevision($candidate)->is($candidate), 409, 'Hanya versi terbaru yang dapat dikirim ulang.');

        return view('operational-dashboard.evacuation-candidates.create', [
            'districts' => $this->districtCatalog($districtMap),
            'submissionToken' => (string) Str::uuid(),
            'revisionCandidate' => $candidate,
            'manualSubmission' => data_get($candidate->normalized_payload, 'manual_submission', []),
        ]);
    }

    public function proposalResubmissionForm(int $candidate, IrbiDistrictMapService $districtMap, EvacuationPostProposalService $proposalService): View
    {
        $this->ensureManualSubmissionAvailable();
        $candidate = ExternalEvacuationRecord::query()->with('source')->findOrFail($candidate);
        abort_unless($this->isManualProposalCandidate($candidate), 404);
        $root = $this->revisionRoot($candidate);
        abort_if($root->submitted_by === null, 409, 'Pengaju awal proposal tidak tercatat. Resubmission ditahan.');
        abort_unless((string) $root->submitted_by === (string) request()->user()->getAuthIdentifier(), 403);
        abort_unless($candidate->verification_status === 'needs_revision', 409, 'Hanya proposal yang diminta revisi yang dapat dikirim ulang.');
        abort_unless($this->latestRevision($candidate)->is($candidate), 409, 'Hanya versi terbaru yang dapat dikirim ulang.');
        abort_unless($candidate->revision_group_key !== null && $candidate->revision_number !== null, 409, 'Informasi versi proposal tidak tersedia.');

        $post = $candidate->proposalTargetEvacuationPost()->with('metadata')->firstOrFail();
        $payload = $candidate->normalized_payload;
        $proposed = data_get($payload, 'proposed_payload', []);
        $metadata = $post->metadata;

        return view('operational-dashboard.evacuation-posts.form', [
            'post' => $post,
            'categoryColumnAvailable' => Schema::hasColumn('evacuation_posts', 'category'),
            'metadataTableAvailable' => Schema::hasTable('evacuation_post_metadata'),
            'districts' => $this->districtCatalog($districtMap),
            'submissionToken' => (string) Str::uuid(),
            'fieldManifest' => $proposalService->fieldManifest(),
            'revisionCandidate' => $candidate,
            'revisionInstructions' => $candidate->reviews()->where('decision', 'needs_revision')->latest('reviewed_at')->value('reason'),
            'proposalDefaults' => [
                ...data_get($proposed, 'post', []),
                'district_code' => $metadata?->district_code,
                'source_name' => $metadata?->source_name,
                'source_url' => $metadata?->source_url,
                'source_document' => $metadata?->source_document,
                'source_page' => $metadata?->source_page,
            ],
        ]);
    }

    public function proposalResubmit(Request $request, int $candidate, IrbiDistrictMapService $districtMap, AdministrativeLocationResolver $locationResolver, EvacuationPostProposalService $proposalService): RedirectResponse
    {
        $this->ensureManualSubmissionAvailable();
        $this->ensureMetadataTableAvailable();
        $candidate = ExternalEvacuationRecord::query()->with('source')->findOrFail($candidate);
        abort_unless($this->isManualProposalCandidate($candidate), 404);
        $root = $this->revisionRoot($candidate);
        abort_if($root->submitted_by === null, 409, 'Pengaju awal proposal tidak tercatat. Resubmission ditahan.');
        abort_unless((string) $root->submitted_by === (string) $request->user()->getAuthIdentifier(), 403);

        $catalog = $this->districtCatalog($districtMap);
        $validated = $request->validate($this->proposalRules($catalog));
        if (! Schema::hasColumn('evacuation_posts', 'category') && $request->exists('category')) {
            throw ValidationException::withMessages(['category' => 'Kategori belum tersedia pada struktur lokasi saat ini.']);
        }
        $this->ensureDistrictMatchesCoordinates($validated, $locationResolver);
        $manifest = $proposalService->fieldManifest();
        $proposed = $this->makeProposedPayload($validated, $catalog, $manifest, $proposalService);
        $proposedFingerprint = $proposalService->fingerprint($proposed);
        $recordKey = 'manual:proposal:revision:'.$validated['submission_token'];

        $newCandidate = DB::transaction(function () use ($candidate, $root, $request, $proposed, $proposedFingerprint, $recordKey, $manifest, $proposalService): ExternalEvacuationRecord {
            $sourceId = $candidate->external_data_source_id;
            $groupKey = $candidate->revision_group_key;
            abort_if($groupKey === null || $candidate->revision_number === null, 409, 'Informasi versi proposal tidak tersedia.');

            $lockedRoot = ExternalEvacuationRecord::query()
                ->where('external_data_source_id', $sourceId)
                ->where('revision_group_key', $groupKey)
                ->whereNull('revision_of_record_id')
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless($lockedRoot->is($root) && (int) $lockedRoot->revision_number === 1, 409, 'Akar rantai proposal tidak konsisten.');
            abort_unless((string) $lockedRoot->submitted_by === (string) $request->user()->getAuthIdentifier(), 403);

            $existing = ExternalEvacuationRecord::query()
                ->where('external_data_source_id', $sourceId)
                ->where('record_key', $recordKey)
                ->lockForUpdate()
                ->first();
            if ($existing !== null) {
                abort_unless(
                    (string) $existing->submitted_by === (string) $request->user()->getAuthIdentifier()
                        && (string) $existing->revision_of_record_id === (string) $candidate->getKey()
                        && (string) $existing->proposal_target_evacuation_post_id === (string) $lockedRoot->proposal_target_evacuation_post_id
                        && data_get($existing->normalized_payload, 'operation') === 'update_existing'
                        && hash_equals((string) data_get($existing->normalized_payload, 'proposed_fingerprint'), $proposedFingerprint),
                    409,
                    'Token resubmission proposal sudah digunakan untuk pengajuan yang berbeda.',
                );

                return $existing;
            }

            $latest = ExternalEvacuationRecord::query()
                ->where('external_data_source_id', $sourceId)
                ->where('revision_group_key', $groupKey)
                ->orderByDesc('revision_number')
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless($latest->is($candidate), 409, 'Hanya versi proposal terbaru yang dapat dikirim ulang.');
            abort_unless($latest->verification_status === 'needs_revision', 409, 'Proposal terbaru tidak sedang menunggu revisi.');
            abort_if((int) $latest->revision_number >= 65535, 409, 'Batas jumlah versi proposal sudah tercapai.');

            $group = ExternalEvacuationRecord::query()
                ->where('external_data_source_id', $sourceId)
                ->where('revision_group_key', $groupKey)
                ->lockForUpdate()
                ->orderBy('revision_number')
                ->get();
            abort_unless($group->first()?->is($lockedRoot), 409, 'Akar rantai proposal tidak konsisten.');
            $previousVersion = null;
            foreach ($group as $version) {
                abort_unless(
                    (string) $version->proposal_target_evacuation_post_id === (string) $lockedRoot->proposal_target_evacuation_post_id
                        && data_get($version->normalized_payload, 'operation') === 'update_existing'
                        && (string) data_get($version->normalized_payload, 'target_post_id') === (string) $lockedRoot->proposal_target_evacuation_post_id
                        && (int) $version->revision_number === ($previousVersion === null ? 1 : (int) $previousVersion->revision_number + 1)
                        && (string) $version->revision_of_record_id === ($previousVersion === null ? '' : (string) $previousVersion->getKey()),
                    409,
                    'Target dalam rantai proposal berubah atau tidak konsisten.',
                );
                $previousVersion = $version;
            }

            $targetId = $lockedRoot->proposal_target_evacuation_post_id;
            abort_if($targetId === null, 409, 'Target proposal tidak tersedia.');
            $post = EvacuationPost::query()->lockForUpdate()->findOrFail($targetId);
            abort_unless($post->externalRecords()->where('verification_status', 'verified')->exists(), 409, 'Provenance target tidak lagi terverifikasi.');
            $metadata = EvacuationPostMetadata::query()->where('evacuation_post_id', $post->getKey())->lockForUpdate()->first();
            $baseline = $proposalService->baselineSnapshot($post, $metadata);
            $nextNumber = (int) $latest->revision_number + 1;
            $payload = [
                'operation' => 'update_existing',
                'target_post_id' => $post->getKey(),
                'schema_manifest' => $manifest,
                'baseline_snapshot' => $baseline,
                'baseline_fingerprint' => $proposalService->fingerprint($baseline),
                'proposed_payload' => $proposed,
                'proposed_fingerprint' => $proposedFingerprint,
                'revision' => [
                    'parent_record_id' => $latest->getKey(),
                    'revision_group_key' => $groupKey,
                    'revision_number' => $nextNumber,
                ],
            ];
            $new = ExternalEvacuationRecord::query()->create([
                'external_data_source_id' => $sourceId,
                'record_key' => $recordKey,
                'name' => $proposed['post']['name'],
                'address' => $proposed['post']['address'],
                'description' => $proposed['post']['description'],
                'latitude' => $proposed['post']['latitude'],
                'longitude' => $proposed['post']['longitude'],
                'normalized_payload' => $payload,
                'verification_status' => 'pending_review',
            ]);
            $new->forceFill([
                'submitted_by' => $request->user()->getAuthIdentifier(),
                'revision_of_record_id' => $latest->getKey(),
                'revision_group_key' => $groupKey,
                'revision_number' => $nextNumber,
                'proposal_target_evacuation_post_id' => $targetId,
                'evacuation_post_id' => null,
            ])->save();

            return $new;
        });

        return redirect()->route('operational.evacuation-candidates.show', $newCandidate)
            ->with('success', 'Versi proposal baru tersimpan dengan baseline terbaru. Versi dan riwayat sebelumnya tetap dipertahankan.');
    }

    public function resubmit(Request $request, int $candidate, IrbiDistrictMapService $districtMap, AdministrativeLocationResolver $locationResolver): RedirectResponse
    {
        $this->ensureManualSubmissionAvailable();
        $candidate = ExternalEvacuationRecord::query()->with('source')->findOrFail($candidate);
        abort_unless($this->isManualCreateCandidate($candidate), 404);

        $root = $this->revisionRoot($candidate);
        abort_if($root->submitted_by === null, 409, 'Pengaju awal tidak tercatat. Kandidat lama perlu direkonsiliasi sebelum dapat diresubmit.');
        abort_if($candidate->revision_group_key === null || $candidate->revision_number === null, 409, 'Data versi kandidat lama tidak tersedia. Resubmission ditahan sampai data direkonsiliasi.');
        abort_unless((string) $root->submitted_by === (string) $request->user()->getAuthIdentifier(), 403);

        $catalog = $this->districtCatalog($districtMap);
        $validated = $request->validate($this->candidateRules($catalog));
        $validated['latitude'] = number_format((float) $validated['latitude'], 7, '.', '');
        $validated['longitude'] = number_format((float) $validated['longitude'], 7, '.', '');
        $this->ensureDistrictMatchesCoordinates($validated, $locationResolver);
        $manualSubmission = $this->manualSubmissionPayload($validated, $catalog);
        $recordKey = 'manual:revision:'.$validated['submission_token'];
        $revisionContext = [
            'revision_group_key' => $candidate->revision_group_key,
            'revision_of_record_id' => $candidate->getKey(),
        ];
        $fingerprint = hash('sha256', json_encode([
            'manual_submission' => $manualSubmission,
            'revision' => $revisionContext,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        $manualSubmission['submission_fingerprint'] = $fingerprint;

        try {
            $newCandidate = DB::transaction(function () use ($candidate, $root, $request, $validated, $manualSubmission, $recordKey, $fingerprint, $revisionContext): ExternalEvacuationRecord {
                $sourceId = $candidate->external_data_source_id;
                $lockedRoot = ExternalEvacuationRecord::query()
                    ->where('external_data_source_id', $sourceId)
                    ->where('revision_group_key', $revisionContext['revision_group_key'])
                    ->whereNull('revision_of_record_id')
                    ->lockForUpdate()
                    ->firstOrFail();
                abort_unless($lockedRoot->is($root) && (int) $lockedRoot->revision_number === 1, 409, 'Akar rantai revisi tidak konsisten.');
                abort_unless((string) $lockedRoot->submitted_by === (string) $request->user()->getAuthIdentifier(), 403);

                $existing = ExternalEvacuationRecord::query()
                    ->where('external_data_source_id', $sourceId)
                    ->where('record_key', $recordKey)
                    ->lockForUpdate()
                    ->first();

                if ($existing !== null) {
                    $storedFingerprint = data_get($existing->normalized_payload, 'manual_submission.submission_fingerprint');
                    if (! is_string($storedFingerprint) || ! hash_equals($storedFingerprint, $fingerprint)
                        || (string) $existing->revision_of_record_id !== (string) $candidate->getKey()
                        || (string) $existing->submitted_by !== (string) $request->user()->getAuthIdentifier()) {
                        throw ValidationException::withMessages([
                            'submission_token' => 'Token resubmission sudah digunakan untuk data berbeda. Form baru disiapkan untuk pengiriman ini.',
                        ]);
                    }

                    return $existing;
                }

                $latest = ExternalEvacuationRecord::query()
                    ->where('external_data_source_id', $sourceId)
                    ->where('revision_group_key', $revisionContext['revision_group_key'])
                    ->orderByDesc('revision_number')
                    ->lockForUpdate()
                    ->firstOrFail();

                abort_unless($latest->is($candidate), 409, 'Versi ini bukan versi terbaru dan tidak dapat dikirim ulang.');
                abort_unless($latest->verification_status === 'needs_revision', 409, 'Versi terbaru tidak sedang menunggu revisi.');
                $chainNode = $latest;
                while ($chainNode->revision_of_record_id !== null) {
                    $parent = ExternalEvacuationRecord::query()->findOrFail($chainNode->revision_of_record_id);
                    abort_unless(
                        (string) $parent->external_data_source_id === (string) $sourceId
                            && $parent->revision_group_key === $revisionContext['revision_group_key']
                            && (int) $parent->revision_number === (int) $chainNode->revision_number - 1,
                        409,
                        'Hubungan versi kandidat tidak konsisten.',
                    );
                    $chainNode = $parent;
                }
                abort_unless($chainNode->is($lockedRoot), 409, 'Akar rantai revisi tidak konsisten.');
                abort_if((int) $latest->revision_number >= 65535, 409, 'Batas jumlah versi revisi sudah tercapai.');

                $nextRevisionNumber = (int) $latest->revision_number + 1;
                $newCandidate = ExternalEvacuationRecord::query()->create([
                    'external_data_source_id' => $sourceId,
                    'record_key' => $recordKey,
                    'name' => $validated['name'],
                    'address' => $validated['address'],
                    'description' => $validated['description'] ?? null,
                    'latitude' => $validated['latitude'],
                    'longitude' => $validated['longitude'],
                    'import_location_code' => $manualSubmission['administrative_area']['district_code'],
                    'normalized_payload' => [
                        'manual_submission' => $manualSubmission,
                        'revision' => [
                            ...$revisionContext,
                            'revision_number' => $nextRevisionNumber,
                        ],
                    ],
                    'verification_status' => 'pending_review',
                ]);
                $newCandidate->forceFill([
                    'submitted_by' => $request->user()->getAuthIdentifier(),
                    'revision_group_key' => $revisionContext['revision_group_key'],
                    'revision_number' => $nextRevisionNumber,
                    'revision_of_record_id' => $candidate->getKey(),
                    'proposal_target_evacuation_post_id' => null,
                    'evacuation_post_id' => null,
                ])->save();

                return $newCandidate;
            });
        } catch (ValidationException $exception) {
            return redirect()->route('operational.evacuation-candidates.show', $candidate)->withErrors($exception->errors());
        }

        return redirect()->route('operational.evacuation-candidates.show', $newCandidate)
            ->with('success', 'Versi revisi baru tersimpan untuk ditinjau. Versi sebelumnya dan riwayat review tetap dipertahankan.');
    }

    public function edit(EvacuationPost $evacuationPost, IrbiDistrictMapService $districtMap, EvacuationPostProposalService $proposalService): View
    {
        $this->ensureManualSubmissionAvailable();
        abort_unless($evacuationPost->externalRecords()->where('verification_status', 'verified')->exists(), 409, 'Perubahan melalui proposal hanya tersedia untuk lokasi yang sudah memiliki provenance terverifikasi.');

        return view('operational-dashboard.evacuation-posts.form', [
            'post' => $evacuationPost->load('metadata'),
            'categoryColumnAvailable' => Schema::hasColumn('evacuation_posts', 'category'),
            'metadataTableAvailable' => Schema::hasTable('evacuation_post_metadata'),
            'districts' => $this->districtCatalog($districtMap),
            'submissionToken' => (string) Str::uuid(),
            'fieldManifest' => $proposalService->fieldManifest(),
        ]);
    }

    public function proposalStore(Request $request, EvacuationPost $evacuationPost, IrbiDistrictMapService $districtMap, AdministrativeLocationResolver $locationResolver, EvacuationPostProposalService $proposalService): RedirectResponse
    {
        $this->ensureManualSubmissionAvailable();
        $this->ensureMetadataTableAvailable();
        $catalog = $this->districtCatalog($districtMap);
        $rules = $this->proposalRules($catalog);
        $validated = $request->validate($rules);
        if (! Schema::hasColumn('evacuation_posts', 'category') && $request->exists('category')) {
            throw ValidationException::withMessages(['category' => 'Kategori belum tersedia pada struktur lokasi saat ini.']);
        }
        $this->ensureDistrictMatchesCoordinates($validated, $locationResolver);

        $manifest = $proposalService->fieldManifest();
        $district = $catalog[$validated['district_code']];
        $postValues = collect($validated)->only($manifest['post'])->all();
        $metadataValues = [
            'district_code' => $district['code'],
            'district_name' => $district['name'],
            'province_name' => $district['province'],
            'source_name' => $validated['source_name'],
            'source_url' => $validated['source_url'] ?? null,
            'source_document' => $validated['source_document'] ?? null,
            'source_page' => $validated['source_page'] ?? null,
        ];
        $proposedPayload = $proposalService->proposedPayload($manifest, $postValues, $metadataValues);
        $proposedFingerprint = $proposalService->fingerprint($proposedPayload);
        $recordKey = 'manual:proposal:'.$validated['submission_token'];

        $candidate = DB::transaction(function () use ($request, $evacuationPost, $proposalService, $manifest, $proposedPayload, $proposedFingerprint, $recordKey): ExternalEvacuationRecord {
            $post = EvacuationPost::query()->lockForUpdate()->findOrFail($evacuationPost->getKey());
            $source = ExternalDataSource::query()->firstOrCreate(
                ['slug' => ExternalDataSource::MANUAL_ADMIN_SLUG],
                [
                    'name' => 'Input Manual Admin SIGAP BENCANA',
                    'source_type' => 'manual',
                    'provider_name' => 'Admin SIGAP BENCANA',
                    'is_active' => true,
                ],
            );
            abort_unless($source->source_type === 'manual' && $source->is_active, 409, 'Sumber input manual tidak tersedia.');

            $existing = ExternalEvacuationRecord::query()
                ->where('external_data_source_id', $source->id)
                ->where('record_key', $recordKey)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                $stored = $existing->normalized_payload;
                abort_unless(
                    data_get($stored, 'operation') === 'update_existing'
                        && (string) data_get($stored, 'target_post_id') === (string) $post->getKey()
                        && is_string(data_get($stored, 'proposed_fingerprint'))
                        && hash_equals((string) data_get($stored, 'proposed_fingerprint'), $proposedFingerprint)
                        && (string) $existing->submitted_by === (string) $request->user()->getAuthIdentifier(),
                    409,
                    'Token proposal sudah digunakan untuk target atau perubahan yang berbeda.',
                );

                return $existing;
            }

            abort_unless($post->externalRecords()->where('verification_status', 'verified')->exists(), 409, 'Lokasi tidak lagi memiliki provenance terverifikasi.');

            $metadata = EvacuationPostMetadata::query()
                ->where('evacuation_post_id', $post->getKey())
                ->lockForUpdate()
                ->first();
            $baseline = $proposalService->baselineSnapshot($post, $metadata);
            $baselineFingerprint = $proposalService->fingerprint($baseline);
            $payload = [
                'operation' => 'update_existing',
                'target_post_id' => $post->getKey(),
                'schema_manifest' => $manifest,
                'baseline_snapshot' => $baseline,
                'baseline_fingerprint' => $baselineFingerprint,
                'proposed_payload' => $proposedPayload,
                'proposed_fingerprint' => $proposedFingerprint,
            ];

            $candidate = ExternalEvacuationRecord::query()->create([
                'external_data_source_id' => $source->id,
                'record_key' => $recordKey,
                'name' => $proposedPayload['post']['name'],
                'address' => $proposedPayload['post']['address'],
                'description' => $proposedPayload['post']['description'],
                'latitude' => $proposedPayload['post']['latitude'],
                'longitude' => $proposedPayload['post']['longitude'],
                'normalized_payload' => $payload,
                'verification_status' => 'pending_review',
            ]);
            $candidate->forceFill([
                'submitted_by' => $request->user()->getAuthIdentifier(),
                'revision_group_key' => (string) Str::uuid(),
                'revision_number' => 1,
                'revision_of_record_id' => null,
                'proposal_target_evacuation_post_id' => $post->getKey(),
                'evacuation_post_id' => null,
            ])->save();

            return $candidate;
        });

        $message = $candidate->verification_status === 'pending_review'
            ? 'Proposal perubahan tersimpan untuk ditinjau. Data operasional belum diubah.'
            : 'Proposal dengan token ini sudah tercatat dengan status '.str_replace('_', ' ', $candidate->verification_status).'.';

        return redirect()->route('operational.evacuation-candidates.show', $candidate)->with('success', $message);
    }

    public function updateOperationalStatus(Request $request, EvacuationPost $evacuationPost, EvacuationPostOperationalService $operations): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['active', 'available', 'almost_full', 'full', 'inactive'])],
            'reason' => ['required', 'string', 'min:3', 'max:2000'],
            'request_uuid' => ['required', 'uuid'],
        ]);

        $operations->changeStatus($evacuationPost, $request->user(), $validated['status'], $validated['reason'], 'web', $validated['request_uuid']);

        return redirect()->route('operational.evacuation-posts.index')->with('success', 'Status operasional lokasi berhasil diperbarui dan dicatat.');
    }

    public function updateOperationalOccupancy(Request $request, EvacuationPost $evacuationPost, EvacuationPostOperationalService $operations): RedirectResponse
    {
        $validated = $request->validate([
            'current_occupancy' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'reason' => ['required', 'string', 'min:3', 'max:2000'],
            'request_uuid' => ['required', 'uuid'],
        ]);

        $operations->updateOccupancy($evacuationPost, $request->user(), (int) $validated['current_occupancy'], $validated['reason'], 'web', $validated['request_uuid']);

        return redirect()->route('operational.evacuation-posts.index')->with('success', 'Jumlah penghuni berhasil diperbarui dan dicatat.');
    }

    public function operationalHistory(EvacuationPost $evacuationPost): View
    {
        abort_unless(Schema::hasTable('evacuation_post_operational_events'), 503, 'Riwayat audit operasional belum tersedia.');
        $events = $evacuationPost->operationalEvents()->with(['actor', 'sourceProposal'])->latest('occurred_at')->paginate(30);

        return view('operational-dashboard.evacuation-posts.history', compact('evacuationPost', 'events'));
    }

    public function update(Request $request, EvacuationPost $evacuationPost): RedirectResponse
    {
        abort(409, 'Perubahan data lokasi harus diajukan melalui proposal dan disetujui reviewer.');
    }

    /**
     * @param  array<string, array{code: string, name: string, province: string}>  $catalog
     * @return array<string, array<int, mixed>>
     */
    private function proposalRules(array $catalog): array
    {
        $rules = [
            'submission_token' => ['required', 'uuid'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'address' => ['required', 'string', 'max:2000'],
            'latitude' => ['required', 'numeric', 'between:-11,6.5'],
            'longitude' => ['required', 'numeric', 'between:94.5,141.5'],
            'district_code' => ['required', 'string', Rule::in(array_keys($catalog))],
            'source_name' => ['required', 'string', 'max:255'],
            'source_url' => ['nullable', 'required_without:source_document', 'url', 'max:2048'],
            'source_document' => ['nullable', 'required_without:source_url', 'string', 'max:255'],
            'source_page' => ['nullable', 'string', 'max:50'],
            'capacity' => ['nullable', 'integer', 'min:0', 'max:4294967295'],
            'facilities' => ['nullable', 'string', 'max:5000'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:20', 'regex:/^\\+?[0-9().\\s-]{3,20}$/'],
        ];

        if (Schema::hasColumn('evacuation_posts', 'category')) {
            $rules['category'] = ['nullable', 'string', 'max:100'];
        }

        foreach ([
            'operation', 'target_post_id', 'proposal_target_evacuation_post_id', 'evacuation_post_id',
            'verification_status', 'status', 'current_occupancy', 'submitted_by', 'reviewer_id',
            'reviewed_by', 'reviewed_at', 'revision_group_key', 'revision_number',
            'revision_of_record_id', 'external_data_source_id', 'record_key', 'normalized_payload',
            'import_file_checksum', 'operational_status',
        ] as $controlledField) {
            $rules[$controlledField] = ['prohibited'];
        }

        return $rules;
    }

    private function ensureMetadataTableAvailable(): void
    {
        if (! Schema::hasTable('evacuation_post_metadata')) {
            throw new HttpResponseException(response('Metadata sumber lokasi evakuasi belum tersedia. Jalankan migration additive yang sesuai.', 503));
        }
    }

    private function ensureManualSubmissionAvailable(): void
    {
        abort_unless($this->manualSubmissionAvailable(), 503, 'Fitur pengajuan lokasi belum tersedia karena tabel provenance belum lengkap.');
    }

    private function manualSubmissionAvailable(): bool
    {
        return Schema::hasTable('external_data_sources')
            && Schema::hasTable('external_evacuation_records')
            && Schema::hasTable('evacuation_post_reviews')
            && Schema::hasTable('evacuation_post_metadata');
    }

    /**
     * @param  array<string, array{code: string, name: string, province: string}>  $catalog
     * @return array<string, array<int, mixed>>
     */
    private function candidateRules(array $catalog): array
    {
        return [
            'submission_token' => ['required', 'uuid'],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:5000'],
            'address' => ['required', 'string', 'max:2000'],
            'latitude' => ['required', 'numeric', 'between:-11,6.5'],
            'longitude' => ['required', 'numeric', 'between:94.5,141.5'],
            'district_code' => ['required', 'string', Rule::in(array_keys($catalog))],
            'source_name' => ['required', 'string', 'max:255'],
            'source_url' => ['nullable', 'required_without:source_document', 'url', 'max:2048'],
            'source_document' => ['nullable', 'required_without:source_url', 'string', 'max:255'],
            'source_page' => ['nullable', 'string', 'max:50'],
            'capacity' => ['nullable', 'integer', 'min:0', 'max:4294967295'],
            'facilities' => ['nullable', 'string', 'max:5000'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:20', 'regex:/^\\+?[0-9().\\s-]{3,20}$/'],
            'status' => ['prohibited'],
            'verification_status' => ['prohibited'],
            'reviewed_by' => ['prohibited'],
            'reviewer_id' => ['prohibited'],
            'reviewed_at' => ['prohibited'],
            'evacuation_post_id' => ['prohibited'],
            'external_data_source_id' => ['prohibited'],
            'external_record_id' => ['prohibited'],
            'record_key' => ['prohibited'],
            'normalized_payload' => ['prohibited'],
            'import_file_checksum' => ['prohibited'],
            'current_occupancy' => ['prohibited'],
            'operational_status' => ['prohibited'],
            'submitted_by' => ['prohibited'],
            'revision_group_key' => ['prohibited'],
            'revision_number' => ['prohibited'],
            'revision_of_record_id' => ['prohibited'],
            'proposal_target_evacuation_post_id' => ['prohibited'],
        ];
    }

    private function isManualCreateCandidate(ExternalEvacuationRecord $candidate): bool
    {
        return $candidate->source?->slug === ExternalDataSource::MANUAL_ADMIN_SLUG
            && $candidate->source?->source_type === 'manual'
            && data_get($candidate->normalized_payload, 'manual_submission.action') === 'create';
    }

    private function isManualProposalCandidate(ExternalEvacuationRecord $candidate): bool
    {
        return $candidate->source?->slug === ExternalDataSource::MANUAL_ADMIN_SLUG
            && $candidate->source?->source_type === 'manual'
            && data_get($candidate->normalized_payload, 'operation') === 'update_existing';
    }

    /** @param array<string, array{code: string, name: string, province: string}> $catalog
     * @param  array{post: list<string>, metadata: list<string>}  $manifest
     * @return array{post: array<string, mixed>, metadata: array<string, mixed>}
     */
    private function makeProposedPayload(array $validated, array $catalog, array $manifest, EvacuationPostProposalService $proposalService): array
    {
        $district = $catalog[$validated['district_code']];
        $postValues = collect($validated)->only($manifest['post'])->all();
        $metadataValues = [
            'district_code' => $district['code'],
            'district_name' => $district['name'],
            'province_name' => $district['province'],
            'source_name' => $validated['source_name'],
            'source_url' => $validated['source_url'] ?? null,
            'source_document' => $validated['source_document'] ?? null,
            'source_page' => $validated['source_page'] ?? null,
        ];

        return $proposalService->proposedPayload($manifest, $postValues, $metadataValues);
    }

    private function revisionRoot(ExternalEvacuationRecord $candidate): ExternalEvacuationRecord
    {
        $root = $candidate;
        $visited = [];
        while ($root->revision_of_record_id !== null) {
            abort_if(isset($visited[$root->getKey()]), 409, 'Rantai revisi memiliki siklus.');
            $visited[$root->getKey()] = true;
            $root = ExternalEvacuationRecord::query()->findOrFail($root->revision_of_record_id);
        }

        return $root;
    }

    private function latestRevision(ExternalEvacuationRecord $candidate): ExternalEvacuationRecord
    {
        return ExternalEvacuationRecord::query()
            ->where('external_data_source_id', $candidate->external_data_source_id)
            ->where('revision_group_key', $candidate->revision_group_key)
            ->orderByDesc('revision_number')
            ->firstOrFail();
    }

    /** @param array<string, mixed> $validated
     * @param  array<string, array{code: string, name: string, province: string}>  $catalog
     * @return array<string, mixed>
     */
    private function manualSubmissionPayload(array $validated, array $catalog): array
    {
        $district = $catalog[$validated['district_code']];

        return [
            'action' => 'create',
            'location' => [
                'name' => $validated['name'],
                'address' => $validated['address'],
                'description' => $validated['description'] ?? null,
                'latitude' => $validated['latitude'],
                'longitude' => $validated['longitude'],
            ],
            'category' => $validated['category'] ?? null,
            'capacity' => isset($validated['capacity']) ? (int) $validated['capacity'] : null,
            'facilities' => $validated['facilities'] ?? null,
            'contact' => [
                'person' => $validated['contact_person'] ?? null,
                'phone' => $validated['contact_phone'] ?? null,
            ],
            'administrative_area' => [
                'district_code' => $district['code'],
                'district_name' => $district['name'],
                'province_name' => $district['province'],
            ],
            'evidence' => [
                'source_name' => $validated['source_name'],
                'source_url' => $validated['source_url'] ?? null,
                'source_document' => $validated['source_document'] ?? null,
                'source_page' => $validated['source_page'] ?? null,
            ],
        ];
    }

    /** @return array<string, array{code: string, name: string, province: string}> */
    private function districtCatalog(IrbiDistrictMapService $districtMap): array
    {
        $catalog = [];
        foreach ($districtMap->featureCollection(2025)['features'] ?? [] as $feature) {
            $properties = $feature['properties'] ?? [];
            $code = trim((string) ($properties['district_code'] ?? ''));
            $name = trim((string) ($properties['district_name'] ?? ''));
            $province = trim((string) ($properties['province_name'] ?? ''));
            if ($code !== '' && $name !== '' && $province !== '') {
                $catalog[$code] = ['code' => $code, 'name' => $name, 'province' => $province];
            }
        }

        return $catalog;
    }

    /** @param array<string, mixed> $validated */
    private function ensureDistrictMatchesCoordinates(array $validated, AdministrativeLocationResolver $locationResolver): void
    {
        $area = $locationResolver->resolve((float) $validated['latitude'], (float) $validated['longitude'], 2025);
        $resolvedCode = data_get($area, 'district.code');

        if (($area['status'] ?? null) !== 'matched' || $resolvedCode !== $validated['district_code']) {
            throw ValidationException::withMessages([
                'district_code' => 'Kabupaten/kota yang dipilih tidak sesuai dengan koordinat pada peta batas administrasi.',
            ]);
        }
    }
}
