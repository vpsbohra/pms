<?php

namespace App\Http\Controllers;

use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Routing\Controller;


class PaymentController extends Controller
{

    public function __construct()
    {
        $this->middleware('permission:Read Payment')->only(['index', 'show']);
        $this->middleware('permission:Create Payment')->only(['create', 'store']);
        $this->middleware('permission:Edit Payment')->only(['edit', 'update']);
        $this->middleware('permission:Delete Payment')->only(['destroy', 'bulkDestroy']);
    }
    public function page()
    {
        $leads = Lead::query()
            ->where('status', LeadStatus::CONVERTED->value)
            ->with('techManager:id,name')
            ->orderByDesc('updated_at')
            ->get(['id','job_title','client_name','portal','profile','tech_manager_id','status']);

        return view('payments.index', compact('leads'));
    }

    /**
     * List payments for a lead (JSON)
     */
    public function index(Lead $lead)
    {
        $payments = $lead->payments()
            ->with('creator:id,name')
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'ok'       => true,
            'lead_id'  => $lead->id,
            'can_add'  => $lead->status === LeadStatus::CONVERTED->value, // business rule
            'total'    => (float) $lead->payments()->sum('amount'),
            'payments' => $payments,
        ]);
    }

    /**
     * Create payment (JSON)
     */
    public function store(Request $request, Lead $lead)
    {
        // Only for converted leads (remove/adjust if you want to allow earlier)
        if ($lead->status !== LeadStatus::CONVERTED->value) {
            return response()->json([
                'ok' => false,
                'message' => 'Only converted leads can have payments recorded.'
            ], 422);
        }

        $data = $request->validate([
            'amount'         => ['required', 'numeric', 'min:0.01'],
            'payment_date'   => ['required', 'date'],
            'payment_method' => ['required', 'string', 'max:50'],
            'status'         => ['required', Rule::in(['pending','completed','failed','refunded'])],
            'reference'      => ['nullable', 'string', 'max:120'],
            'notes'          => ['nullable', 'string', 'max:5000'],
        ]);

        $payment = $lead->payments()->create($data + [
            'created_by' => optional($request->user())->id,
        ]);

        return response()->json([
            'ok'      => true,
            'payment' => $payment->load('creator:id,name'),
            'total'   => (float) $lead->payments()->sum('amount'),
        ]);
    }

    /**
     * Update payment (JSON)
     */
    public function update(Request $request, Lead $lead, Payment $payment)
    {
        abort_unless($payment->lead_id === $lead->id, 404);

        $data = $request->validate([
            'amount'         => ['required', 'numeric', 'min:0.01'],
            'payment_date'   => ['required', 'date'],
            'payment_method' => ['required', 'string', 'max:50'],
            'status'         => ['required', Rule::in(['pending','completed','failed','refunded'])],
            'reference'      => ['nullable', 'string', 'max:120'],
            'notes'          => ['nullable', 'string', 'max:5000'],
        ]);

        $payment->update($data);

        return response()->json([
            'ok'      => true,
            'payment' => $payment->fresh()->load('creator:id,name'),
            'total'   => (float) $lead->payments()->sum('amount'),
        ]);
    }

    /**
     * Delete payment (JSON)
     */
    public function destroy(Lead $lead, Payment $payment)
    {
        abort_unless($payment->lead_id === $lead->id, 404);

        $payment->delete();

        return response()->json([
            'ok'    => true,
            'total' => (float) $lead->payments()->sum('amount'),
        ]);
    }
}
