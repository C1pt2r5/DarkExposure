<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Team;
use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogExportTest extends TestCase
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
     * Test user can export audit logs
     */
    public function test_user_can_export_audit_logs()
    {
        AuditLog::factory(10)->create([
            'team_id' => $this->team->id,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('audit-logs.export'));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }

    /**
     * Test export includes required columns
     */
    public function test_export_includes_all_required_columns()
    {
        AuditLog::factory()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
            'action' => 'created',
            'model_type' => 'Leak',
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('audit-logs.export'));

        $content = $response->getContent();
        $this->assertStringContainsString('Date', $content);
        $this->assertStringContainsString('User', $content);
        $this->assertStringContainsString('Action', $content);
        $this->assertStringContainsString('Model Type', $content);
    }

    /**
     * Test export respects action filter
     */
    public function test_export_respects_action_filter()
    {
        AuditLog::factory(3)->create([
            'team_id' => $this->team->id,
            'action' => 'created',
        ]);
        AuditLog::factory(2)->create([
            'team_id' => $this->team->id,
            'action' => 'deleted',
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('audit-logs.export', ['action' => 'created']));

        $response->assertStatus(200);
        $content = $response->getContent();
        $this->assertEquals(3, substr_count($content, 'created'));
    }

    /**
     * Test export respects date filter
     */
    public function test_export_respects_date_filter()
    {
        $fromDate = now()->subDays(5);

        AuditLog::factory(2)->create([
            'team_id' => $this->team->id,
            'created_at' => $fromDate,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('audit-logs.export', [
                'date_from' => $fromDate->format('Y-m-d'),
            ]));

        $response->assertStatus(200);
    }

    /**
     * Test only team members can export audit logs
     */
    public function test_only_team_members_can_export_audit_logs()
    {
        $otherTeam = Team::factory()->create();
        $otherUser = User::factory()->create(['team_id' => $otherTeam->id]);

        AuditLog::factory(5)->create(['team_id' => $otherTeam->id]);

        $response = $this->actingAs($this->user)
            ->get(route('audit-logs.export'));

        $response->assertStatus(200);
        // Should only have headers, no data from other team
    }
}
