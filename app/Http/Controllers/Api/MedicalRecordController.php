<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MedicalRecord;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MedicalRecordController extends Controller
{
    // Vérifier si le médecin peut accéder au dossier du patient
    private function canAccessPatient($user, $patientId): bool
    {
        $doctor = $user->doctor;

        if (!$doctor) {
            return false;
        }

        return $doctor->appointments()
            ->where('patient_id', $patientId)
            ->exists();
    }

    // Vérifier les permissions
    private function hasPermission($user): bool
    {
        return in_array($user->role?->name, ['Admin', 'Médecin']);
    }

    // Afficher les dossiers médicaux
    public function index(Request $request)
    {
        $user = $request->user();

        if (!$this->hasPermission($user)) {
            return response()->json([
                'success' => false,
                'message' => 'Accès refusé.'
            ], 403);
        }

        $query = MedicalRecord::with('patient');

        if ($user->role->name === 'Médecin') {
            $doctor = $user->doctor;

            if (!$doctor) {
                return response()->json([
                    'success' => false,
                    'message' => 'Profil médecin introuvable.'
                ], 403);
            }

            $query->whereHas('patient.appointments', function ($q) use ($doctor) {
                $q->where('doctor_id', $doctor->id);
            });
        }

        return response()->json([
            'success' => true,
            'data' => $query->latest()->get()
        ]);
    }

    // Ajouter un dossier médical
    public function store(Request $request)
    {
        $user = $request->user();

        if (!$this->hasPermission($user)) {
            return response()->json([
                'success' => false,
                'message' => 'Accès refusé.'
            ], 403);
        }

        $validated = $request->validate([
            'patient_id' => [
                'required',
                'exists:patients,id',
                Rule::unique('medical_records', 'patient_id'),
            ],
            'medical_history' => 'nullable|string',
            'allergies' => 'nullable|string',
            'chronic_diseases' => 'nullable|string',
            'current_medications' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        if ($user->role->name === 'Médecin') {
            if (!$this->canAccessPatient($user, $validated['patient_id'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Accès refusé. Ce patient ne vous est pas attribué.'
                ], 403);
            }
        }

        $record = MedicalRecord::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Dossier médical créé avec succès.',
            'data' => $record->load('patient')
        ], 201);
    }

    // Afficher un dossier médical
    public function show(Request $request, MedicalRecord $medicalRecord)
    {
        $user = $request->user();

        if (!$this->hasPermission($user)) {
            return response()->json([
                'success' => false,
                'message' => 'Accès refusé.'
            ], 403);
        }

        if (
            $user->role->name === 'Médecin' &&
            !$this->canAccessPatient($user, $medicalRecord->patient_id)
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Accès refusé. Ce dossier médical ne vous appartient pas.'
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $medicalRecord->load('patient')
        ]);
    }

    // Modifier un dossier médical
    public function update(Request $request, MedicalRecord $medicalRecord)
    {
        $user = $request->user();

        if (!$this->hasPermission($user)) {
            return response()->json([
                'success' => false,
                'message' => 'Accès refusé.'
            ], 403);
        }

        if (
            $user->role->name === 'Médecin' &&
            !$this->canAccessPatient($user, $medicalRecord->patient_id)
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Accès refusé. Ce dossier médical ne vous appartient pas.'
            ], 403);
        }

        $validated = $request->validate([
            'patient_id' => [
                'sometimes',
                'required',
                'exists:patients,id',
                Rule::unique('medical_records', 'patient_id')
                    ->ignore($medicalRecord->id),
            ],
            'medical_history' => 'sometimes|nullable|string',
            'allergies' => 'sometimes|nullable|string',
            'chronic_diseases' => 'sometimes|nullable|string',
            'current_medications' => 'sometimes|nullable|string',
            'notes' => 'sometimes|nullable|string',
        ]);

        // Le médecin ne peut pas changer le patient du dossier
        if ($user->role->name === 'Médecin') {
            unset($validated['patient_id']);
        }

        $medicalRecord->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Dossier médical modifié avec succès.',
            'data' => $medicalRecord->fresh()->load('patient')
        ]);
    }

    // Supprimer un dossier médical
    public function destroy(Request $request, MedicalRecord $medicalRecord)
    {
        return response()->json([
            'success' => false,
            'message' => 'La suppression des dossiers médicaux est désactivée afin de préserver l’historique médical du patient.'
        ], 422);
    }
}
