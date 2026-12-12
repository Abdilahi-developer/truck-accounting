@extends('layouts.app')
@section('content')
<div class="space-y-4">
    <div class="flex items-end justify-between">
        <div><h1 class="text-xl font-semibold tracking-tight">Expenses</h1><p class="text-sm text-ink-muted mt-0.5">{{ money($total) }} total in current view</p></div>
        <a href="{{ route('expenses.create') }}" class="btn-primary btn-sm">+ Add Expense</a>
    </div>
    <form method="GET" class="surface-card p-3 flex flex-wrap gap-2">
        <select name="category" class="input h-9 w-auto"><option value="">All categories</option>@foreach ($categories as $c)<option value="{{ $c->value }}">{{ $c->label() }}</option>@endforeach</select>
        <select name="truck_id" class="input h-9 w-auto"><option value="">All trucks</option>@foreach ($trucks as $t)<option value="{{ $t->id }}">Unit {{ $t->unit_number }}</option>@endforeach</select>
        <input type="date" name="from" class="input h-9" placeholder="From">
        <input type="date" name="to" class="input h-9" placeholder="To">
        <button class="btn-secondary btn-sm">Filter</button>
    </form>
    <div class="surface-card overflow-hidden">
        @if ($expenses->isEmpty())
            <x-ui.empty-state icon="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" title="No expenses" description="Track fuel, repairs, insurance, tolls, permits per truck." />
        @else
            <div class="overflow-x-auto"><table class="data-table">
                <thead><tr><th>Date</th><th>Category</th><th>Description</th><th>Truck</th><th>State</th><th class="text-right">Amount</th><th></th></tr></thead>
                <tbody>
                    @foreach ($expenses as $exp)
                        <tr>
                            <td class="text-ink-muted">{{ $exp->incurred_on->format('M j, Y') }}</td>
                            <td><x-ui.chip variant="neutral">{{ $exp->category->label() }}</x-ui.chip></td>
                            <td class="text-ink-muted">{{ $exp->description ?? '—' }}</td>
                            <td>{{ $exp->truck?->unit_number ?? '—' }}</td>
                            <td class="text-ink-muted">{{ $exp->state ?? '—' }}</td>
                            <td class="text-right tabular-nums font-medium">{{ money($exp->amount_cents) }}</td>
                            <td><a href="{{ route('expenses.edit', $exp) }}" class="btn-ghost btn-sm">Edit</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            <div class="px-5 py-3 border-t border-border/60">{{ $expenses->links() }}</div>
        @endif
    </div>
</div>
@endsection
