<?php

namespace Tests\Feature;

use App\Models\Lead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadApiTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------------------------
    // POST /api/v1/leads
    // -------------------------------------------------------------------------

    public function test_can_create_a_lead_with_valid_data(): void
    {
        $payload = [
            'name'         => 'John Doe',
            'email'        => 'john@example.com',
            'project_type' => 'ecommerce',
            'budget'       => 15000,
            'deadline'     => now()->addMonths(2)->format('Y-m-d'),
            'description'  => 'An ecommerce platform with payment integration.',
        ];

        $response = $this->postJson('/api/v1/leads', $payload);

        $response->assertStatus(201)
                 ->assertJsonPath('data.email', 'john@example.com')
                 ->assertJsonPath('message', 'Lead created successfully.')
                 ->assertJsonStructure(['data', 'message', 'analysis']);

        $this->assertDatabaseHas('leads', ['email' => 'john@example.com']);
    }

    public function test_auto_scores_lead_on_creation(): void
    {
        $payload = [
            'name'         => 'Jane Hot',
            'email'        => 'jane@example.com',
            'project_type' => 'api',
            'budget'       => 12000,
            'deadline'     => now()->addDays(7)->format('Y-m-d'),
        ];

        $response = $this->postJson('/api/v1/leads', $payload);

        $response->assertStatus(201)
                 ->assertJsonPath('data.score.value', Lead::SCORE_HOT);
    }

    public function test_returns_analysis_when_description_is_provided(): void
    {
        $response = $this->postJson('/api/v1/leads', [
            'name'         => 'Test',
            'email'        => 'test@example.com',
            'project_type' => 'saas',
            'description'  => 'A saas platform with ai features',
        ]);

        $response->assertStatus(201)
                 ->assertJsonStructure(['analysis' => ['tech_stack', 'complexity', 'cost', 'summary']])
                 ->assertJsonPath('analysis.complexity', 'expert');
    }

    public function test_analysis_is_null_when_no_description(): void
    {
        $response = $this->postJson('/api/v1/leads', [
            'name'         => 'No Description',
            'email'        => 'nodesc@example.com',
            'project_type' => 'website',
        ]);

        $response->assertStatus(201)
                 ->assertJsonPath('analysis', null);
    }

    public function test_validation_fails_without_required_fields(): void
    {
        $response = $this->postJson('/api/v1/leads', []);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['name', 'email', 'project_type']);
    }

    public function test_validation_fails_with_invalid_email(): void
    {
        $response = $this->postJson('/api/v1/leads', [
            'name'         => 'Bad Email',
            'email'        => 'not-an-email',
            'project_type' => 'website',
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['email']);
    }

    public function test_validation_fails_with_negative_budget(): void
    {
        $response = $this->postJson('/api/v1/leads', [
            'name'         => 'Test',
            'email'        => 'test@example.com',
            'project_type' => 'website',
            'budget'       => -100,
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['budget']);
    }

    public function test_validation_fails_with_past_deadline(): void
    {
        $response = $this->postJson('/api/v1/leads', [
            'name'         => 'Test',
            'email'        => 'test@example.com',
            'project_type' => 'website',
            'deadline'     => now()->subDay()->format('Y-m-d'),
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['deadline']);
    }

    public function test_validation_fails_with_invalid_status(): void
    {
        $response = $this->postJson('/api/v1/leads', [
            'name'         => 'Test',
            'email'        => 'test@example.com',
            'project_type' => 'website',
            'status'       => 'invalid-status',
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['status']);
    }

    // -------------------------------------------------------------------------
    // GET /api/v1/leads
    // -------------------------------------------------------------------------

    public function test_can_list_leads_paginated(): void
    {
        Lead::factory()->count(5)->create();

        $response = $this->getJson('/api/v1/leads');

        $response->assertStatus(200)
                 ->assertJsonStructure(['data', 'meta', 'links'])
                 ->assertJsonCount(5, 'data');
    }

    public function test_can_filter_leads_by_status(): void
    {
        Lead::factory()->count(3)->create(['status' => Lead::STATUS_QUALIFIED]);
        Lead::factory()->count(2)->create(['status' => Lead::STATUS_NEW]);

        $response = $this->getJson('/api/v1/leads?status=' . Lead::STATUS_QUALIFIED);

        $response->assertStatus(200)
                 ->assertJsonCount(3, 'data');
    }

    public function test_can_filter_leads_by_score(): void
    {
        Lead::factory()->hot()->count(2)->create();
        Lead::factory()->cold()->count(4)->create();

        $response = $this->getJson('/api/v1/leads?score=' . Lead::SCORE_HOT);

        $response->assertStatus(200)
                 ->assertJsonCount(2, 'data');
    }

    public function test_can_filter_active_leads(): void
    {
        Lead::factory()->active()->count(3)->create();
        Lead::factory()->won()->count(2)->create();
        Lead::factory()->lost()->count(1)->create();

        $response = $this->getJson('/api/v1/leads?active=true');

        $response->assertStatus(200)
                 ->assertJsonCount(3, 'data');
    }

    public function test_can_search_leads_by_name(): void
    {
        Lead::factory()->create(['name' => 'Unique Client Name', 'email' => 'unique@example.com']);
        Lead::factory()->count(3)->create();

        $response = $this->getJson('/api/v1/leads?search=Unique+Client+Name');

        $response->assertStatus(200)
                 ->assertJsonCount(1, 'data');
    }

    public function test_can_filter_leads_by_budget_range(): void
    {
        Lead::factory()->create(['budget' => 1000]);
        Lead::factory()->create(['budget' => 5000]);
        Lead::factory()->create(['budget' => 20000]);

        $response = $this->getJson('/api/v1/leads?budget_min=2000&budget_max=10000');

        $response->assertStatus(200)
                 ->assertJsonCount(1, 'data');
    }

    public function test_lead_resource_contains_formatted_fields(): void
    {
        Lead::factory()->create([
            'budget'   => 5000,
            'deadline' => now()->addMonth()->format('Y-m-d'),
            'status'   => Lead::STATUS_QUALIFIED,
            'score'    => Lead::SCORE_HOT,
        ]);

        $response = $this->getJson('/api/v1/leads');

        $response->assertStatus(200)
                 ->assertJsonStructure(['data' => [['budget' => ['raw', 'formatted'], 'deadline' => ['date', 'formatted', 'days_until'], 'status' => ['value', 'label', 'is_closed'], 'score' => ['value', 'label', 'icon']]]]);
    }
}
