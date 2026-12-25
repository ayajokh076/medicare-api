<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Models\Appointment;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PatientController extends Controller
{
    // Vérifier si le médecin possède un profil
    private function getDoctor()
    {
        $user = auth()->user();

        if ($user->role?->name === 'Médecin') {
            return $user->doctor;
        }

        return null;
    }

    // Afficher les patients autorisés
    public function index()
    {
        $user = auth()->user();
        $doctor = $this->getDoctor();

        if ($user->role?->name === 'Médecin' && !$doctor) {
            return response()->json([
                'success' => false,
                'message' => 'Profil médecin introuvable.'
            ], 403);
        }

        if ($user->role?->name === 'Patient') {
            $patient = $user->patient;

            return response()->json([
                'success' => true,
                'data' => $patient ? [$patient] : []
            ]);
        }

        $query = Patient::query();

        if ($doctor) {
            $patientIds = Appointment::where('doctor_id', $doctor->id)
                ->distinct()
                ->pluck('patient_id');

            $query->whereIn('id', $patientIds);
        }

        return response()->json([
            'success' => true,
            'data' => $query->latest()->get()
        ]);
    }

    // Ajouter un patient avec possibilité de créer un compte
    public function store(Request $request)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|in:Homme,Femme',
            'phone' => 'nullable|string|max:20',

            'email' => [
                'nullable',
                'required_if:create_account,true',
                'email',
                'unique:patients,email',
                'unique:users,email',
            ],

            'address' => 'nullable|string',
            'blood_group' => 'nullable|string|max:5',
            'create_account' => 'sometimes|boolean',

            'password' => [
                'required_if:create_account,true',
                'nullable',
                'string',
                'min:8',
                'confirmed',
            ],
        ]);

        $patient = DB::transaction(function () use ($validated) {
            $userId = null;

            if (!empty($validated['create_account'])) {
                $patientRole = Role::where('name', 'Patient')->firstOrFail();

                $user = \App\Models\User::create([
                    'name' => $validated['first_name'] . ' ' . $validated['last_name'],
                    'email' => $validated['email'],
                    'password' => $validated['password'],
                    'role_id' => $patientRole->id,
                ]);

                $userId = $user->id;
            }

            return Patient::create([
                'user_id' => $userId,
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'date_of_birth' => $validated['date_of_birth'] ?? null,
                'gender' => $validated['gender'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'email' => $validated['email'] ?? null,
                'address' => $validated['address'] ?? null,
                'blood_group' => $validated['blood_group'] ?? null,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Patient ajouté avec succès.',
            'data' => $patient->load('user')
        ], 201);
    }

    // Afficher un patient
    public function show(Patient $patient)
    {
        $user = auth()->user();
        $doctor = $this->getDoctor();

        if (
            $user->role?->name === 'Patient'
            && $patient->user_id != $user->id
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Accès refusé.'
            ], 403);
        }

        if ($user->role?->name === 'Médecin') {
            if (!$doctor) {
                return response()->json([
                    'success' => false,
                    'message' => 'Profil médecin introuvable.'
                ], 403);
            }

            $hasAppointment = Appointment::where('doctor_id', $doctor->id)
                ->where('patient_id', $patient->id)
                ->exists();

            if (!$hasAppointment) {
                return response()->json([
                    'success' => false,
                    'message' => 'Accès refusé. Ce patient ne vous est pas attribué.'
                ], 403);
            }
        }

        return response()->json([
            'success' => true,
            'data' => $patient->load('user')
        ]);
    }

    // Modifier un patient
    public function update(Request $request, Patient $patient)
    {
        $user = $request->user();

        if (!in_array($user->role?->name, ['Admin', 'Réceptionniste'])) {
            return response()->json([
                'success' => false,
                'message' => 'Accès refusé.'
            ], 403);
        }

        $validated = $request->validate([
            'first_name' => 'sometimes|required|string|max:255',
            'last_name' => 'sometimes|required|string|max:255',
            'date_of_birth' => 'sometimes|nullable|date',
            'gender' => 'sometimes|nullable|in:Homme,Femme',
            'phone' => 'sometimes|nullable|string|max:20',

            'email' => [
                'sometimes',
                $patient->user ? 'required' : 'nullable',
                'email',
                Rule::unique('patients', 'email')->ignore($patient->id),
                Rule::unique('users', 'email')->ignore($patient->user_id),
            ],

            'address' => 'sometimes|nullable|string',
            'blood_group' => 'sometimes|nullable|string|max:5',
        ]);

        DB::transaction(function () use ($patient, $validated) {
            $patient->update($validated);

            if ($patient->user) {
                $userData = [];

                if (
                    isset($validated['first_name'])
                    || isset($validated['last_name'])
                ) {
                    $userData['name'] =
                        $patient->first_name . ' ' . $patient->last_name;
                }

                if (array_key_exists('email', $validated)) {
                    $userData['email'] = $validated['email'];
                }

                if (!empty($userData)) {
                    $patient->user->update($userData);
                }
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Patient modifié avec succès.',
            'data' => $patient->fresh()->load('user')
        ]);
    }

    // Supprimer un patient sans perdre son historique
    public function destroy(Patient $patient)
    {
        $hasAppointments = $patient->appointments()->exists();
        $hasMedicalRecord = $patient->medicalRecord()->exists();
        $hasInvoices = $patient->invoices()->exists();

        if ($hasAppointments || $hasMedicalRecord || $hasInvoices) {
            return response()->json([
                'success' => false,
                'message' => 'Impossible de supprimer ce patient car il possède un historique médical ou financier.'
            ], 422);
        }

        DB::transaction(function () use ($patient) {
            $user = $patient->user;

            $patient->delete();

            if ($user) {
                $user->delete();
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Patient et son compte utilisateur supprimés avec succès.'
        ]);
    }
}
