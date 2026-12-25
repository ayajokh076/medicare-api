<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    // Recalculer le montant payé et le statut de la facture
    private function updateInvoiceStatus(Invoice $invoice): void
    {
        $paidAmount = Payment::where('invoice_id', $invoice->id)
            ->sum('amount');

        $paid = (int) round((float) $paidAmount * 100);
        $total = (int) round((float) $invoice->amount * 100);

        if ($paid > $total) {
            throw ValidationException::withMessages([
                'amount' => 'Le montant total des paiements dépasse le montant de la facture.'
            ]);
        }

        if ($paid === 0) {
            $status = 'Non payée';
        } elseif ($paid < $total) {
            $status = 'Partiellement payée';
        } else {
            $status = 'Payée';
        }

        $invoice->update([
            'paid_amount' => number_format($paid / 100, 2, '.', ''),
            'status' => $status,
        ]);
    }

    // Afficher tous les paiements
    public function index()
    {
        $payments = Payment::with('invoice.patient')
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $payments
        ]);
    }

    // Ajouter un paiement
    public function store(Request $request)
    {
        $validated = $request->validate([
            'invoice_id' => 'required|exists:invoices,id',
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:Espèces,Carte bancaire,Virement',
            'payment_date' => 'required|date',
            'reference' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $payment = DB::transaction(function () use ($validated) {

            $invoice = Invoice::whereKey($validated['invoice_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $currentPaid = Payment::where('invoice_id', $invoice->id)
                ->sum('amount');

            $newPaid = (int) round((float) $currentPaid * 100)
                + (int) round((float) $validated['amount'] * 100);

            $total = (int) round((float) $invoice->amount * 100);

            if ($newPaid > $total) {
                throw ValidationException::withMessages([
                    'amount' => 'Le paiement dépasse le montant restant de la facture.'
                ]);
            }

            $payment = Payment::create($validated);

            $this->updateInvoiceStatus($invoice);

            return $payment;
        });

        return response()->json([
            'success' => true,
            'message' => 'Paiement enregistré avec succès.',
            'data' => $payment->load('invoice.patient')
        ], 201);
    }

    // Afficher un paiement
    public function show(Payment $payment)
    {
        return response()->json([
            'success' => true,
            'data' => $payment->load('invoice.patient')
        ]);
    }

    // Modifier un paiement
    public function update(Request $request, Payment $payment)
    {
        $validated = $request->validate([
            'invoice_id' => 'sometimes|required|exists:invoices,id',
            'amount' => 'sometimes|required|numeric|min:0.01',
            'payment_method' => 'sometimes|required|in:Espèces,Carte bancaire,Virement',
            'payment_date' => 'sometimes|required|date',
            'reference' => 'sometimes|nullable|string|max:255',
            'notes' => 'sometimes|nullable|string',
        ]);

        $payment = DB::transaction(function () use ($validated, $payment) {

            $lockedPayment = Payment::whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            $oldInvoiceId = $lockedPayment->invoice_id;
            $newInvoiceId = $validated['invoice_id'] ?? $oldInvoiceId;

            $invoiceIds = collect([$oldInvoiceId, $newInvoiceId])
                ->unique()
                ->sort()
                ->values();

            $invoices = Invoice::whereIn('id', $invoiceIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $targetInvoice = $invoices->get($newInvoiceId);

            if (!$targetInvoice) {
                throw ValidationException::withMessages([
                    'invoice_id' => 'Facture introuvable.'
                ]);
            }

            $currentPaid = Payment::where('invoice_id', $newInvoiceId)
                ->where('id', '!=', $lockedPayment->id)
                ->sum('amount');

            $newAmount = $validated['amount'] ?? $lockedPayment->amount;

            $newPaid = (int) round((float) $currentPaid * 100)
                + (int) round((float) $newAmount * 100);

            $total = (int) round((float) $targetInvoice->amount * 100);

            if ($newPaid > $total) {
                throw ValidationException::withMessages([
                    'amount' => 'Le paiement dépasse le montant restant de la facture.'
                ]);
            }

            $lockedPayment->update($validated);

            foreach ($invoices as $invoice) {
                $this->updateInvoiceStatus($invoice);
            }

            return $lockedPayment;
        });

        return response()->json([
            'success' => true,
            'message' => 'Paiement modifié avec succès.',
            'data' => $payment->load('invoice.patient')
        ]);
    }

    // Supprimer un paiement
    public function destroy(Payment $payment)
    {
        return response()->json([
            'success' => false,
            'message' => 'La suppression des paiements est désactivée afin de préserver l’historique financier.'
        ], 422);
    }
}
