<?php

namespace App\Services;

use App\Models\EvacuationPost;
use App\Models\EvacuationPostOperationalEvent;
use App\Models\ExternalEvacuationRecord;
use App\Models\User;
use App\UserRole;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;

class EvacuationPostOperationalService
{
    private const STATUSES = ['active', 'available', 'almost_full', 'full', 'inactive'];

    public function changeStatus(
        EvacuationPost $post,
        User $actor,
        string $status,
        string $reason,
        string $sourceChannel,
        string $requestUuid,
    ): ?EvacuationPostOperationalEvent {
        abort_unless($actor->is_active && $actor->role === UserRole::Admin->value, 403, 'Hanya admin aktif yang dapat mengubah status lokasi.');
        abort_unless(in_array($status, self::STATUSES, true), 422, 'Status operasional tidak dikenal.');
        $this->ensureEventTableAvailable();

        return DB::transaction(function () use ($post, $actor, $status, $reason, $sourceChannel, $requestUuid): ?EvacuationPostOperationalEvent {
            $lockedPost = EvacuationPost::query()->lockForUpdate()->findOrFail($post->getKey());
            $existing = $this->findIdempotentEvent($requestUuid, $lockedPost, $actor, EvacuationPostOperationalEvent::ACTION_STATUS_CHANGED, ['status' => $status], $reason);
            if ($existing !== null) {
                return $existing;
            }

            abort_unless(in_array($lockedPost->status, self::STATUSES, true), 409, 'Status lokasi saat ini perlu direkonsiliasi sebelum diubah.');
            if ($lockedPost->status === $status) {
                return null;
            }

            $before = ['status' => $lockedPost->status];
            $lockedPost->forceFill(['status' => $status])->save();

            return $this->appendEvent($lockedPost, $actor, EvacuationPostOperationalEvent::ACTION_STATUS_CHANGED, $before, ['status' => $status], $reason, $sourceChannel, $requestUuid);
        });
    }

    public function updateOccupancy(
        EvacuationPost $post,
        User $actor,
        int $occupancy,
        string $reason,
        string $sourceChannel,
        string $requestUuid,
    ): ?EvacuationPostOperationalEvent {
        abort_unless($actor->is_active && $actor->role === UserRole::Admin->value, 403, 'Hanya admin aktif yang dapat memperbarui jumlah penghuni.');
        abort_if($occupancy < 0, 422, 'Jumlah penghuni tidak boleh negatif.');
        $this->ensureEventTableAvailable();

        return DB::transaction(function () use ($post, $actor, $occupancy, $reason, $sourceChannel, $requestUuid): ?EvacuationPostOperationalEvent {
            $lockedPost = EvacuationPost::query()->lockForUpdate()->findOrFail($post->getKey());
            $existing = $this->findIdempotentEvent($requestUuid, $lockedPost, $actor, EvacuationPostOperationalEvent::ACTION_OCCUPANCY_CHANGED, ['current_occupancy' => $occupancy], $reason);
            if ($existing !== null) {
                return $existing;
            }

            abort_if($lockedPost->capacity !== null && $occupancy > $lockedPost->capacity, 409, 'Jumlah penghuni tidak boleh melebihi kapasitas lokasi.');
            if ((int) $lockedPost->current_occupancy === $occupancy) {
                return null;
            }

            $before = ['current_occupancy' => (int) $lockedPost->current_occupancy];
            $lockedPost->forceFill(['current_occupancy' => $occupancy])->save();

            return $this->appendEvent($lockedPost, $actor, EvacuationPostOperationalEvent::ACTION_OCCUPANCY_CHANGED, $before, ['current_occupancy' => $occupancy], $reason, $sourceChannel, $requestUuid);
        });
    }

    public function recordProposalCapacityChange(
        EvacuationPost $post,
        ExternalEvacuationRecord $proposal,
        User $actor,
        ?int $beforeCapacity,
        ?int $afterCapacity,
        array $beforeSnapshot,
        array $afterSnapshot,
    ): ?EvacuationPostOperationalEvent {
        if ($beforeCapacity === $afterCapacity) {
            return null;
        }

        $this->ensureEventTableAvailable();

        return $this->appendEvent(
            $post,
            $actor,
            EvacuationPostOperationalEvent::ACTION_CAPACITY_CHANGED,
            ['capacity' => $beforeCapacity, 'snapshot' => $beforeSnapshot],
            ['capacity' => $afterCapacity, 'snapshot' => $afterSnapshot],
            'Perubahan kapasitas melalui proposal terverifikasi.',
            'proposal_approval',
            null,
            $proposal,
        );
    }

    private function findIdempotentEvent(
        string $requestUuid,
        EvacuationPost $post,
        User $actor,
        string $action,
        array $after,
        string $reason,
    ): ?EvacuationPostOperationalEvent {
        $existing = EvacuationPostOperationalEvent::query()->where('request_uuid', $requestUuid)->first();
        if ($existing === null) {
            return null;
        }

        abort_unless(
            (string) $existing->evacuation_post_id === (string) $post->getKey()
                && (string) $existing->actor_id === (string) $actor->getAuthIdentifier()
                && $existing->action_type === $action
                && $existing->after_values === $after
                && $existing->reason === $reason,
            409,
            'Request UUID sudah digunakan untuk aksi operasional yang berbeda.',
        );

        return $existing;
    }

    private function appendEvent(
        EvacuationPost $post,
        User $actor,
        string $action,
        array $before,
        array $after,
        ?string $reason,
        string $sourceChannel,
        ?string $requestUuid,
        ?ExternalEvacuationRecord $proposal = null,
    ): EvacuationPostOperationalEvent {
        return EvacuationPostOperationalEvent::query()->forceCreate([
            'evacuation_post_id' => $post->getKey(),
            'actor_id' => $actor->getAuthIdentifier(),
            'action_type' => $action,
            'before_values' => $before,
            'after_values' => $after,
            'reason' => $reason,
            'source_channel' => $sourceChannel,
            'source_proposal_record_id' => $proposal?->getKey(),
            'request_uuid' => $requestUuid,
            'occurred_at' => now(),
            'created_at' => now(),
        ]);
    }

    private function ensureEventTableAvailable(): void
    {
        if (! Schema::hasTable('evacuation_post_operational_events')) {
            throw new HttpException(503, 'Audit operasional belum tersedia. Migration additive perlu diaktifkan sebelum perubahan dilakukan.');
        }
    }
}
