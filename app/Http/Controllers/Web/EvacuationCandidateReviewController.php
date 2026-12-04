<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\EvacuationPost;
use App\Models\EvacuationPostMetadata;
use App\Models\EvacuationPostReview;
use App\Models\ExternalDataSource;
use App\Models\ExternalEvacuationRecord;
use App\Services\AdministrativeLocationResolver;
use App\Services\EvacuationPostOperationalService;
use App\Services\EvacuationPostProposalService;
use App\Services\PadangTeaCsvCandidateImporter;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EvacuationCandidateReviewController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $this->ensureFoundationTablesAvailable();

        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['pending_review', 'verified', 'rejected', 'needs_revision'])],
            'search' => ['nullable', 'string', 'max:120'],
            'source' => ['nullable', 'string', 'max:100'],
        ]);

        $defaultSource = $request->expectsJson() ? null : PadangTeaCsvCandidateImporter::SOURCE_SLUG;
        $sourceFilter = $filters['source'] ?? $defaultSource;
        $showAllSources = $sourceFilter === 'all';

        $candidates = ExternalEvacuationRecord::query()
            ->with(['source', 'evacuationPost', 'reviewer'])
            ->withCount(['reviews', 'revisions'])
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('verification_status', $status))
            ->when(! $showAllSources && $sourceFilter !== null, fn ($query) => $query->whereHas(
                'source',
                fn ($sourceQuery) => $sourceQuery->where('slug', $sourceFilter),
            ))
            ->when($filters['search'] ?? null, function ($query, $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('address', 'like', '%'.$search.'%')
                        ->orWhereHas('source', fn ($source) => $source->where('name', 'like', '%'.$search.'%'));
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        if ($request->expectsJson()) {
            return response()->json($candidates->through(fn (ExternalEvacuationRecord $record): array => [
                'id' => $record->getKey(), 'name' => $record->name, 'address' => $record->address,
                'verification_status' => $record->verification_status, 'source' => $record->source?->name,
                'source_slug' => $record->source?->slug, 'revision_group_key' => $record->revision_group_key,
                'revision_number' => $record->revision_number, 'revision_of_record_id' => $record->revision_of_record_id,
                'submitted_at' => $record->created_at?->toISOString(), 'reviews_count' => $record->reviews_count,
                'revisions_count' => $record->revisions_count,
            ]));
        }

        return view('operational-dashboard.evacuation-candidates.index', [
            'candidates' => $candidates,
            'filters' => $filters,
            'sourceFilter' => $sourceFilter,
            'sources' => ExternalDataSource::query()->orderBy('name')->get(['slug', 'name']),
        ]);
    }

    public function show(Request $request, int $candidate): View|JsonResponse
    {
        $this->ensureFoundationTablesAvailable();
        $candidate = ExternalEvacuationRecord::query()->findOrFail($candidate);
        $candidate->load(['source', 'evacuationPost', 'reviewer', 'submittedBy', 'revisionOf.submittedBy', 'reviews.reviewer']);
        $manualSubmission = data_get($candidate->normalized_payload, 'manual_submission');
        $padangPlanningImport = $candidate->source?->slug === 'padang-tea-planning-csv'
            && data_get($candidate->normalized_payload, 'record_type') === 'padang_tea_planning_candidate';
        $planningImportPayload = $padangPlanningImport ? $candidate->normalized_payload : [];
        $isProposalUpdate = $this->isManualProposalUpdate($candidate);
        $isManualCreate = $candidate->source?->slug === ExternalDataSource::MANUAL_ADMIN_SLUG
            && $candidate->source?->source_type === 'manual'
            && data_get($manualSubmission, 'action') === 'create';
        $revisionVersions = collect([$candidate]);
        $isLatestVersion = true;
        $padangChainIssue = null;
        $approvalBlockedReason = null;
        $coordinateFingerprint = $this->padangCsvCoordinateFingerprint($candidate);
        $canVerifyCoordinates = false;

        if (($isManualCreate || $isProposalUpdate || $padangPlanningImport) && $candidate->revision_group_key !== null) {
            $revisionVersions = ExternalEvacuationRecord::query()
                ->where('external_data_source_id', $candidate->external_data_source_id)
                ->where('revision_group_key', $candidate->revision_group_key)
                ->with(['submittedBy', 'revisionOf', 'reviews.reviewer'])
                ->orderBy('revision_number')
                ->get();
            $isLatestVersion = $revisionVersions->last()?->is($candidate) ?? false;
        }

        if ($padangPlanningImport) {
            $padangChainIssue = $this->padangCsvRevisionChainIssue($revisionVersions, $candidate);
            $approvalBlockedReason = $this->padangCsvApprovalBlockedReason($candidate);
            $canVerifyCoordinates = $padangChainIssue === null
                && $isLatestVersion
                && $candidate->verification_status === 'pending_review'
                && data_get($planningImportPayload, 'coordinate_candidate.review_status') === 'needs_manual_review'
                && $coordinateFingerprint !== null
                && $candidate->latitude >= -11 && $candidate->latitude <= 6.5
                && $candidate->longitude >= 94.5 && $candidate->longitude <= 141.5;
        }

        $isManualLegacy = $isManualCreate && ($candidate->submitted_by === null || $candidate->revision_group_key === null || $candidate->revision_number === null);
        $canApprove = in_array($candidate->verification_status, ['pending_review', 'needs_revision'], true);
        if ($isManualCreate) {
            $canApprove = $canApprove
                && $isLatestVersion
                && ! $isManualLegacy
                && $candidate->verification_status === 'pending_review'
                && (string) $candidate->submitted_by !== (string) $request->user()->getAuthIdentifier();
        }
        if ($isProposalUpdate) {
            $canApprove = $candidate->verification_status === 'pending_review'
                && $isLatestVersion
                && $candidate->submitted_by !== null
                && (string) $candidate->submitted_by !== (string) $request->user()->getAuthIdentifier()
                && $candidate->proposal_target_evacuation_post_id !== null;
        }
        if ($padangPlanningImport) {
            $canApprove = $padangChainIssue === null
                && $isLatestVersion
                && $candidate->verification_status === 'pending_review'
                && $approvalBlockedReason === null;
        }
        $canDecide = in_array($candidate->verification_status, ['pending_review', 'needs_revision'], true)
            && (! $isManualCreate || $isLatestVersion);
        if ($isProposalUpdate) {
            $canDecide = $candidate->verification_status === 'pending_review'
                && $isLatestVersion
                && (string) $candidate->submitted_by !== (string) $request->user()->getAuthIdentifier();
        }
        if ($padangPlanningImport) {
            $canDecide = $padangChainIssue === null
                && $isLatestVersion
                && $candidate->verification_status === 'pending_review';
        }
        $root = $candidate;
        while ($root->revision_of_record_id !== null) {
            $root = ExternalEvacuationRecord::query()->findOrFail($root->revision_of_record_id);
        }
        $canResubmitManualCreate = $isManualCreate
            && $isLatestVersion
            && $candidate->verification_status === 'needs_revision'
            && $candidate->revision_group_key !== null
            && $candidate->revision_number !== null
            && $root->submitted_by !== null
            && (string) $root->submitted_by === (string) $request->user()->getAuthIdentifier();
        $proposalRoot = $isProposalUpdate ? $this->proposalRoot($candidate) : null;
        $canResubmitProposal = $isProposalUpdate
            && $isLatestVersion
            && $candidate->verification_status === 'needs_revision'
            && $candidate->revision_group_key !== null
            && $candidate->revision_number !== null
            && $candidate->proposal_target_evacuation_post_id !== null
            && $proposalRoot?->submitted_by !== null
            && (string) $proposalRoot?->submitted_by === (string) $request->user()->getAuthIdentifier();
        $canResubmit = $canResubmitManualCreate || $canResubmitProposal;

        $similarCandidates = ExternalEvacuationRecord::query()
            ->where('id', '<>', $candidate->getKey())
            ->where(function ($query) use ($candidate): void {
                $query->whereRaw('LOWER(name) = ?', [mb_strtolower($candidate->name)]);
                if ($candidate->latitude !== null && $candidate->longitude !== null) {
                    $query->orWhere(function ($query) use ($candidate): void {
                        $query->whereBetween('latitude', [(float) $candidate->latitude - 0.001, (float) $candidate->latitude + 0.001])
                            ->whereBetween('longitude', [(float) $candidate->longitude - 0.001, (float) $candidate->longitude + 0.001]);
                    });
                }
            })
            ->limit(8)
            ->get(['id', 'name', 'latitude', 'longitude', 'verification_status', 'evacuation_post_id']);

        $posts = EvacuationPost::query()->orderBy('name')->get(['id', 'name', 'address', 'latitude', 'longitude', 'status']);
        $proposalTarget = $isProposalUpdate ? $candidate->proposalTargetEvacuationPost()->with('metadata')->first() : null;
        $proposalPayload = $isProposalUpdate ? $candidate->normalized_payload : null;
        $proposalChangedFields = [];
        if ($isProposalUpdate && is_array($proposalPayload)) {
            $proposalChangedFields = app(EvacuationPostProposalService::class)->changedFields(
                data_get($proposalPayload, 'schema_manifest', []),
                data_get($proposalPayload, 'baseline_snapshot', []),
                data_get($proposalPayload, 'proposed_payload', []),
            );
        }

        if ($request->expectsJson()) {
            $latestVersion = $revisionVersions->last();
            $reviews = $candidate->reviews->map(fn (EvacuationPostReview $review): array => [
                'id' => $review->getKey(), 'decision' => $review->decision, 'reason' => $review->reason,
                'reviewer' => $review->reviewer?->name, 'reviewed_at' => $review->reviewed_at?->toISOString(),
                'changes_snapshot' => $review->changes_snapshot,
            ])->values();
            $blockedReason = $approvalBlockedReason
                ?? ($padangChainIssue !== null ? 'Rantai revisi CSV tidak konsisten.' : null)
                ?? (! $isLatestVersion ? 'Versi ini sudah digantikan oleh revisi yang lebih baru.' : null)
                ?? ($padangPlanningImport && ! $canVerifyCoordinates && data_get($planningImportPayload, 'coordinate_candidate.review_status') !== 'verified'
                    ? 'Koordinat belum diverifikasi dengan bukti.' : null);

            return response()->json(['data' => [
                'id' => $candidate->getKey(), 'name' => $candidate->name, 'address' => $candidate->address,
                'description' => $candidate->description, 'latitude' => $candidate->latitude === null ? null : (float) $candidate->latitude,
                'longitude' => $candidate->longitude === null ? null : (float) $candidate->longitude,
                'verification_status' => $candidate->verification_status, 'source' => $candidate->source?->name,
                'source_slug' => $candidate->source?->slug, 'external_record_id' => $candidate->external_record_id,
                'import_file_checksum' => $candidate->import_file_checksum, 'import_location_code' => $candidate->import_location_code,
                'revision_group_key' => $candidate->revision_group_key, 'revision_number' => $candidate->revision_number,
                'revision_of_record_id' => $candidate->revision_of_record_id, 'submitted_by' => $candidate->submittedBy?->name,
                'proposal_target_evacuation_post_id' => $candidate->proposal_target_evacuation_post_id,
                'provenance' => $this->safeProvenance($candidate), 'reviews' => $reviews,
                'revisions' => $revisionVersions->map(fn (ExternalEvacuationRecord $version): array => [
                    'id' => $version->getKey(), 'revision_number' => $version->revision_number,
                    'revision_of_record_id' => $version->revision_of_record_id,
                    'verification_status' => $version->verification_status,
                    'submitted_at' => $version->created_at?->toISOString(),
                    'is_latest' => $latestVersion?->is($version) ?? true,
                    'reviews' => $version->reviews->map(fn (EvacuationPostReview $review): array => [
                        'decision' => $review->decision,
                        'reason' => $review->reason,
                        'reviewer' => $review->reviewer?->name,
                        'reviewed_at' => $review->reviewed_at?->toISOString(),
                    ])->values(),
                ])->values(),
                'coordinate_review_status' => data_get($candidate->normalized_payload, 'coordinate_candidate.review_status'),
                'coordinate_fingerprint' => $coordinateFingerprint,
                'can_verify_coordinates' => $canVerifyCoordinates,
                'can_approve' => $canApprove, 'can_decide' => $canDecide,
                'approval_blocked_reason' => $canApprove ? null : ($blockedReason ?? 'Kandidat tidak memenuhi persyaratan keputusan.'),
                'can_resubmit' => $canResubmit,
                'approval_targets' => $padangPlanningImport ? ['new'] : ($isManualCreate ? ['new'] : ['existing', 'new']),
                'created_at' => $candidate->created_at?->toISOString(),
            ]]);
        }

        return view('operational-dashboard.evacuation-candidates.show', compact(
            'candidate', 'similarCandidates', 'posts', 'manualSubmission', 'isManualCreate',
            'revisionVersions', 'isLatestVersion', 'isManualLegacy', 'canApprove', 'canDecide', 'canResubmit',
            'isProposalUpdate', 'proposalTarget', 'proposalPayload', 'proposalChangedFields',
            'padangPlanningImport', 'planningImportPayload',
            'padangChainIssue', 'approvalBlockedReason', 'canVerifyCoordinates', 'coordinateFingerprint',
        ));
    }

    public function verifyCoordinates(Request $request, int $candidate): RedirectResponse|JsonResponse
    {
        $this->ensureFoundationTablesAvailable();
        $validated = $request->validate([
            'evidence_reference' => ['required', 'string', 'min:6', 'max:2000'],
            'confirm_coordinates' => ['accepted'],
            'coordinate_fingerprint' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/i'],
        ]);

        DB::transaction(function () use ($candidate, $validated, $request): void {
            $locked = $this->lockPadangCsvHead($candidate);
            abort_unless($locked->verification_status === 'pending_review', 409, 'Hanya head kandidat CSV yang menunggu review dapat diverifikasi.');
            abort_unless(
                data_get($locked->normalized_payload, 'coordinate_candidate.review_status') === 'needs_manual_review',
                409,
                'Koordinat kandidat tidak berada pada status yang dapat diverifikasi ulang.',
            );

            $fingerprint = $this->padangCsvCoordinateFingerprint($locked);
            abort_if($fingerprint === null, 409, 'Koordinat kandidat tidak tersedia atau tidak valid.');
            abort_unless(hash_equals($fingerprint, strtolower($validated['coordinate_fingerprint'])), 409, 'Koordinat berubah sejak halaman dibuka. Muat ulang kandidat sebelum melakukan verifikasi.');
            abort_if($locked->latitude < -11 || $locked->latitude > 6.5 || $locked->longitude < 94.5 || $locked->longitude > 141.5, 409, 'Koordinat kandidat berada di luar cakupan Indonesia.');

            $reviewedAt = now();
            $latitude = number_format((float) $locked->latitude, 7, '.', '');
            $longitude = number_format((float) $locked->longitude, 7, '.', '');
            $review = $locked->reviews()->create([
                'reviewer_id' => $request->user()->getAuthIdentifier(),
                'decision' => EvacuationPostReview::DECISION_COORDINATES_VERIFIED,
                'reason' => $validated['evidence_reference'],
                'changes_snapshot' => [
                    'verification_type' => 'coordinate_evidence_check',
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'coordinates_sha256' => $fingerprint,
                    'evidence_reference' => $validated['evidence_reference'],
                    'coordinate_method' => data_get($locked->normalized_payload, 'coordinate_candidate.method'),
                    'result' => 'verified_without_coordinate_change',
                ],
                'reviewed_at' => $reviewedAt,
            ]);

            $payload = $locked->normalized_payload ?? [];
            data_set($payload, 'coordinate_candidate.review_status', 'verified');
            data_set($payload, 'coordinate_candidate.verification_review_id', $review->getKey());
            data_set($payload, 'coordinate_candidate.verified_coordinates_sha256', $fingerprint);
            $locked->forceFill(['normalized_payload' => $payload])->save();
        });

        return $this->successResponse($request, $candidate, 'Pemeriksaan koordinat dan bukti tercatat. Kandidat tetap menunggu persetujuan terpisah.');
    }

    public function approve(Request $request, int $candidate, AdministrativeLocationResolver $locationResolver): RedirectResponse|JsonResponse
    {
        $this->ensureFoundationTablesAvailable();

        $candidate = ExternalEvacuationRecord::query()->findOrFail($candidate);
        $candidate->loadMissing('source');
        $isPadangPlanningImport = $this->isPadangPlanningImport($candidate);
        if ($this->isManualProposalUpdate($candidate)) {
            $request->validate(['target' => ['prohibited'], 'evacuation_post_id' => ['prohibited']]);

            return $this->approveProposal($request, $candidate, app(EvacuationPostProposalService::class));
        }
        $manualSubmission = data_get($candidate->normalized_payload, 'manual_submission');
        $isManualCreate = $candidate->source?->slug === ExternalDataSource::MANUAL_ADMIN_SLUG
            && $candidate->source?->source_type === 'manual'
            && data_get($manualSubmission, 'action') === 'create';
        $validated = $request->validate([
            'target' => ['required', Rule::in($isManualCreate ? ['new'] : ['existing', 'new'])],
            'evacuation_post_id' => $isManualCreate
                ? ['prohibited']
                : ['nullable', 'required_if:target,existing', 'exclude_unless:target,existing', 'integer', 'exists:evacuation_posts,id'],
        ]);

        if (! in_array($candidate->verification_status, ['pending_review', 'needs_revision'], true)) {
            abort(409, 'Kandidat yang sudah diputuskan tidak dapat disetujui ulang.');
        }

        if ($validated['target'] === 'new' && blank($candidate->address)) {
            abort(422, 'Alamat kandidat wajib tersedia untuk membuat lokasi baru.');
        }

        if ($isManualCreate && ! Schema::hasTable('evacuation_post_metadata')) {
            abort(503, 'Metadata sumber dan wilayah belum tersedia. Kandidat tetap menunggu review.');
        }

        if ($candidate->latitude === null || $candidate->longitude === null
            || $candidate->latitude < -11 || $candidate->latitude > 6.5
            || $candidate->longitude < 94.5 || $candidate->longitude > 141.5) {
            abort(422, 'Koordinat kandidat tidak valid dalam cakupan Indonesia.');
        }

        $area = $locationResolver->resolve((float) $candidate->latitude, (float) $candidate->longitude, 2025);
        if (($area['status'] ?? null) !== 'matched') {
            abort(422, 'Koordinat kandidat belum dapat dipastikan berada pada wilayah administratif.');
        }

        if ($isManualCreate) {
            $submittedDistrictCode = data_get($manualSubmission, 'administrative_area.district_code');
            if (! is_string($submittedDistrictCode) || $submittedDistrictCode === ''
                || data_get($area, 'district.code') !== $submittedDistrictCode
                || mb_strtolower(trim((string) data_get($area, 'district.name'))) !== mb_strtolower(trim((string) data_get($manualSubmission, 'administrative_area.district_name')))
                || mb_strtolower(trim((string) data_get($area, 'province.name'))) !== mb_strtolower(trim((string) data_get($manualSubmission, 'administrative_area.province_name')))
                || blank(data_get($manualSubmission, 'evidence.source_name'))
                || (blank(data_get($manualSubmission, 'evidence.source_url')) && blank(data_get($manualSubmission, 'evidence.source_document')))) {
                abort(422, 'Bukti sumber atau kecocokan wilayah kandidat manual tidak valid.');
            }
        }

        DB::transaction(function () use ($candidate, $validated, $request, $area, $isManualCreate, $isPadangPlanningImport): void {
            $locked = null;
            if ($isPadangPlanningImport) {
                $locked = $this->lockPadangCsvHead($candidate->getKey());
                abort_unless($locked->verification_status === 'pending_review', 409, 'Hanya head kandidat CSV yang masih menunggu persetujuan dapat diproses.');
                $coordinateIssue = $this->padangCsvApprovalBlockedReason($locked);
                abort_if($coordinateIssue !== null, 409, $coordinateIssue);
                abort_unless(
                    (string) $locked->latitude === (string) $candidate->latitude
                        && (string) $locked->longitude === (string) $candidate->longitude,
                    409,
                    'Koordinat kandidat berubah sejak pemeriksaan awal. Muat ulang dan verifikasi ulang.',
                );
            }
            if ($isManualCreate && $candidate->revision_group_key !== null) {
                $lockedRoot = ExternalEvacuationRecord::query()
                    ->where('external_data_source_id', $candidate->external_data_source_id)
                    ->where('revision_group_key', $candidate->revision_group_key)
                    ->whereNull('revision_of_record_id')
                    ->lockForUpdate()
                    ->firstOrFail();
                abort_unless((int) $lockedRoot->revision_number === 1, 409, 'Akar rantai revisi tidak konsisten.');
            }

            $locked ??= ExternalEvacuationRecord::query()->lockForUpdate()->findOrFail($candidate->id);
            abort_unless(in_array($locked->verification_status, ['pending_review', 'needs_revision'], true), 409, 'Kandidat sudah memiliki keputusan final.');
            $locked->loadMissing('source');
            $lockedManualSubmission = data_get($locked->normalized_payload, 'manual_submission');
            $lockedIsManualCreate = $locked->source?->slug === ExternalDataSource::MANUAL_ADMIN_SLUG
                && $locked->source?->source_type === 'manual'
                && data_get($lockedManualSubmission, 'action') === 'create';
            if ($lockedIsManualCreate) {
                $this->assertManualApprovalAllowed($locked, (int) $request->user()->getAuthIdentifier());
            }
            abort_if($locked->evacuation_post_id !== null && $validated['target'] === 'new', 409, 'Kandidat sudah tertaut ke lokasi operasional.');

            if ($validated['target'] === 'existing') {
                $post = EvacuationPost::query()->lockForUpdate()->findOrFail($validated['evacuation_post_id']);
                abort_if($locked->evacuation_post_id !== null && $locked->evacuation_post_id !== $post->id, 409, 'Kandidat sudah tertaut ke lokasi lain.');
                $postChanges = [];
            } else {
                $postAttributes = [
                    'name' => $locked->name,
                    'description' => $locked->description,
                    'address' => $locked->address,
                    'latitude' => $locked->latitude,
                    'longitude' => $locked->longitude,
                    'current_occupancy' => 0,
                    'status' => 'inactive',
                ];

                if ($lockedIsManualCreate) {
                    $postAttributes = array_merge($postAttributes, [
                        'capacity' => data_get($lockedManualSubmission, 'capacity'),
                        'facilities' => data_get($lockedManualSubmission, 'facilities'),
                        'contact_person' => data_get($lockedManualSubmission, 'contact.person'),
                        'contact_phone' => data_get($lockedManualSubmission, 'contact.phone'),
                    ]);
                    if (Schema::hasColumn('evacuation_posts', 'category')) {
                        $postAttributes['category'] = data_get($lockedManualSubmission, 'category');
                    }
                }

                $post = EvacuationPost::query()->create($postAttributes);
                if ($lockedIsManualCreate) {
                    EvacuationPostMetadata::query()->create([
                        'evacuation_post_id' => $post->id,
                        'district_code' => data_get($lockedManualSubmission, 'administrative_area.district_code'),
                        'district_name' => data_get($lockedManualSubmission, 'administrative_area.district_name'),
                        'province_name' => data_get($lockedManualSubmission, 'administrative_area.province_name'),
                        'source_name' => data_get($lockedManualSubmission, 'evidence.source_name'),
                        'source_url' => data_get($lockedManualSubmission, 'evidence.source_url'),
                        'source_document' => data_get($lockedManualSubmission, 'evidence.source_document'),
                        'source_page' => data_get($lockedManualSubmission, 'evidence.source_page'),
                    ]);
                }
                $postChanges = $post->only(['name', 'description', 'address', 'latitude', 'longitude', 'status']);
            }

            $reviewedAt = now();
            $locked->forceFill([
                'evacuation_post_id' => $post->id,
                'verification_status' => 'verified',
                'reviewed_at' => $reviewedAt,
                'reviewed_by' => $request->user()->id,
            ])->save();

            $locked->reviews()->create([
                'reviewer_id' => $request->user()->id,
                'decision' => EvacuationPostReview::DECISION_APPROVED,
                'reason' => null,
                'changes_snapshot' => ['target' => $validated['target'], 'post_id' => $post->id, 'post_changes' => $postChanges, 'administrative_area' => $area, 'manual_evidence' => $lockedIsManualCreate ? data_get($lockedManualSubmission, 'evidence') : null],
                'reviewed_at' => $reviewedAt,
            ]);
        });

        return $this->successResponse($request, $candidate, 'Kandidat disetujui. Lokasi dibuat dengan status nonaktif; aktifkan statusnya di Kelola Tempat Evakuasi agar tampil untuk masyarakat.');
    }

    public function decide(Request $request, int $candidate): RedirectResponse|JsonResponse
    {
        $this->ensureFoundationTablesAvailable();

        $candidate = ExternalEvacuationRecord::query()->findOrFail($candidate);
        $candidate->loadMissing('source');
        $isProposalUpdate = $this->isManualProposalUpdate($candidate);
        $validated = $request->validate([
            'decision' => ['required', Rule::in([
                EvacuationPostReview::DECISION_REJECTED,
                EvacuationPostReview::DECISION_NEEDS_REVISION,
            ])],
            'reason' => ['required', 'string', 'min:3', 'max:2000'],
        ]);

        if ($this->isPadangPlanningImport($candidate)) {
            DB::transaction(function () use ($candidate, $validated, $request): void {
                $locked = $this->lockPadangCsvHead($candidate->getKey());
                abort_unless($locked->verification_status === 'pending_review', 409, 'Hanya head CSV yang masih menunggu review dapat menerima keputusan baru.');

                $status = $validated['decision'] === EvacuationPostReview::DECISION_REJECTED ? 'rejected' : 'needs_revision';
                $reviewedAt = now();
                $locked->forceFill([
                    'verification_status' => $status,
                    'reviewed_at' => $reviewedAt,
                    'reviewed_by' => $request->user()->getAuthIdentifier(),
                ])->save();
                $locked->reviews()->create([
                    'reviewer_id' => $request->user()->getAuthIdentifier(),
                    'decision' => $validated['decision'],
                    'reason' => $validated['reason'],
                    'reviewed_at' => $reviewedAt,
                    'changes_snapshot' => [
                        'source_slug' => 'padang-tea-planning-csv',
                        'revision_group_key' => $locked->revision_group_key,
                        'revision_number' => $locked->revision_number,
                        'coordinate_review_status' => data_get($locked->normalized_payload, 'coordinate_candidate.review_status'),
                    ],
                ]);
            });

            return $this->successResponse($request, $candidate, 'Keputusan review kandidat CSV berhasil dicatat. Identitas importer tetap dicatat sebagai proses sistem.');
        }

        DB::transaction(function () use ($candidate, $validated, $request): void {
            $locked = ExternalEvacuationRecord::query()->lockForUpdate()->findOrFail($candidate->id);
            abort_unless(in_array($locked->verification_status, ['pending_review', 'needs_revision'], true), 409, 'Kandidat yang sudah disetujui atau ditolak tidak dapat diputuskan ulang.');
            $locked->loadMissing('source');
            if ($this->isManualProposalUpdate($locked)) {
                abort_unless($locked->revision_group_key !== null && $locked->revision_number !== null, 409, 'Informasi versi proposal tidak tersedia.');
                $root = $this->proposalRoot($locked, true);
                $latest = ExternalEvacuationRecord::query()
                    ->where('external_data_source_id', $locked->external_data_source_id)
                    ->where('revision_group_key', $locked->revision_group_key)
                    ->orderByDesc('revision_number')
                    ->lockForUpdate()
                    ->firstOrFail();
                abort_unless($latest->is($locked), 409, 'Versi lama tidak dapat menerima keputusan setelah revisi baru dibuat.');
                abort_unless($root->is($this->proposalRoot($locked)), 409, 'Rantai revisi proposal tidak konsisten.');
                abort_unless($locked->verification_status === 'pending_review', 409, 'Proposal sudah tidak menunggu keputusan reviewer.');
                $this->assertProposalTargetChain($locked);
            }
            if ($this->isManualCreate($locked) && $locked->revision_group_key !== null) {
                abort_unless($this->isLatestManualRevision($locked), 409, 'Versi lama tidak dapat menerima keputusan baru setelah versi berikutnya dibuat.');
            }
            $status = $validated['decision'] === EvacuationPostReview::DECISION_REJECTED ? 'rejected' : 'needs_revision';
            $reviewedAt = now();
            $locked->forceFill(['verification_status' => $status, 'reviewed_at' => $reviewedAt, 'reviewed_by' => $request->user()->id])->save();
            $locked->reviews()->create([
                'reviewer_id' => $request->user()->id,
                'decision' => $validated['decision'],
                'reason' => $validated['reason'],
                'reviewed_at' => $reviewedAt,
            ]);
        });

        return $this->successResponse($request, $candidate, 'Keputusan review berhasil dicatat.');
    }

    private function successResponse(Request $request, int|ExternalEvacuationRecord $candidate, string $message): RedirectResponse|JsonResponse
    {
        $candidateId = $candidate instanceof ExternalEvacuationRecord ? (int) $candidate->getKey() : $candidate;
        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'data' => ['candidate_id' => $candidateId]]);
        }

        return redirect()->route('operational.evacuation-candidates.show', $candidateId)->with('success', $message);
    }

    /** @return array<string, mixed> */
    private function safeProvenance(ExternalEvacuationRecord $candidate): array
    {
        $payload = $candidate->normalized_payload ?? [];
        $keys = ['record_type', 'location_code', 'source_files', 'combined_files_sha256', 'coordinate_candidate', 'planning_recommendation', 'planning_document', 'review_flags'];
        $safe = [];
        foreach ($keys as $key) {
            if (array_key_exists($key, $payload)) {
                $safe[$key] = $payload[$key];
            }
        }

        return $safe;
    }

    private function ensureFoundationTablesAvailable(): void
    {
        abort_unless(
            Schema::hasTable('external_data_sources')
                && Schema::hasTable('external_evacuation_records')
                && Schema::hasTable('evacuation_post_reviews'),
            503,
            'Fondasi provenance belum tersedia. Migration Phase 3.4B perlu dijalankan sebelum workflow review digunakan.',
        );
    }

    private function assertManualApprovalAllowed(ExternalEvacuationRecord $candidate, int $reviewerId): void
    {
        abort_if($candidate->submitted_by === null, 409, 'Pengaju kandidat manual tidak tercatat. Approval ditahan sampai identitas pengaju direkonsiliasi.');
        abort_if($candidate->revision_group_key === null || $candidate->revision_number === null, 409, 'Informasi versi kandidat manual tidak tersedia. Approval ditahan untuk menjaga audit trail.');
        abort_if((string) $candidate->submitted_by === (string) $reviewerId, 403, 'Pengaju tidak dapat menyetujui kandidatnya sendiri.');
        abort_unless($this->isLatestManualRevision($candidate), 409, 'Versi lama tidak dapat disetujui setelah versi berikutnya dibuat.');
        abort_unless($candidate->verification_status === 'pending_review', 409, 'Hanya versi terbaru yang menunggu review dapat disetujui.');
        abort_if($candidate->revisions()->exists(), 409, 'Kandidat ini sudah memiliki versi lanjutan dan tidak dapat disetujui.');
    }

    private function isLatestManualRevision(ExternalEvacuationRecord $candidate): bool
    {
        if ($candidate->revision_group_key === null) {
            return true;
        }

        $latestId = ExternalEvacuationRecord::query()
            ->where('external_data_source_id', $candidate->external_data_source_id)
            ->where('revision_group_key', $candidate->revision_group_key)
            ->orderByDesc('revision_number')
            ->lockForUpdate()
            ->value('id');

        return (string) $latestId === (string) $candidate->getKey();
    }

    private function isManualCreate(ExternalEvacuationRecord $candidate): bool
    {
        return $candidate->source?->slug === ExternalDataSource::MANUAL_ADMIN_SLUG
            && $candidate->source?->source_type === 'manual'
            && data_get($candidate->normalized_payload, 'manual_submission.action') === 'create';
    }

    private function isManualProposalUpdate(ExternalEvacuationRecord $candidate): bool
    {
        return $candidate->source?->slug === ExternalDataSource::MANUAL_ADMIN_SLUG
            && $candidate->source?->source_type === 'manual'
            && data_get($candidate->normalized_payload, 'operation') === 'update_existing';
    }

    private function isPadangPlanningImport(ExternalEvacuationRecord $candidate): bool
    {
        return $candidate->source?->slug === 'padang-tea-planning-csv'
            && data_get($candidate->normalized_payload, 'record_type') === 'padang_tea_planning_candidate';
    }

    private function padangCsvApprovalBlockedReason(ExternalEvacuationRecord $candidate): ?string
    {
        $payload = $candidate->normalized_payload ?? [];
        if (data_get($payload, 'coordinate_candidate.review_status') !== 'verified') {
            return 'Persetujuan ditahan: koordinat hasil digitasi masih needs_manual_review dan memerlukan pemeriksaan berbasis bukti.';
        }

        $reviewId = data_get($payload, 'coordinate_candidate.verification_review_id');
        $review = $reviewId === null ? null : $candidate->reviews()
            ->whereKey($reviewId)
            ->where('decision', EvacuationPostReview::DECISION_COORDINATES_VERIFIED)
            ->first();
        $fingerprint = $this->padangCsvCoordinateFingerprint($candidate);
        $snapshot = $review?->changes_snapshot ?? [];

        if ($review === null || $review->reviewer_id === null || $fingerprint === null
            || ! hash_equals($fingerprint, (string) data_get($snapshot, 'coordinates_sha256'))
            || ! hash_equals($fingerprint, (string) data_get($payload, 'coordinate_candidate.verified_coordinates_sha256'))
            || (string) data_get($snapshot, 'latitude') !== number_format((float) $candidate->latitude, 7, '.', '')
            || (string) data_get($snapshot, 'longitude') !== number_format((float) $candidate->longitude, 7, '.', '')
            || blank(data_get($snapshot, 'evidence_reference'))) {
            return 'Persetujuan ditahan: bukti verifikasi koordinat tidak tersedia, tidak cocok, atau koordinat berubah.';
        }

        return null;
    }

    private function padangCsvCoordinateFingerprint(ExternalEvacuationRecord $candidate): ?string
    {
        if (! is_numeric($candidate->latitude) || ! is_numeric($candidate->longitude)) {
            return null;
        }

        $coordinates = number_format((float) $candidate->latitude, 7, '.', '')
            ."\n".number_format((float) $candidate->longitude, 7, '.', '');

        return hash('sha256', $coordinates);
    }

    private function lockPadangCsvHead(int|string $candidateId): ExternalEvacuationRecord
    {
        $candidate = ExternalEvacuationRecord::query()->findOrFail($candidateId);
        $source = ExternalDataSource::query()->lockForUpdate()->findOrFail($candidate->external_data_source_id);
        abort_unless($source->slug === 'padang-tea-planning-csv', 409, 'Sumber kandidat CSV berubah dan tidak dapat diproses.');
        abort_if($candidate->revision_group_key === null, 409, 'Kelompok revisi kandidat CSV tidak tersedia.');

        $versions = ExternalEvacuationRecord::query()
            ->where('external_data_source_id', $source->getKey())
            ->where('revision_group_key', $candidate->revision_group_key)
            ->orderBy('revision_number')
            ->lockForUpdate()
            ->get();

        $issue = $this->padangCsvRevisionChainIssue($versions, $candidate);
        abort_if($issue !== null, 409, $issue ?? 'Rantai revisi CSV tidak valid.');

        $head = $versions->last();
        abort_unless($head instanceof ExternalEvacuationRecord && $head->is($candidate), 409, 'Versi lama CSV tidak dapat menerima keputusan setelah versi berikutnya dibuat.');

        return $versions->first(fn (ExternalEvacuationRecord $version): bool => $version->is($candidate))
            ?? abort(409, 'Kandidat tidak ditemukan di rantai revisi yang terkunci.');
    }

    /**
     * @param  Collection<int, ExternalEvacuationRecord>  $versions
     */
    private function padangCsvRevisionChainIssue(Collection $versions, ExternalEvacuationRecord $candidate): ?string
    {
        if ($candidate->revision_group_key === null || $versions->isEmpty()) {
            return 'Rantai revisi CSV tidak lengkap; keputusan ditahan untuk menjaga provenance.';
        }

        $previous = null;
        foreach ($versions as $index => $version) {
            if ((int) $version->external_data_source_id !== (int) $candidate->external_data_source_id
                || $version->revision_group_key !== $candidate->revision_group_key
                || data_get($version->normalized_payload, 'record_type') !== 'padang_tea_planning_candidate'
                || (string) $version->external_record_id !== (string) $candidate->external_record_id
                || (string) $version->import_location_code !== (string) $candidate->import_location_code
                || $version->proposal_target_evacuation_post_id !== null
                || (int) $version->revision_number !== $index + 1
                || (string) $version->revision_of_record_id !== ($previous === null ? '' : (string) $previous->getKey())) {
                return 'Rantai revisi CSV tidak konsisten; keputusan ditahan untuk pemeriksaan admin.';
            }

            $previous = $version;
        }

        $linkedVersions = $versions->filter(fn (ExternalEvacuationRecord $version): bool => $version->evacuation_post_id !== null);
        $head = $versions->last();
        if ($linkedVersions->count() > 1
            || ($linkedVersions->isNotEmpty()
                && ($head === null || ! $head->is($linkedVersions->first())
                    || $linkedVersions->first()->verification_status !== 'verified'))) {
            return 'Rantai revisi CSV memiliki tautan operasional yang tidak konsisten; keputusan ditahan untuk pemeriksaan admin.';
        }

        if (! $versions->contains(fn (ExternalEvacuationRecord $version): bool => $version->is($candidate))) {
            return 'Kandidat tidak termasuk rantai revisi CSV yang dimuat.';
        }

        return null;
    }

    private function proposalRoot(ExternalEvacuationRecord $candidate, bool $lock = false): ExternalEvacuationRecord
    {
        $root = $candidate;
        $visited = [];
        while ($root->revision_of_record_id !== null) {
            abort_if(isset($visited[$root->getKey()]), 409, 'Rantai revisi proposal memiliki siklus.');
            $visited[$root->getKey()] = true;
            $query = ExternalEvacuationRecord::query();
            if ($lock) {
                $query->lockForUpdate();
            }
            $root = $query->findOrFail($root->revision_of_record_id);
        }

        return $root;
    }

    private function assertProposalTargetChain(ExternalEvacuationRecord $candidate): void
    {
        $targetId = $candidate->proposal_target_evacuation_post_id;
        abort_if($targetId === null, 409, 'Target proposal tidak tersedia.');
        $versions = ExternalEvacuationRecord::query()
            ->where('external_data_source_id', $candidate->external_data_source_id)
            ->where('revision_group_key', $candidate->revision_group_key)
            ->lockForUpdate()
            ->orderBy('revision_number')
            ->get();

        $previousVersion = null;
        foreach ($versions as $version) {
            abort_unless(
                (string) $version->proposal_target_evacuation_post_id === (string) $targetId
                    && data_get($version->normalized_payload, 'operation') === 'update_existing'
                    && (string) data_get($version->normalized_payload, 'target_post_id') === (string) $targetId
                    && (int) $version->revision_number === ($previousVersion === null ? 1 : (int) $previousVersion->revision_number + 1)
                    && (string) $version->revision_of_record_id === ($previousVersion === null ? '' : (string) $previousVersion->getKey()),
                409,
                'Target proposal berubah di dalam revision chain.',
            );
            $previousVersion = $version;
        }
    }

    private function approveProposal(Request $request, ExternalEvacuationRecord $candidate, EvacuationPostProposalService $proposalService): RedirectResponse|JsonResponse
    {
        $this->ensureFoundationTablesAvailable();

        DB::transaction(function () use ($request, $candidate, $proposalService): void {
            $sourceId = $candidate->external_data_source_id;
            $groupKey = $candidate->revision_group_key;
            abort_if($groupKey === null || $candidate->revision_number === null, 409, 'Versi proposal tidak lengkap dan tidak dapat disetujui.');

            $root = ExternalEvacuationRecord::query()
                ->where('external_data_source_id', $sourceId)
                ->where('revision_group_key', $groupKey)
                ->whereNull('revision_of_record_id')
                ->lockForUpdate()
                ->firstOrFail();
            $locked = ExternalEvacuationRecord::query()->lockForUpdate()->findOrFail($candidate->getKey());
            $locked->loadMissing('source');
            abort_unless($this->isManualProposalUpdate($locked), 409, 'Jenis proposal berubah dan tidak dapat diproses.');
            abort_unless((int) $root->revision_number === 1, 409, 'Akar rantai versi proposal tidak konsisten.');
            abort_unless($locked->verification_status === 'pending_review', 409, 'Proposal sudah memiliki keputusan review.');
            abort_if($locked->submitted_by === null, 409, 'Pengaju proposal tidak tercatat; persetujuan ditahan.');
            abort_if((string) $locked->submitted_by === (string) $request->user()->getAuthIdentifier(), 403, 'Pengaju tidak dapat menyetujui proposalnya sendiri.');
            abort_if($locked->evacuation_post_id !== null, 409, 'Proposal sudah ditautkan dan tidak dapat disetujui ulang.');

            $latest = ExternalEvacuationRecord::query()
                ->where('external_data_source_id', $sourceId)
                ->where('revision_group_key', $groupKey)
                ->orderByDesc('revision_number')
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless($latest->is($locked), 409, 'Versi lama tidak dapat disetujui setelah versi baru dibuat.');
            abort_if($locked->revisions()->exists(), 409, 'Proposal memiliki versi lanjutan dan bukan versi terbaru.');
            $this->assertProposalTargetChain($locked);

            $payload = $locked->normalized_payload;
            $manifest = $proposalService->fieldManifest();
            $storedManifest = data_get($payload, 'schema_manifest');
            $baseline = data_get($payload, 'baseline_snapshot');
            $storedProposed = data_get($payload, 'proposed_payload');
            abort_unless($storedManifest === $manifest && is_array($baseline) && is_array($storedProposed), 409, 'Struktur proposal tidak lagi sesuai dengan schema yang tersedia.');
            $proposed = $proposalService->proposedPayload($manifest, $storedProposed['post'] ?? [], $storedProposed['metadata'] ?? []);
            abort_unless(
                hash_equals((string) data_get($payload, 'baseline_fingerprint'), $proposalService->fingerprint($baseline))
                    && hash_equals((string) data_get($payload, 'proposed_fingerprint'), $proposalService->fingerprint($proposed)),
                409,
                'Fingerprint proposal tidak valid; persetujuan ditahan.',
            );

            $targetId = $locked->proposal_target_evacuation_post_id;
            abort_unless((string) $targetId === (string) data_get($payload, 'target_post_id'), 409, 'Target proposal berubah; persetujuan ditahan.');
            $post = EvacuationPost::query()->lockForUpdate()->findOrFail($targetId);
            abort_unless($post->externalRecords()->where('verification_status', 'verified')->exists(), 409, 'Provenance target tidak lagi terverifikasi.');
            $metadata = EvacuationPostMetadata::query()
                ->where('evacuation_post_id', $post->getKey())
                ->lockForUpdate()
                ->first();
            $currentSnapshot = $proposalService->baselineSnapshot($post, $metadata);
            abort_unless(
                hash_equals((string) data_get($payload, 'baseline_fingerprint'), $proposalService->fingerprint($currentSnapshot)),
                409,
                'Data lokasi berubah sejak proposal dibuat. Proposal ini sudah stale dan belum diterapkan.',
            );

            $previousCapacity = $post->capacity === null ? null : (int) $post->capacity;
            $proposedCapacity = $proposed['post']['capacity'] === null ? null : (int) $proposed['post']['capacity'];
            abort_if(
                $proposedCapacity !== null && $proposedCapacity < (int) $post->current_occupancy,
                409,
                'Kapasitas usulan lebih kecil daripada jumlah penghuni saat ini. Proposal tidak diterapkan.',
            );

            $post->forceFill($proposed['post'])->save();
            if ($metadata === null) {
                $metadata = new EvacuationPostMetadata(['evacuation_post_id' => $post->getKey()]);
            }
            $metadata->forceFill($proposed['metadata']);
            $metadata->evacuation_post_id = $post->getKey();
            $metadata->save();
            $post = $post->fresh();
            $metadata = $metadata->fresh();
            $afterSnapshot = $proposalService->baselineSnapshot($post, $metadata);
            app(EvacuationPostOperationalService::class)->recordProposalCapacityChange(
                $post,
                $locked,
                $request->user(),
                $previousCapacity,
                $proposedCapacity,
                $currentSnapshot,
                $afterSnapshot,
            );
            $reviewedAt = now();
            $locked->forceFill([
                'evacuation_post_id' => $post->getKey(),
                'verification_status' => 'verified',
                'reviewed_by' => $request->user()->getAuthIdentifier(),
                'reviewed_at' => $reviewedAt,
            ])->save();
            $locked->reviews()->create([
                'reviewer_id' => $request->user()->getAuthIdentifier(),
                'decision' => EvacuationPostReview::DECISION_APPROVED,
                'reason' => null,
                'changes_snapshot' => [
                    'operation' => 'update_existing',
                    'target_post_id' => $post->getKey(),
                    'baseline_fingerprint' => data_get($payload, 'baseline_fingerprint'),
                    'proposed_fingerprint' => data_get($payload, 'proposed_fingerprint'),
                    'changed_fields' => $proposalService->changedFields($manifest, $baseline, $proposed),
                    'before' => $currentSnapshot,
                    'after' => $afterSnapshot,
                ],
                'reviewed_at' => $reviewedAt,
            ]);
        });

        return $this->successResponse($request, (int) $candidate->getKey(), 'Proposal disetujui dan perubahan yang diizinkan diterapkan. Status operasional tetap terpisah.');
    }
}
