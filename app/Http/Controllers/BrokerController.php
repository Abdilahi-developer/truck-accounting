<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Broker;
use App\Models\Document;
use App\Models\Load;
use Illuminate\Http\Request;

final class BrokerController extends Controller
{
    public function index(Request $request)
    {
        $brokers = Broker::query()
            ->withCount(['loads', 'invoices'])
            ->when($request->input('q'), fn ($q, $s) => $q->where('name', 'like', "%{$s}%")->orWhere('mc_number', 'like', "%{$s}%"))
            ->when($request->input('rating'), fn ($q, $r) => $q->where('rating', $r))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('brokers.index', ['brokers' => $brokers, 'filters' => $request->only(['q', 'rating'])]);
    }

    public function create()
    {
        return view('brokers.form', ['broker' => new Broker()]);
    }

    public function store(Request $request)
    {
        $broker = Broker::create($this->validateBroker($request));
        return redirect()->route('brokers.show', $broker)->with('toast', ['type' => 'success', 'message' => "Broker {$broker->name} created."]);
    }

    public function show(Broker $broker)
    {
        $broker->load(['factoringCompany']);
        $loads = $broker->loads()->with(['driver', 'invoice'])->latest('pickup_at')->limit(15)->get();
        $invoices = $broker->invoices()->latest()->limit(15)->get();
        $outstanding = $broker->outstandingBalanceCents();
        $avgDays = $broker->avgDaysToPay();

        return view('brokers.show', compact('broker', 'loads', 'invoices', 'outstanding', 'avgDays'));
    }

    public function edit(Broker $broker)
    {
        return view('brokers.form', ['broker' => $broker]);
    }

    public function update(Request $request, Broker $broker)
    {
        $broker->update($this->validateBroker($request));
        return redirect()->route('brokers.show', $broker)->with('toast', ['type' => 'success', 'message' => 'Broker updated.']);
    }

    /**
     * Shared validation. Booleans come from $request->boolean() so an
     * UNCHECKED checkbox reliably clears the flag (absent key = false).
     */
    private function validateBroker(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'mc_number' => ['nullable', 'string', 'max:20'],
            'dot_number' => ['nullable', 'string', 'max:20'],
            'contact_name' => ['nullable', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:24'],
            'email' => ['nullable', 'email', 'max:120'],
            'payment_terms_days' => ['required', 'integer', 'min:0', 'max:120'],
            'rating' => ['required', 'in:good,watch,blocked'],
            'credit_limit_dollars' => ['nullable', 'numeric', 'min:0'],
            'quick_pay_fee_percent' => ['nullable', 'integer', 'min:0', 'max:10'],
            'factoring_company_id' => ['nullable', 'exists:factoring_companies,id'],
            'notes' => ['nullable', 'string'],
            'address' => ['nullable', 'string'],
        ]);

        $data['credit_limit_cents'] = isset($data['credit_limit_dollars'])
            ? (int) round(((float) $data['credit_limit_dollars']) * 100)
            : null;
        unset($data['credit_limit_dollars']);

        $data['quick_pay_available'] = $request->boolean('quick_pay_available');
        $data['factoring_approved'] = $request->boolean('factoring_approved');

        return $data;
    }

    public function destroy(Broker $broker)
    {
        $broker->delete();
        return redirect()->route('brokers.index')->with('toast', ['type' => 'warning', 'message' => "Broker deleted."]);
    }

    public function scorecard(Broker $broker)
    {
        $loads = $broker->loads()->with('invoice.payments')->latest()->get();
        $paidLoads = $loads->filter(fn ($l) => $l->invoice && $l->invoice->paid_at);

        $avgDays = $paidLoads->isNotEmpty()
            ? $paidLoads->avg(fn ($l) => $l->invoice->paid_at->diffInDays($l->invoice->issue_date))
            : null;

        $avgRate = $loads->avg('rate_cents');
        $avgRpm = $loads->avg(fn ($l) => $l->loaded_miles > 0 ? $l->rate_cents / $l->loaded_miles : 0);

        return view('brokers.scorecard', compact('broker', 'loads', 'avgDays', 'avgRate', 'avgRpm'));
    }
}
