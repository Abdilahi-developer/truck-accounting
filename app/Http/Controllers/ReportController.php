<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Settlement;
use App\Services\Money\ProfitReporter;
use App\Services\Money\SettlementCalculator;
use App\Services\Tax\IftaService;
use App\Services\Tax\Ten99Service;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

final class ReportController extends Controller
{
    public function __construct(
        private readonly ProfitReporter $profit,
        private readonly IftaService $ifta,
        private readonly Ten99Service $ten99,
    ) {}

    public function index()
    {
        return view('reports.index');
    }

    public function profit(Request $request)
    {
        // Parse to Carbon — ProfitReporter::summary() requires DateTimeInterface, not strings.
        $from = \Illuminate\Support\Carbon::parse($request->input('from', now()->startOfMonth()->toDateString()))->startOfDay();
        $to   = \Illuminate\Support\Carbon::parse($request->input('to', now()->toDateString()))->endOfDay();

        $summary   = $this->profit->summary($from, $to);
        $byTruck   = $this->profit->byTruck($from, $to);
        $byDriver  = $this->profit->byDriver($from, $to);
        $byBroker  = $this->profit->byBroker($from, $to);

        return view('reports.profit', compact('summary', 'byTruck', 'byDriver', 'byBroker', 'from', 'to'));
    }

    public function ifta(Request $request)
    {
        $year    = (int) $request->input('year', now()->year);
        $quarter = (int) $request->input('quarter', (int) ceil(now()->month / 3));

        $summary = $this->ifta->quarterlySummary($year, $quarter);

        return view('reports.ifta', compact('summary', 'year', 'quarter'));
    }

    public function ten99(Request $request)
    {
        $year = (int) $request->input('year', now()->year - (now()->month <= 3 ? 1 : 0));

        $summary = $this->ten99->yearlySummary($year);

        return view('reports.ten99', compact('summary', 'year'));
    }

    public function settlementPdf(Settlement $settlement, SettlementCalculator $calc)
    {
        $lineItems = $calc->lineItems($settlement);
        $pdf = Pdf::loadView('reports.settlement-pdf', compact('settlement', 'lineItems'));
        return $pdf->download($settlement->number . '.pdf');
    }
}
