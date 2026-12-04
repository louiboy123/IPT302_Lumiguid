<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoanController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'type' => ['nullable', 'in:daily,weekly,monthly'],
        ]);
        $selectedType = $validated['type'] ?? null;

        $loans = Loan::query()
            ->with('debtor')
            ->withSum('paymentSchedules as outstanding_balance', 'balance')
            ->when($selectedType, function (Builder $query) use ($selectedType): void {
                $query->where('type', $selectedType);
            })
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('loans.index', [
            'loans' => $loans,
            'selectedType' => $selectedType,
        ]);
    }

    public function show(Loan $loan): View
    {
        $loan->load('debtor');

        $payments = Payment::query()
            ->whereHas('paidPaymentSchedules.paymentSchedule', function (Builder $query) use ($loan): void {
                $query->where('loan_id', $loan->getKey());
            })
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->paginate(25);

        return view('loans.show', [
            'loan' => $loan,
            'payments' => $payments,
        ]);
    }
}
