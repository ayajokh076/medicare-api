<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    // Afficher les utilisateurs
    public function index()
    {
        $users = User::with('role')
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $users
        ]);
    }

    // Ajouter un utilisateur
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'role_id' => [
                'required',
                Rule::exists('roles', 'id')
                    ->whereIn('name', ['Médecin', 'Réceptionniste']),
            ],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role_id' => $validated['role_id'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Utilisateur ajouté avec succès.',
            'data' => $user->load('role')
        ], 201);
    }

    // Afficher un utilisateur
    public function show(User $user)
    {
        return response()->json([
            'success' => true,
            'data' => $user->load('role')
        ]);
    }

    // Modifier un utilisateur
    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => [
                'sometimes',
                'required',
                'email',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'password' => 'sometimes|nullable|string|min:8|confirmed',
            'role_id' => [
                'sometimes',
                'required',
                Rule::exists('roles', 'id')
                    ->whereIn('name', ['Médecin', 'Réceptionniste']),
            ],
        ]);

        // Empêcher la modification du rôle d'un Admin
        if (
            $user->role?->name === 'Admin' &&
            array_key_exists('role_id', $validated)
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Impossible de modifier le rôle d’un compte Admin.'
            ], 403);
        }

        // Empêcher le changement de rôle si un profil médecin existe
        if (
            $user->doctor()->exists() &&
            array_key_exists('role_id', $validated)
        ) {
            $newRole = \App\Models\Role::find($validated['role_id']);

            if (!$newRole || $newRole->name !== 'Médecin') {
                return response()->json([
                    'success' => false,
                    'message' => 'Impossible de modifier le rôle de ce compte car il possède un profil médecin.'
                ], 422);
            }
        }

        // Empêcher le changement de rôle si un profil patient existe
        if (
            $user->patient()->exists() &&
            array_key_exists('role_id', $validated)
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Impossible de modifier le rôle de ce compte car il possède un profil patient.'
            ], 422);
        }

        if (isset($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        }

        $user->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Utilisateur modifié avec succès.',
            'data' => $user->fresh()->load('role')
        ]);
    }

    // Supprimer un utilisateur
    public function destroy(Request $request, User $user)
    {
        // Empêcher la suppression d'un Admin
        if ($user->role?->name === 'Admin') {
            return response()->json([
                'success' => false,
                'message' => 'Impossible de supprimer un compte Admin.'
            ], 403);
        }

        // Empêcher la suppression de son propre compte
        if ($request->user()->id === $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Impossible de supprimer votre propre compte.'
            ], 403);
        }

        // Protéger les profils médicaux liés à cet utilisateur
        if ($user->doctor()->exists() || $user->patient()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Impossible de supprimer cet utilisateur car il possède un profil médical associé.'
            ], 422);
        }

        // Supprimer les tokens de connexion
        $user->tokens()->delete();

        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'Utilisateur supprimé avec succès.'
        ]);
    }
}
