<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Team;
use App\Models\Leak;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExportLeaksTest extends TestCase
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
     * Test user can export leaks as CSV
     */
    public function test_user_can_export_leaks_as_csv()
    {
        // Create some test leaks
        Leak::factory(5)->create([
            'team_id' => $this->team->id,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('leaks.export'));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $response->assertHeader('Content-Disposition');

        // Verify CSV content
        $this->assertStringContainsString('ID,Title,Severity,Status', $response->getContent());
    }

    /**
     * Test export respects filters
     */
    public function test_export_respects_severity_filter()
    {
        Leak::factory(3)->create([
            'team_id' => $this->team->id,
            'severity' => 'critical',
        ]);
        Leak::factory(2)->create([
            'team_id' => $this->team->id,
            'severity' => 'low',
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('leaks.export', ['severity' => 'critical']));

        $response->assertStatus(200);
        $content = $response->getContent();

        // Should contain 3 critical leaks
        $this->assertEquals(3, substr_count($content, 'critical'));
    }

    /**
     * Test export respects date range filter
     */
    public function test_export_respects_date_range_filter()
    {
        $fromDate = now()->subDays(5);
        $toDate = now()->subDays(2);

        Leak::factory(2)->create([
            'team_id' => $this->team->id,
            'created_at' => $fromDate->addDay(),
        ]);

        Leak::factory(1)->create([
            'team_id' => $this->team->id,
            'created_at' => $fromDate->subDay(),
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('leaks.export', [
                'date_from' => $fromDate->format('Y-m-d'),
                'date_to' => $toDate->format('Y-m-d'),
            ]));

        $response->assertStatus(200);
    }

    /**
     * Test unauthenticated user cannot export
     */
    public function test_unauthenticated_user_cannot_export()
    {
        $response = $this->get(route('leaks.export'));
        $response->assertRedirect('login');
    }

    /**
     * Test user can only export own team leaks
     */
    public function test_user_can_only_export_own_team_leaks()
    {
        $otherTeam = Team::factory()->create();
        Leak::factory(5)->create(['team_id' => $otherTeam->id]);

        $response = $this->actingAs($this->user)->get(route('leaks.export'));

        $response->assertStatus(200);
        $content = $response->getContent();

        // Should only have header row, no data
        $this->assertEquals(1, substr_count($content, "\n"));
    }
}
