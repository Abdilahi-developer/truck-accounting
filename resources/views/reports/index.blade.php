@extends('layouts.app')
@section('content')
<div class="space-y-4">
    <div><h1 class="text-xl font-semibold tracking-tight">Reports</h1><p class="text-sm text-ink-muted mt-0.5">Driver settlements, profit, broker performance, IFTA, 1099</p></div>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
        <a href="{{ route('reports.profit') }}" class="surface-card p-5 hover:shadow-lift transition-shadow">
            <h3 class="section-title">Profit Report</h3>
            <p class="section-sub mt-1">Revenue, driver pay, expenses, net margin by week/month, by truck, driver, broker</p>
        </a>
        <a href="{{ route('reports.ifta') }}" class="surface-card p-5 hover:shadow-lift transition-shadow">
            <h3 class="section-title">IFTA Quarterly</h3>
            <p class="section-sub mt-1">Miles + fuel gallons per state per quarter — ready for your accountant</p>
        </a>
        <a href="{{ route('reports.ten99') }}" class="surface-card p-5 hover:shadow-lift transition-shadow">
            <h3 class="section-title">1099-NEC Summary</h3>
            <p class="section-sub mt-1">Year-end nonemployee compensation for owner operators ($600+ threshold)</p>
        </a>
    </div>
</div>
@endsection
