<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ExpenseCategory;
use App\Models\Driver;
use App\Models\Expense;
use App\Models\Truck;
use Illuminate\Http\Request;

final class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $query = Expense::query()->with(['truck', 'driver', 'loadRecord']);

        $query->when($request->input('category'), fn ($q, $c) => $q->where('category', $c));
        $query->when($request->input('truck_id'), fn ($q, $id) => $q->where('truck_id', $id));
        $query->when($request->input('from'), fn ($q, $d) => $q->where('incurred_on', '>=', $d));
        $query->when($request->input('to'), fn ($q, $d) => $q->where('incurred_on', '<=', $d));

        $expenses = $query->latest('incurred_on')->paginate(25)->withQueryString();
        $total = (int) $query->sum('amount_cents');
        $categories = ExpenseCategory::cases();
        $trucks = Truck::active()->orderBy('unit_number')->get();

        return view('expenses.index', compact('expenses', 'total', 'categories', 'trucks'));
    }

    public function create()
    {
        return view('expenses.form', [
            'expense'   => new Expense(),
            'trucks'    => Truck::active()->orderBy('unit_number')->get(),
            'drivers'   => Driver::active()->orderBy('name')->get(),
            'categories'=> ExpenseCategory::cases(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'truck_id' => ['nullable', 'exists:trucks,id'],
            'driver_id' => ['nullable', 'exists:drivers,id'],
            'load_id' => ['nullable', 'exists:loads,id'],
            'category' => ['required', 'string'],
            'description' => ['nullable', 'string', 'max:120'],
            'amount_dollars' => ['required', 'numeric', 'min:0.01'],
            'incurred_on' => ['required', 'date'],
            'state' => ['nullable', 'string', 'size:2'],
            'fuel_gallons' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);
        $data['amount_cents'] = (int) round(((float) $data['amount_dollars']) * 100);
        $data['created_by'] = auth()->id();
        unset($data['amount_dollars']);

        Expense::create($data);
        return redirect()->route('expenses.index')->with('toast', ['type' => 'success', 'message' => "Expense recorded."]);
    }

    public function edit(Expense $expense)
    {
        return view('expenses.form', [
            'expense'   => $expense,
            'trucks'    => Truck::active()->orderBy('unit_number')->get(),
            'drivers'   => Driver::active()->orderBy('name')->get(),
            'categories'=> ExpenseCategory::cases(),
        ]);
    }

    public function update(Request $request, Expense $expense)
    {
        $data = $request->validate([
            'truck_id' => ['nullable', 'exists:trucks,id'],
            'driver_id' => ['nullable', 'exists:drivers,id'],
            'category' => ['required', 'string'],
            'description' => ['nullable', 'string', 'max:120'],
            'amount_dollars' => ['required', 'numeric', 'min:0.01'],
            'incurred_on' => ['required', 'date'],
            'state' => ['nullable', 'string', 'size:2'],
            'fuel_gallons' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);
        $data['amount_cents'] = (int) round(((float) $data['amount_dollars']) * 100);
        unset($data['amount_dollars']);
        $expense->update($data);
        return redirect()->route('expenses.index')->with('toast', ['type' => 'success', 'message' => "Expense updated."]);
    }

    public function destroy(Expense $expense)
    {
        $expense->delete();
        return back()->with('toast', ['type' => 'warning', 'message' => "Expense deleted."]);
    }
}
