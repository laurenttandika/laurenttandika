<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CorrectPaymentRequest;
use App\Http\Requests\Admin\ReversePaymentRequest;
use App\Http\Requests\Admin\StorePaymentRequest;
use App\Models\Participant;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Participant $participant): View
    {
        Gate::authorize('view', $participant);

        $participant->load([
            'event',
            'member',
            'payments' => fn ($query) => $query->with(['recorder:id,name', 'reverser:id,name', 'replacedPayment:id,uuid,amount'])->latest('payment_date')->latest('id'),
        ]);

        return view('admin.payments.index', [
            'participant' => $participant,
            'event' => $participant->event,
            'summary' => $participant->contributionSummary(),
            'methods' => PaymentMethod::cases(),
        ]);
    }

    public function store(StorePaymentRequest $request, Participant $participant, PaymentService $payments): RedirectResponse
    {
        $result = $payments->record($participant, $request->user(), $request->paymentData());

        $message = $result['duplicate']
            ? 'Malipo haya yalisharekodiwa awali; hayakurudiwa.'
            : 'Mchango wa TZS '.number_format($result['payment']->amount).' umerekodiwa.';

        return redirect()->route('admin.participants.payments.index', $participant)
            ->with($result['duplicate'] ? 'status' : 'success', $message);
    }

    public function reverse(ReversePaymentRequest $request, Payment $payment, PaymentService $payments): RedirectResponse
    {
        $payment = $payments->reverse($payment, $request->user(), $request->validated('reason'));

        return redirect()->route('admin.participants.payments.index', $payment->participant)
            ->with('success', 'Malipo yamebatilishwa. Historia ya awali imehifadhiwa.');
    }

    public function correct(CorrectPaymentRequest $request, Payment $payment, PaymentService $payments): RedirectResponse
    {
        $replacement = $payments->correct($payment, $request->user(), $request->validated('reason'), $request->paymentData());

        return redirect()->route('admin.participants.payments.index', $replacement->participant)
            ->with('success', 'Malipo yamesahihishwa. Rekodi ya awali imebatilishwa na kuhifadhiwa kwenye historia.');
    }
}
