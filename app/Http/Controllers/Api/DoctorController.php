<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DoctorController extends Controller
{
    // Afficher tous les médecins
    public function index()
    {
        $doctors = Doctor::with('user.role')->latest()->get();

        return response()->json([
            'success' => true,
            'data' => $doctors
        ]);
    }

    // Ajouter un médecin
    public function store(Request $request)
    {
        $doctorRoleId = Role::where('name', 'Médecin')->value('id');

        $validated = $request->validate([
            'user_id' => [
                'nullable',
                Rule::exists('users', 'id')
                    ->where('role_id', $doctorRoleId ?? 0),
                Rule::unique('doctors', 'user_id'),
            ],
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'specialty' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|unique:doctors,email',
            'license_number' => 'nullable|string|max:255|unique:doctors,license_number',
        ]);

        $doctor = Doctor::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Médecin ajouté avec succès.',
            'data' => $doctor->load('user.role')
        ], 201);
    }

    // Afficher un médecin
    public function show(Doctor $doctor)
    {
        return response()->json([
            'success' => true,
            'data' => $doctor->load('user.role')
        ]);
    }

    // Modifier un médecin
    public function update(Request $request, Doctor $doctor)
    {
        $doctorRoleId = Role::where('name', 'Médecin')->value('id');

        $validated = $request->validate([
            'user_id' => [
                'sometimes',
                'nullable',
                Rule::exists('users', 'id')
                    ->where('role_id', $doctorRoleId ?? 0),
                Rule::unique('doctors', 'user_id')->ignore($doctor->id),
            ],
            'first_name' => 'sometimes|required|string|max:255',
            'last_name' => 'sometimes|required|string|max:255',
            'specialty' => 'sometimes|required|string|max:255',
            'phone' => 'sometimes|nullable|string|max:20',
            'email' => [
                'sometimes',
                'nullable',
                'email',
                Rule::unique('doctors', 'email')->ignore($doctor->id),
            ],
            'license_number' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
                Rule::unique('doctors', 'license_number')->ignore($doctor->id),
            ],
        ]);

        $doctor->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Médecin modifié avec succès.',
            'data' => $doctor->fresh()->load('user.role')
        ]);
    }

    // Supprimer un médecin sans perdre l'historique
    public function destroy(Doctor $doctor)
    {
        if ($doctor->appointments()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Impossible de supprimer ce médecin car il possède un historique de rendez-vous.'
            ], 422);
        }

        $doctor->delete();

        return response()->json([
            'success' => true,
            'message' => 'Médecin supprimé avec succès.'
        ]);
    }
}
