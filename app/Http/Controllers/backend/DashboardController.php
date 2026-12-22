<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Services\DashboardStats;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $stats = new DashboardStats(
            auth()->user(),
            (string) $request->query('period', $request->filled('date') ? 'day' : 'month'),
            $request->query('date') ? (string) $request->query('date') : null,
            $request->query('from') ? (string) $request->query('from') : null,
            $request->query('to') ? (string) $request->query('to') : null
        );

        return view('backend.pages.dashboard.index', [
            'stats' => $stats,
            'period' => $stats->period(),
            'periods' => DashboardStats::PERIODS,
            'boxes' => $stats->boxes(),
            'charts' => $stats->charts(),
            'lists' => $stats->lists(),
        ]);
    }
}
