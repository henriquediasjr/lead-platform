<?php

namespace Tests\Unit;

use App\Models\Lead;
use App\Services\LeadScoringService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadScoringServiceTest extends TestCase
{
    use RefreshDatabase;

    private LeadScoringService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new LeadScoringService();
    }

    public function test_returns_cold_when_no_budget_and_no_deadline(): void
    {
        $lead = Lead::factory()->make(['budget' => null, 'deadline' => null]);

        $this->assertSame(Lead::SCORE_COLD, $this->service->calculate($lead));
    }

    public function test_returns_hot_for_budget_above_10000(): void
    {
        $lead = Lead::factory()->make(['budget' => 15000, 'deadline' => null]);

        $this->assertSame(Lead::SCORE_HOT, $this->service->calculate($lead));
    }

    public function test_returns_warm_for_budget_between_3000_and_10000(): void
    {
        $lead = Lead::factory()->make(['budget' => 5000, 'deadline' => null]);

        $this->assertSame(Lead::SCORE_WARM, $this->service->calculate($lead));
    }

    public function test_returns_cold_for_budget_below_3000(): void
    {
        $lead = Lead::factory()->make(['budget' => 500, 'deadline' => null]);

        $this->assertSame(Lead::SCORE_COLD, $this->service->calculate($lead));
    }

    public function test_returns_hot_for_deadline_within_14_days(): void
    {
        $lead = Lead::factory()->make(['budget' => null, 'deadline' => now()->addDays(7)->format('Y-m-d')]);

        $this->assertSame(Lead::SCORE_HOT, $this->service->calculate($lead));
    }

    public function test_returns_warm_for_deadline_within_30_days(): void
    {
        $lead = Lead::factory()->make(['budget' => null, 'deadline' => now()->addDays(20)->format('Y-m-d')]);

        $this->assertSame(Lead::SCORE_WARM, $this->service->calculate($lead));
    }

    public function test_returns_cold_for_deadline_beyond_30_days(): void
    {
        $lead = Lead::factory()->make(['budget' => null, 'deadline' => now()->addDays(60)->format('Y-m-d')]);

        $this->assertSame(Lead::SCORE_COLD, $this->service->calculate($lead));
    }

    public function test_returns_cold_for_already_passed_deadline(): void
    {
        $lead = Lead::factory()->make(['budget' => null, 'deadline' => now()->subDays(5)->format('Y-m-d')]);

        $this->assertSame(Lead::SCORE_COLD, $this->service->calculate($lead));
    }

    public function test_combines_budget_and_deadline_points(): void
    {
        $lead = Lead::factory()->make([
            'budget'   => 5000,
            'deadline' => now()->addDays(20)->format('Y-m-d'),
        ]);

        // budget_warm(2) + deadline_warm(3) = 5 → hot
        $this->assertSame(Lead::SCORE_HOT, $this->service->calculate($lead));
    }

    public function test_score_method_persists_score_to_database(): void
    {
        $lead = Lead::factory()->create(['budget' => 15000, 'deadline' => null, 'score' => Lead::SCORE_COLD]);

        $this->service->score($lead);

        $this->assertSame(Lead::SCORE_HOT, $lead->fresh()->score);
    }

    public function test_calculate_does_not_persist_score(): void
    {
        $lead = Lead::factory()->create(['budget' => 15000, 'score' => Lead::SCORE_COLD]);

        $this->service->calculate($lead);

        $this->assertSame(Lead::SCORE_COLD, $lead->fresh()->score);
    }
}
