<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLeadRequest;
use App\Http\Resources\LeadResource;
use App\Filters\Lead\LeadFilter;
use App\Models\Lead;
use App\Services\LeadScoringService;
use App\Services\ProjectAnalysisService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LeadController extends Controller
{
    public function __construct(
        private readonly LeadScoringService     $scoringService,
        private readonly ProjectAnalysisService $analysisService,
    ) {}

    public function index(Request $request, LeadFilter $filter): AnonymousResourceCollection
    {
        $leads = Lead::filter($filter)
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return LeadResource::collection($leads);
    }

    public function store(StoreLeadRequest $request): JsonResponse
    {
        $lead = Lead::create($request->validated());

        $this->scoringService->score($lead);

        $analysis = $lead->description
            ? $this->analysisService->analyze($lead->description)
            : null;

        return (new LeadResource($lead))
            ->additional([
                'message'  => 'Lead created successfully.',
                'analysis' => $analysis,
            ])
            ->response()
            ->setStatusCode(201);
    }
}
