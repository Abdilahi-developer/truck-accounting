<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\LoadStatus;
use App\Models\Document;
use App\Models\Load;
use App\Services\Market\DieselPriceService;
use App\Services\Money\AgingService;
use App\Services\Money\LoadCalculator;
use App\Services\Money\ProfitReporter;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

final class DashboardController extends Controller
{
    public function __construct(
        private readonly AgingService $aging,
        private readonly ProfitReporter $profit,
        private readonly DieselPriceService $diesel,
        private readonly LoadCalculator $calculator,
    ) {}

    public function index(Request $request)
    {
        $weekStart = Carbon::now()->startOfWeek();
        $weekEnd   = Carbon::now()->endOfWeek();

        // This week's revenue + profit
        $summary = $this->profit->summary($weekStart, $weekEnd);

        // Loads in progress
        $activeLoads = Load::query()
            ->active()
            ->with(['broker', 'driver', 'truck'])
            ->orderBy('pickup_at')
            ->limit(8)
            ->get();

        // Unpaid + overdue totals
        $outstanding = $this->aging->totalOutstandingCents();
        $overdue     = $this->aging->totalOverdueCents();
        $overdueInvoices = Load::query()
            ->whereHas('invoice', fn ($q) => $q->where('status', \App\Enums\InvoiceStatus::Overdue))
            ->with('broker', 'invoice')
            ->limit(5)
            ->get();

        // Cash owed to me = outstanding (factoring advances already counted as payments)
        $cashOwed = $outstanding;

        // Expiring documents (60/30/7 days)
        $expiringDocs = Document::query()
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '<=', now()->addDays(60))
            ->orderBy('expiry_date')
            ->limit(10)
            ->with('documentable')
            ->get();

        // Top lanes this week
        $topLanes = Load::query()
            ->active()
            ->selectRaw('pickup_state, delivery_state, COUNT(*) as count, AVG(rate_cents) as avg_rate')
            ->groupBy('pickup_state', 'delivery_state')
            ->orderByDesc('count')
            ->limit(5)
            ->get();

        // Diesel price
        $dieselCpg = $this->diesel->latestCentsPerGallon();

        return view('dashboard.index', [
            'summary'         => $summary,
            'activeLoads'     => $activeLoads,
            'outstandingCents'=> $outstanding,
            'overdueCents'    => $overdue,
            'cashOwedCents'   => $cashOwed,
            'overdueInvoices' => $overdueInvoices,
            'expiringDocs'    => $expiringDocs,
            'topLanes'        => $topLanes,
            'dieselCpg'       => $dieselCpg,
            'overdueCount'    => (int) \App\Models\Invoice::where('status', \App\Enums\InvoiceStatus::Overdue)->count(),
            'weekStart'       => $weekStart,
            'weekEnd'         => $weekEnd,
        ]);
    }
}
