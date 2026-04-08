<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BookingController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $bookings = Booking::query()
            ->when($request->status,          fn ($q, $v) => $q->byStatus($v))
            ->when($request->boolean('upcoming'), fn ($q) => $q->upcoming())
            ->when($request->date,            fn ($q, $v) => $q->whereDate('start_at', $v))
            ->orderBy('start_at')
            ->paginate($request->integer('per_page', 15));

        return BookingResource::collection($bookings);
    }

    public function store(StoreBookingRequest $request): JsonResponse
    {
        $booking = Booking::create($request->validated());

        return (new BookingResource($booking))
            ->additional(['message' => 'Booking created successfully.'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Booking $booking): BookingResource
    {
        return new BookingResource($booking);
    }

    public function cancel(Booking $booking): JsonResponse
    {
        if ($booking->isCancelled()) {
            return response()->json(['message' => 'Booking is already cancelled.'], 422);
        }

        $booking->update(['status' => Booking::STATUS_CANCELLED]);

        return (new BookingResource($booking))
            ->additional(['message' => 'Booking cancelled successfully.'])
            ->response();
    }
}
