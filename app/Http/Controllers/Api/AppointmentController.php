<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Notifications\AppointmentNotification;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AppointmentController extends Controller
{
    // Vérifier les conflits de rendez-vous
    private function checkConflict(
        $patientId,
        $doctorId,
        $date,
        $time,
        $ignoreId = null
    ) {
        $query = Appointment::whereDate('appointment_date', $date)
            ->whereTime('appointment_time', $time)
            ->where('status', '!=', 'Annulé');

        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }

        $doctorConflict = (clone $query)
            ->where('doctor_id', $doctorId)
            ->exists();

        if ($doctorConflict) {
            return 'Ce médecin a déjà un rendez-vous à cette date et cette heure.';
        }

        $patientConflict = (clone $query)
            ->where('patient_id', $patientId)
            ->exists();

        if ($patientConflict) {
            return 'Ce patient a déjà un rendez-vous à cette date et cette heure.';
        }

        return null;
    }

    // Envoyer une notification au médecin et au patient
    private function sendAppointmentNotification($appointment, $message)
    {
        $appointment->loadMissing([
            'patient.user',
            'doctor.user'
        ]);

        $notification = new AppointmentNotification(
            $appointment,
            $message
        );

        $doctorUser = $appointment->doctor?->user;
        $patientUser = $appointment->patient?->user;

        if ($doctorUser) {
            $doctorUser->notify($notification);
        }

        if ($patientUser && (!$doctorUser || $patientUser->id !== $doctorUser->id)) {
            $patientUser->notify($notification);
        }
    }

    // Afficher les rendez-vous
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Appointment::with(['patient', 'doctor']);

        if ($user->role?->name === 'Médecin') {
            $doctor = $user->doctor;

            if (!$doctor) {
                return response()->json([
                    'success' => false,
                    'message' => 'Profil médecin introuvable.'
                ], 403);
            }

            $query->where('doctor_id', $doctor->id);
        }

        if ($user->role?->name === 'Patient') {
            $patient = $user->patient;

            if (!$patient) {
                return response()->json([
                    'success' => false,
                    'message' => 'Profil patient introuvable.'
                ], 403);
            }

            $query->where('patient_id', $patient->id);
        }

        return response()->json([
            'success' => true,
            'data' => $query->latest()->get()
        ]);
    }

    // Ajouter un rendez-vous
    public function store(Request $request)
    {
        $user = $request->user();

        if (!in_array($user->role?->name, ['Admin', 'Réceptionniste'])) {
            return response()->json([
                'success' => false,
                'message' => 'Accès refusé.'
            ], 403);
        }

        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'doctor_id' => 'required|exists:doctors,id',
            'appointment_date' => 'required|date',
            'appointment_time' => 'required|date_format:H:i',
            'status' => [
                'sometimes',
                Rule::in(['En attente', 'Confirmé', 'Terminé', 'Annulé']),
            ],
            'reason' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $status = $validated['status'] ?? 'En attente';

        if ($status !== 'Annulé') {
            $conflict = $this->checkConflict(
                $validated['patient_id'],
                $validated['doctor_id'],
                $validated['appointment_date'],
                $validated['appointment_time']
            );

            if ($conflict) {
                return response()->json([
                    'success' => false,
                    'message' => $conflict
                ], 422);
            }
        }

        $appointment = Appointment::create($validated);

        $appointment->load(['patient', 'doctor.user']);

        $this->sendAppointmentNotification(
            $appointment,
            'Un nouveau rendez-vous a été ajouté.'
        );

        return response()->json([
            'success' => true,
            'message' => 'Rendez-vous ajouté avec succès.',
            'data' => $appointment
        ], 201);
    }

    // Afficher un rendez-vous
    public function show(Request $request, Appointment $appointment)
    {
        $user = $request->user();
        $role = $user->role?->name;

        if ($role === 'Médecin') {
            $doctor = $user->doctor;

            if (!$doctor || $appointment->doctor_id != $doctor->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Accès refusé. Ce rendez-vous ne vous appartient pas.'
                ], 403);
            }
        }

        if ($role === 'Patient') {
            $patient = $user->patient;

            if (!$patient || $appointment->patient_id != $patient->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Accès refusé. Ce rendez-vous ne vous appartient pas.'
                ], 403);
            }
        }

        return response()->json([
            'success' => true,
            'data' => $appointment->load(['patient', 'doctor'])
        ]);
    }

    // Modifier un rendez-vous
    public function update(Request $request, Appointment $appointment)
    {
        $user = $request->user();
        $role = $user->role?->name;

        if ($role === 'Médecin') {
            $doctor = $user->doctor;

            if (!$doctor || $appointment->doctor_id != $doctor->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Accès refusé. Ce rendez-vous ne vous appartient pas.'
                ], 403);
            }

            $validated = $request->validate([
                'status' => [
                    'sometimes',
                    'required',
                    Rule::in(['En attente', 'Confirmé', 'Terminé', 'Annulé']),
                ],
                'notes' => 'sometimes|nullable|string',
            ]);

        } elseif (in_array($role, ['Admin', 'Réceptionniste'])) {

            $validated = $request->validate([
                'patient_id' => 'sometimes|required|exists:patients,id',
                'doctor_id' => 'sometimes|required|exists:doctors,id',
                'appointment_date' => 'sometimes|required|date',
                'appointment_time' => 'sometimes|required|date_format:H:i',
                'status' => [
                    'sometimes',
                    'required',
                    Rule::in(['En attente', 'Confirmé', 'Terminé', 'Annulé']),
                ],
                'reason' => 'sometimes|nullable|string',
                'notes' => 'sometimes|nullable|string',
            ]);

        } else {
            return response()->json([
                'success' => false,
                'message' => 'Accès refusé.'
            ], 403);
        }

        $oldStatus = $appointment->status;

        $patientId = $validated['patient_id'] ?? $appointment->patient_id;
        $doctorId = $validated['doctor_id'] ?? $appointment->doctor_id;

        $date = $validated['appointment_date']
            ?? $appointment->appointment_date->format('Y-m-d');

        $time = $validated['appointment_time']
            ?? $appointment->appointment_time;

        $status = $validated['status'] ?? $appointment->status;

        if ($status !== 'Annulé') {
            $conflict = $this->checkConflict(
                $patientId,
                $doctorId,
                $date,
                $time,
                $appointment->id
            );

            if ($conflict) {
                return response()->json([
                    'success' => false,
                    'message' => $conflict
                ], 422);
            }
        }

        $appointment->update($validated);
        $appointment->refresh();

        if ($oldStatus !== $appointment->status) {
            $this->sendAppointmentNotification(
                $appointment,
                'Le statut de votre rendez-vous a été modifié : '
                    . $appointment->status
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Rendez-vous modifié avec succès.',
            'data' => $appointment->load(['patient', 'doctor'])
        ]);
    }

    // Supprimer un rendez-vous sans perdre son historique
    public function destroy(Appointment $appointment)
    {
        if (
            $appointment->consultation()->exists()
            || $appointment->invoice()->exists()
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Impossible de supprimer ce rendez-vous car il possède une consultation ou une facture associée.'
            ], 422);
        }

        $appointment->delete();

        return response()->json([
            'success' => true,
            'message' => 'Rendez-vous supprimé avec succès.'
        ]);
    }
}
