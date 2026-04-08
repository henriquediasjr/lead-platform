<?php

namespace Tests\Unit;

use App\Services\ProjectAnalysisService;
use Tests\TestCase;

class ProjectAnalysisServiceTest extends TestCase
{
    private ProjectAnalysisService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new ProjectAnalysisService();
    }

    public function test_returns_default_stack_for_empty_description(): void
    {
        $result = $this->service->analyze('nothing special here');

        $this->assertSame(['Laravel', 'MySQL', 'Tailwind CSS'], $result['tech_stack']);
    }

    public function test_detects_ecommerce_keyword(): void
    {
        $result = $this->service->analyze('I need an ecommerce platform with payments');

        $this->assertContains('Laravel', $result['tech_stack']);
        $this->assertContains('Stripe', $result['tech_stack']);
    }

    public function test_detects_api_keyword(): void
    {
        $result = $this->service->analyze('Build a REST API for mobile integration');

        $this->assertContains('REST API', $result['tech_stack']);
        $this->assertContains('Laravel', $result['tech_stack']);
    }

    public function test_deduplicates_tech_stack(): void
    {
        $result = $this->service->analyze('ecommerce with payment and api');

        $this->assertSame(array_unique($result['tech_stack']), $result['tech_stack']);
    }

    public function test_resolves_complexity_as_low_for_simple_description(): void
    {
        $result = $this->service->analyze('a simple landing page');

        $this->assertSame('low', $result['complexity']);
    }

    public function test_resolves_complexity_as_high_for_dashboard(): void
    {
        $result = $this->service->analyze('admin dashboard with auth');

        // admin(1) + dashboard(1) + auth(1) = 3 → high
        $this->assertSame('high', $result['complexity']);
    }

    public function test_resolves_complexity_as_expert_for_ecommerce_with_payment(): void
    {
        $result = $this->service->analyze('ecommerce platform with payment and realtime notifications');

        // ecommerce(2) + payment(2) + realtime(2) = 6 → expert
        $this->assertSame('expert', $result['complexity']);
    }

    public function test_resolves_complexity_as_expert_for_saas_with_ai(): void
    {
        $result = $this->service->analyze('saas platform with ai and microservice architecture');

        $this->assertSame('expert', $result['complexity']);
    }

    public function test_cost_range_matches_complexity(): void
    {
        $low    = $this->service->analyze('a simple landing page');
        $expert = $this->service->analyze('saas platform with ai microservice blockchain');

        $this->assertSame(500,    $low['cost']['min']);
        $this->assertSame(3000,   $low['cost']['max']);
        $this->assertSame(30000,  $expert['cost']['min']);
        $this->assertSame(100000, $expert['cost']['max']);
    }

    public function test_cost_contains_formatted_label(): void
    {
        $result = $this->service->analyze('a simple landing page');

        $this->assertStringContainsString('$', $result['cost']['label']);
        $this->assertStringContainsString('–', $result['cost']['label']);
    }

    public function test_returns_summary_string(): void
    {
        $result = $this->service->analyze('ecommerce site');

        $this->assertStringContainsString('Complexity:', $result['summary']);
        $this->assertStringContainsString('Suggested stack:', $result['summary']);
        $this->assertStringContainsString('Estimated cost:', $result['summary']);
    }

    public function test_result_contains_required_keys(): void
    {
        $result = $this->service->analyze('build an api');

        $this->assertArrayHasKey('tech_stack', $result);
        $this->assertArrayHasKey('complexity', $result);
        $this->assertArrayHasKey('cost', $result);
        $this->assertArrayHasKey('summary', $result);
    }

    public function test_is_case_insensitive(): void
    {
        $lower = $this->service->analyze('ecommerce');
        $upper = $this->service->analyze('ECOMMERCE');

        $this->assertSame($lower['tech_stack'], $upper['tech_stack']);
    }
}
