<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReverseExpenseRequest;
use App\Http\Requests\Admin\StoreExpenseRequest;
use App\Models\Event;
use App\Models\Expense;
use App\Services\ContributionStatistics;
use App\Services\ExpenseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(Event $event, ContributionStatistics $statistics): View
    {
        Gate::authorize('manageExpenses', $event);

        return view('admin.expenses.index', [
            'event' => $event,
            'totals' => $statistics->totals($event),
            'expenses' => $event->expenses()->with(['recorder:id,name', 'reverser:id,name'])->latest('spent_on')->latest('id')->get(),
        ]);
    }

    public function store(StoreExpenseRequest $request, Event $event, ExpenseService $expenses): RedirectResponse
    {
        $result = $expenses->record($event, $request->user(), $request->validated());

        return redirect()->route('admin.events.expenses.index', $event)->with(
            $result['duplicate'] ? 'status' : 'success',
            $result['duplicate'] ? 'Matumizi haya yalisharekodiwa.' : 'Matumizi yamerekodiwa.',
        );
    }

    public function reverse(ReverseExpenseRequest $request, Expense $expense, ExpenseService $expenses): RedirectResponse
    {
        $expense = $expenses->reverse($expense, $request->user(), $request->validated('reason'));

        return redirect()->route('admin.events.expenses.index', $expense->event)->with('success', 'Matumizi yamebatilishwa.');
    }
}
