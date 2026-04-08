<?php

namespace Tests\Feature;

use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingApiTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------------------------
    // POST /api/v1/bookings
    // -------------------------------------------------------------------------

    public function test_can_create_a_booking_with_valid_data(): void
    {
        $payload = [
            'title'        => 'Project Kickoff',
            'description'  => 'Initial meeting to discuss requirements.',
            'client_name'  => 'Alice Smith',
            'client_email' => 'alice@example.com',
            'start_at'     => now()->addDay()->setTime(10, 0)->format('Y-m-d H:i:s'),
            'end_at'       => now()->addDay()->setTime(11, 0)->format('Y-m-d H:i:s'),
        ];

        $response = $this->postJson('/api/v1/bookings', $payload);

        $response->assertStatus(201)
                 ->assertJsonPath('data.client.email', 'alice@example.com')
                 ->assertJsonPath('message', 'Booking created successfully.')
                 ->assertJsonStructure(['data' => ['id', 'title', 'client', 'schedule', 'status']]);

        $this->assertDatabaseHas('bookings', ['client_email' => 'alice@example.com']);
    }

    public function test_prevents_overlapping_bookings(): void
    {
        Booking::factory()->startingAt(
            now()->addDay()->setTime(10, 0)->format('Y-m-d H:i:s'),
            now()->addDay()->setTime(12, 0)->format('Y-m-d H:i:s'),
        )->create();

        $response = $this->postJson('/api/v1/bookings', [
            'title'        => 'Overlapping Meeting',
            'client_name'  => 'Bob',
            'client_email' => 'bob@example.com',
            'start_at'     => now()->addDay()->setTime(11, 0)->format('Y-m-d H:i:s'),
            'end_at'       => now()->addDay()->setTime(13, 0)->format('Y-m-d H:i:s'),
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['end_at']);
    }

    public function test_allows_non_overlapping_bookings(): void
    {
        Booking::factory()->startingAt(
            now()->addDay()->setTime(10, 0)->format('Y-m-d H:i:s'),
            now()->addDay()->setTime(11, 0)->format('Y-m-d H:i:s'),
        )->create();

        $response = $this->postJson('/api/v1/bookings', [
            'title'        => 'Different Slot',
            'client_name'  => 'Carol',
            'client_email' => 'carol@example.com',
            'start_at'     => now()->addDay()->setTime(11, 0)->format('Y-m-d H:i:s'),
            'end_at'       => now()->addDay()->setTime(12, 0)->format('Y-m-d H:i:s'),
        ]);

        $response->assertStatus(201);
    }

    public function test_allows_booking_over_cancelled_slot(): void
    {
        Booking::factory()->cancelled()->startingAt(
            now()->addDay()->setTime(10, 0)->format('Y-m-d H:i:s'),
            now()->addDay()->setTime(12, 0)->format('Y-m-d H:i:s'),
        )->create();

        $response = $this->postJson('/api/v1/bookings', [
            'title'        => 'Reusing Slot',
            'client_name'  => 'Dave',
            'client_email' => 'dave@example.com',
            'start_at'     => now()->addDay()->setTime(10, 0)->format('Y-m-d H:i:s'),
            'end_at'       => now()->addDay()->setTime(12, 0)->format('Y-m-d H:i:s'),
        ]);

        $response->assertStatus(201);
    }

    public function test_validation_fails_without_required_fields(): void
    {
        $response = $this->postJson('/api/v1/bookings', []);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['title', 'client_name', 'client_email', 'start_at', 'end_at']);
    }

    public function test_validation_fails_with_past_start_at(): void
    {
        $response = $this->postJson('/api/v1/bookings', [
            'title'        => 'Past Meeting',
            'client_name'  => 'Test',
            'client_email' => 'test@example.com',
            'start_at'     => now()->subHour()->format('Y-m-d H:i:s'),
            'end_at'       => now()->addHour()->format('Y-m-d H:i:s'),
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['start_at']);
    }

    public function test_validation_fails_when_end_at_is_before_start_at(): void
    {
        $response = $this->postJson('/api/v1/bookings', [
            'title'        => 'Bad Times',
            'client_name'  => 'Test',
            'client_email' => 'test@example.com',
            'start_at'     => now()->addDay()->setTime(12, 0)->format('Y-m-d H:i:s'),
            'end_at'       => now()->addDay()->setTime(10, 0)->format('Y-m-d H:i:s'),
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['end_at']);
    }

    public function test_validation_fails_with_invalid_email(): void
    {
        $response = $this->postJson('/api/v1/bookings', [
            'title'        => 'Test',
            'client_name'  => 'Test',
            'client_email' => 'not-an-email',
            'start_at'     => now()->addDay()->format('Y-m-d H:i:s'),
            'end_at'       => now()->addDay()->addHour()->format('Y-m-d H:i:s'),
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['client_email']);
    }

    // -------------------------------------------------------------------------
    // GET /api/v1/bookings
    // -------------------------------------------------------------------------

    public function test_can_list_bookings_paginated(): void
    {
        Booking::factory()->count(4)->create();

        $response = $this->getJson('/api/v1/bookings');

        $response->assertStatus(200)
                 ->assertJsonStructure(['data', 'meta', 'links'])
                 ->assertJsonCount(4, 'data');
    }

    public function test_can_filter_bookings_by_status(): void
    {
        Booking::factory()->count(2)->confirmed()->create();
        Booking::factory()->count(3)->create(); // pending

        $response = $this->getJson('/api/v1/bookings?status=' . Booking::STATUS_CONFIRMED);

        $response->assertStatus(200)
                 ->assertJsonCount(2, 'data');
    }

    // -------------------------------------------------------------------------
    // GET /api/v1/bookings/{id}
    // -------------------------------------------------------------------------

    public function test_can_show_a_booking(): void
    {
        $booking = Booking::factory()->create();

        $response = $this->getJson("/api/v1/bookings/{$booking->id}");

        $response->assertStatus(200)
                 ->assertJsonPath('data.id', $booking->id)
                 ->assertJsonStructure(['data' => ['id', 'title', 'client', 'schedule', 'status']]);
    }

    public function test_show_returns_404_for_nonexistent_booking(): void
    {
        $response = $this->getJson('/api/v1/bookings/99999');

        $response->assertStatus(404);
    }

    // -------------------------------------------------------------------------
    // PATCH /api/v1/bookings/{id}/cancel
    // -------------------------------------------------------------------------

    public function test_can_cancel_a_pending_booking(): void
    {
        $booking = Booking::factory()->create();

        $response = $this->patchJson("/api/v1/bookings/{$booking->id}/cancel");

        $response->assertStatus(200)
                 ->assertJsonPath('message', 'Booking cancelled successfully.')
                 ->assertJsonPath('data.status.value', Booking::STATUS_CANCELLED);

        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => Booking::STATUS_CANCELLED]);
    }

    public function test_cannot_cancel_already_cancelled_booking(): void
    {
        $booking = Booking::factory()->cancelled()->create();

        $response = $this->patchJson("/api/v1/bookings/{$booking->id}/cancel");

        $response->assertStatus(422)
                 ->assertJsonPath('message', 'Booking is already cancelled.');
    }

    public function test_booking_resource_contains_formatted_schedule(): void
    {
        $booking = Booking::factory()->create();

        $response = $this->getJson("/api/v1/bookings/{$booking->id}");

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'data' => [
                         'schedule' => ['start_at', 'end_at', 'start_formatted', 'end_formatted', 'duration_in_minutes'],
                         'client'   => ['name', 'email'],
                         'status'   => ['value', 'label', 'is_active'],
                     ],
                 ]);
    }
}
