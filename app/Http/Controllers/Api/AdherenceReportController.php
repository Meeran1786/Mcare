<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AdherenceReport;
use Illuminate\Http\Request;

/** Data for the shareable adherence report; the app turns it into a PDF. */
class AdherenceReportController extends Controller
{
    public function show(Request $request)
    {
        $days = (int) ($request->validate(['days' => 'nullable|integer|in:7,30,90'])['days'] ?? 30);

        return response()->json(['success' => true, 'data' => AdherenceReport::build($request->user(), $days)]);
    }
}
