<?php

namespace Tests\Feature;

use App\Models\EvacuationPost;
use App\Models\EvacuationPostOperationalEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class EvacuationPostOperationalAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_status_update_is_audited_and_retry_does_not_duplicate_event(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $post = $this->createPost();
        $payload = [
            'status' => 'inactive',
            'reason' => 'Ditutup sementara untuk perbaikan.',
            'request_uuid' => '51094d05-04aa-497c-8971-798ec47b9a35',
        ];

        $this->actingAs($admin, 'sanctum')
            ->patchJson('/api/v1/operations/evacuation-posts/'.$post->id.'/status', $payload)
            ->assertOk()
            ->assertJsonPath('data.status', 'inactive');
        $this->actingAs($admin, 'sanctum')
            ->patchJson('/api/v1/operations/evacuation-posts/'.$post->id.'/status', $payload)
            ->assertOk();

        $event = EvacuationPostOperationalEvent::query()->firstOrFail();
        $this->assertSame('status_changed', $event->action_type);
        $this->assertSame(['status' => 'available'], $event->before_values);
        $this->assertSame(['status' => 'inactive'], $event->after_values);
        $this->assertSame((string) $admin->id, (string) $event->actor_id);
        $this->assertSame('Ditutup sementara untuk perbaikan.', $event->reason);
        $this->assertDatabaseCount('evacuation_post_operational_events', 1);
    }

    public function test_occupancy_update_enforces_capacity_and_writes_audit_atomically(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $post = $this->createPost();

        $this->actingAs($admin, 'sanctum')
            ->patchJson('/api/v1/operations/evacuation-posts/'.$post->id.'/occupancy', [
                'current_occupancy' => 101,
                'reason' => 'Pembaruan jumlah penghuni.',
                'request_uuid' => 'a26faac0-9c63-4d23-bfe7-88ec77d4b329',
            ])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Jumlah penghuni tidak boleh melebihi kapasitas lokasi.');
        $this->assertDatabaseHas('evacuation_posts', ['id' => $post->id, 'current_occupancy' => 20]);
        $this->assertDatabaseCount('evacuation_post_operational_events', 0);

        $this->patchJson('/api/v1/operations/evacuation-posts/'.$post->id.'/occupancy', [
            'current_occupancy' => 45,
            'reason' => 'Pembaruan jumlah penghuni.',
            'request_uuid' => 'd17e55e3-aea0-4c3c-a889-2a220be60448',
        ])->assertOk()->assertJsonPath('data.current_occupancy', 45);

        $this->assertDatabaseHas('evacuation_post_operational_events', [
            'evacuation_post_id' => $post->id,
            'action_type' => 'occupancy_changed',
            'reason' => 'Pembaruan jumlah penghuni.',
        ]);
    }

    public function test_field_officer_and_public_users_cannot_mutate_operational_state(): void
    {
        $post = $this->createPost();
        $officer = User::factory()->create(['role' => 'petugas_lapangan', 'is_active' => true]);
        $citizen = User::factory()->create(['role' => 'masyarakat', 'is_active' => true]);
        $payload = [
            'status' => 'inactive',
            'reason' => 'Penutupan sementara lokasi.',
            'request_uuid' => '1d305f5f-3fc3-441f-8970-f27f47488af4',
        ];

        $this->actingAs($officer, 'sanctum')
            ->patchJson('/api/v1/operations/evacuation-posts/'.$post->id.'/status', $payload)
            ->assertForbidden();
        $this->actingAs($citizen, 'sanctum')
            ->patchJson('/api/v1/operations/evacuation-posts/'.$post->id.'/status', $payload)
            ->assertForbidden();
        $this->assertDatabaseHas('evacuation_posts', ['id' => $post->id, 'status' => 'available']);
        $this->assertDatabaseCount('evacuation_post_operational_events', 0);
    }

    public function test_public_evacuation_endpoints_remain_read_only_and_audit_events_are_append_only(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $post = $this->createPost();
        $this->actingAs($admin, 'sanctum')->patchJson('/api/v1/operations/evacuation-posts/'.$post->id.'/status', [
            'status' => 'inactive',
            'reason' => 'Penutupan sementara lokasi.',
            'request_uuid' => 'affb1691-b167-429d-8cf4-26d32def10b5',
        ])->assertOk();
        $event = EvacuationPostOperationalEvent::query()->firstOrFail();

        try {
            $event->delete();
            $this->fail('Audit events must not be deletable through the model.');
        } catch (LogicException $exception) {
            $this->assertSame('Evacuation operational events are append-only.', $exception->getMessage());
        }

        $this->getJson('/api/v1/evacuation-posts')->assertOk();
        $this->assertDatabaseCount('evacuation_post_operational_events', 1);
    }

    private function createPost(): EvacuationPost
    {
        return EvacuationPost::query()->create([
            'name' => 'Posko Audit',
            'address' => 'Kota Padang',
            'latitude' => -0.8964,
            'longitude' => 100.3555,
            'capacity' => 100,
            'current_occupancy' => 20,
            'status' => 'available',
        ]);
    }
}
