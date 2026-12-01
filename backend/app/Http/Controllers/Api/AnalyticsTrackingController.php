<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Analytics\AnalyticsEventIngestionService;
use Illuminate\Http\Request;

class AnalyticsTrackingController extends Controller
{
    public function store(Request $request, AnalyticsEventIngestionService $ingestion)
    {
        return response()->json(['data' => $ingestion->ingest($request)], 201);
    }
}
