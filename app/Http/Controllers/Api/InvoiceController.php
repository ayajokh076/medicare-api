<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Appointment;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;

class InvoiceController extends Controller
{
    // Afficher toutes les factures
    public function index()
    {
        $invoices = Invoice::with(['patient', 'appointment', 'payments'])
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $invoices
        ]);
    }

    // Ajouter une facture
    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'appointment_id' => 'nullable|exists:appointments,id',
            'invoice_number' => 'required|string|max:255|unique:invoices,invoice_number',
            'amount' => 'required|numeric|min:0.01',
            'invoice_date' => 'required|date',
            'due_date' => 'nullable|date|after_or_equal:invoice_date',
            'description' => 'nullable|string',
        ]);

        if (!empty($validated['appointment_id'])) {
            $appointment = Appointment::findOrFail(
                $validated['appointment_id']
            );

            if ($appointment->patient_id != $validated['patient_id']) {
                throw ValidationException::withMessages([
                    'appointment_id' => 'Ce rendez-vous ne correspond pas au patient sélectionné.'
                ]);
            }

            // Une seule facture par rendez-vous
            if (Invoice::where('appointment_id', $appointment->id)->exists()) {
                throw ValidationException::withMessages([
                    'appointment_id' => 'Une facture existe déjà pour ce rendez-vous.'
                ]);
            }
        }

        // Le paiement initial est toujours zéro
        $validated['paid_amount'] = 0;
        $validated['status'] = 'Non payée';

        $invoice = Invoice::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Facture créée avec succès.',
            'data' => $invoice->load(['patient', 'appointment', 'payments'])
        ], 201);
    }

    // Afficher une facture
    public function show(Invoice $invoice)
    {
        return response()->json([
            'success' => true,
            'data' => $invoice->load(['patient', 'appointment', 'payments'])
        ]);
    }

    // Modifier une facture
    public function update(Request $request, Invoice $invoice)
    {
        $validated = $request->validate([
            'patient_id' => 'sometimes|required|exists:patients,id',
            'appointment_id' => 'sometimes|nullable|exists:appointments,id',
            'invoice_number' => 'sometimes|required|string|max:255|unique:invoices,invoice_number,' . $invoice->id,
            'amount' => 'sometimes|required|numeric|min:0.01',
            'invoice_date' => 'sometimes|required|date',
            'due_date' => 'sometimes|nullable|date|after_or_equal:invoice_date',
            'description' => 'sometimes|nullable|string',
        ]);

        $patientId = $validated['patient_id'] ?? $invoice->patient_id;

        $appointmentId = array_key_exists('appointment_id', $validated)
            ? $validated['appointment_id']
            : $invoice->appointment_id;

        if ($appointmentId !== null) {
            $appointment = Appointment::findOrFail($appointmentId);

            if ($appointment->patient_id != $patientId) {
                throw ValidationException::withMessages([
                    'appointment_id' => 'Ce rendez-vous ne correspond pas au patient sélectionné.'
                ]);
            }

            $existingInvoice = Invoice::where('appointment_id', $appointmentId)
                ->where('id', '!=', $invoice->id)
                ->exists();

            if ($existingInvoice) {
                throw ValidationException::withMessages([
                    'appointment_id' => 'Une autre facture existe déjà pour ce rendez-vous.'
                ]);
            }
        }

        // Empêcher de réduire le montant sous le total déjà payé
        if (isset($validated['amount'])) {
            $paidAmount = (int) round(
                (float) $invoice->payments()->sum('amount') * 100
            );

            $newAmount = (int) round(
                (float) $validated['amount'] * 100
            );

            if ($newAmount < $paidAmount) {
                throw ValidationException::withMessages([
                    'amount' => 'Le montant de la facture ne peut pas être inférieur au total déjà payé.'
                ]);
            }
        }

        $invoice->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Facture modifiée avec succès.',
            'data' => $invoice->fresh()->load(['patient', 'appointment', 'payments'])
        ]);
    }

    // Supprimer une facture sans perdre les paiements
    public function destroy(Invoice $invoice)
    {
        if ($invoice->payments()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Impossible de supprimer cette facture car elle possède des paiements associés.'
            ], 422);
        }

        DB::transaction(function () use ($invoice) {
            $invoice->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'Facture supprimée avec succès.'
        ]);
    }
}
