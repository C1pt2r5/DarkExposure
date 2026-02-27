<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Team;
use App\Models\Webhook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebhookManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Team $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->team = Team::factory()->create();
        $this->user = User::factory()->create([
            'team_id' => $this->team->id,
        ]);
    }

    /**
     * Test user can create a webhook
     */
    public function test_user_can_create_webhook()
    {
        $response = $this->actingAs($this->user)
            ->post(route('webhooks.store'), [
                'name' => 'Test Webhook',
                'url' => 'https://example.com/webhook',
                'events' => ['leak.detected', 'alert.triggered'],
                'is_active' => true,
            ]);

        $response->assertRedirect(route('webhooks.index'));
        $this->assertDatabaseHas('webhooks', [
            'team_id' => $this->team->id,
            'name' => 'Test Webhook',
            'url' => 'https://example.com/webhook',
        ]);
    }

    /**
     * Test webhook validation
     */
    public function test_webhook_validation()
    {
        $response = $this->actingAs($this->user)
            ->post(route('webhooks.store'), [
                'name' => '',
                'url' => 'invalid-url',
                'events' => [],
            ]);

        $response->assertSessionHasErrors(['name', 'url', 'events']);
    }

    /**
     * Test user can update webhook
     */
    public function test_user_can_update_webhook()
    {
        $webhook = Webhook::factory()->create([
            'team_id' => $this->team->id,
        ]);

        $response = $this->actingAs($this->user)
            ->put(route('webhooks.update', $webhook), [
                'name' => 'Updated Name',
                'url' => 'https://updated.com/webhook',
                'events' => ['leak.detected'],
                'is_active' => false,
            ]);

        $response->assertRedirect(route('webhooks.index'));
        $webhook->refresh();

        $this->assertEquals('Updated Name', $webhook->name);
        $this->assertFalse($webhook->is_active);
    }

    /**
     * Test user can delete webhook
     */
    public function test_user_can_delete_webhook()
    {
        $webhook = Webhook::factory()->create([
            'team_id' => $this->team->id,
        ]);

        $response = $this->actingAs($this->user)
            ->delete(route('webhooks.destroy', $webhook));

        $response->assertRedirect(route('webhooks.index'));
        $this->assertSoftDeleted('webhooks', ['id' => $webhook->id]);
    }

    /**
     * Test webhook secret generation
     */
    public function test_webhook_secret_is_generated()
    {
        $response = $this->actingAs($this->user)
            ->post(route('webhooks.store'), [
                'name' => 'Test Webhook',
                'url' => 'https://example.com/webhook',
                'events' => ['leak.detected'],
            ]);

        $webhook = Webhook::where('team_id', $this->team->id)->first();
        $this->assertNotNull($webhook->secret);
        $this->assertGreaterThan(20, strlen($webhook->secret));
    }

    /**
     * Test webhook signature verification
     */
    public function test_webhook_signature_verification()
    {
        $webhook = Webhook::factory()->create([
            'team_id' => $this->team->id,
        ]);

        $payload = ['test' => 'data'];
        $signature = $webhook->getSignature(json_encode($payload));

        $this->assertNotEmpty($signature);
        $this->assertTrue(
            hash_equals(
                $signature,
                $webhook->getSignature(json_encode($payload))
            )
        );
    }

    /**
     * Test user cannot access other team's webhooks
     */
    public function test_user_cannot_access_other_team_webhooks()
    {
        $otherTeam = Team::factory()->create();
        $webhook = Webhook::factory()->create(['team_id' => $otherTeam->id]);

        $response = $this->actingAs($this->user)
            ->delete(route('webhooks.destroy', $webhook));

        $response->assertForbidden();
    }
}
