<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\FinanceControlCenterService;
use Illuminate\Http\Request;

final class AdminFinanceControlCenterController extends Controller
{
    public function __construct(private readonly FinanceControlCenterService $controlCenter) {}

    public function overview(Request $request)
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'currency' => ['nullable', 'string', 'size:3'],
        ]);

        return response()->json(['data' => $this->controlCenter->overview($filters)]);
    }
}
