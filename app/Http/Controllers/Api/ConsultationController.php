<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Consultation;
use App\Models\Appointment;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ConsultationController extends Controller
{
    // Afficher les consultations
    public function index(Request $request)
    {
        $user = $request->user();
        $role = $user->role?->name;

        $query = Consultation::with([
            'appointment.patient',
            'appointment.doctor'
        ]);

        if ($role === 'Admin') {
            // Admin voit toutes les consultations
        } elseif ($role === 'Médecin') {

            $doctor = $user->doctor;

            if (!$doctor) {
                return response()->json([
                    'success' => false,
                    'message' => 'Profil médecin introuvable.'
                ], 403);
            }

            $query->whereHas('appointment', function ($q) use ($doctor) {
                $q->where('doctor_id', $doctor->id);
            });

        } else {
            return response()->json([
                'success' => false,
                'message' => 'Accès refusé.'
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $query->latest()->get()
        ]);
    }

    // Ajouter une consultation
    public function store(Request $request)
    {
        $user = $request->user();
        $role = $user->role?->name;

        if (!in_array($role, ['Admin', 'Médecin'])) {
            return response()->json([
                'success' => false,
                'message' => 'Accès refusé.'
            ], 403);
        }

        $validated = $request->validate([
            'appointment_id' => [
                'required',
                'exists:appointments,id',
                Rule::unique('consultations', 'appointment_id'),
            ],
            'diagnosis' => 'nullable|string',
            'symptoms' => 'nullable|string',
            'treatment' => 'nullable|string',
            'prescription' => 'nullable|string',
            'consultation_date' => 'required|date',
        ]);

        $appointment = Appointment::findOrFail(
            $validated['appointment_id']
        );

        if ($role === 'Médecin') {
            $doctor = $user->doctor;

            if (!$doctor || $appointment->doctor_id !== $doctor->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Accès refusé. Ce rendez-vous ne vous appartient pas.'
                ], 403);
            }
        }

        $consultation = Consultation::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Consultation ajoutée avec succès.',
            'data' => $consultation->load([
                'appointment.patient',
                'appointment.doctor'
            ])
        ], 201);
    }

    // Afficher une consultation
    public function show(Request $request, Consultation $consultation)
    {
        $user = $request->user();
        $role = $user->role?->name;

        if ($role === 'Médecin') {
            $doctor = $user->doctor;

            if (
                !$doctor ||
                $consultation->appointment->doctor_id !== $doctor->id
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Accès refusé. Cette consultation ne vous appartient pas.'
                ], 403);
            }

        } elseif ($role !== 'Admin') {

            return response()->json([
                'success' => false,
                'message' => 'Accès refusé.'
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $consultation->load([
                'appointment.patient',
                'appointment.doctor'
            ])
        ]);
    }

    // Modifier une consultation
    public function update(Request $request, Consultation $consultation)
    {
        $user = $request->user();
        $role = $user->role?->name;

        if ($role === 'Médecin') {
            $doctor = $user->doctor;

            if (
                !$doctor ||
                $consultation->appointment->doctor_id !== $doctor->id
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Accès refusé. Cette consultation ne vous appartient pas.'
                ], 403);
            }

            // Le médecin ne peut pas changer appointment_id
            $validated = $request->validate([
                'diagnosis' => 'sometimes|nullable|string',
                'symptoms' => 'sometimes|nullable|string',
                'treatment' => 'sometimes|nullable|string',
                'prescription' => 'sometimes|nullable|string',
                'consultation_date' => 'sometimes|required|date',
            ]);

        } elseif ($role === 'Admin') {

            $validated = $request->validate([
                'appointment_id' => [
                    'sometimes',
                    'required',
                    'exists:appointments,id',
                    Rule::unique('consultations', 'appointment_id')
                        ->ignore($consultation->id),
                ],
                'diagnosis' => 'sometimes|nullable|string',
                'symptoms' => 'sometimes|nullable|string',
                'treatment' => 'sometimes|nullable|string',
                'prescription' => 'sometimes|nullable|string',
                'consultation_date' => 'sometimes|required|date',
            ]);

        } else {
            return response()->json([
                'success' => false,
                'message' => 'Accès refusé.'
            ], 403);
        }

        $consultation->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Consultation modifiée avec succès.',
            'data' => $consultation->fresh()->load([
                'appointment.patient',
                'appointment.doctor'
            ])
        ]);
    }

    // Supprimer une consultation
    public function destroy(Request $request, Consultation $consultation)
    {
        if ($request->user()->role?->name !== 'Admin') {
            return response()->json([
                'success' => false,
                'message' => 'Accès refusé. Seul l’Admin peut supprimer une consultation.'
            ], 403);
        }

        $consultation->delete();

        return response()->json([
            'success' => true,
            'message' => 'Consultation supprimée avec succès.'
        ]);
    }
}
