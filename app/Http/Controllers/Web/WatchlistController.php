<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\Monitoring\WatchlistService;
use Illuminate\Http\Request;

class WatchlistController extends Controller
{
    public function __construct(
        protected WatchlistService $service,
    ) {}

    public function index()
    {
        $summary = $this->service->getWatchlistSummary();

        return view('monitoring.watchlist.index', [
            'summary' => $summary,
            'watchlist' => $summary['items'],
        ]);
    }

    public function api()
    {
        return response()->json($this->service->getWatchlistSummary());
    }
}
