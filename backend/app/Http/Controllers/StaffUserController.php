<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class StaffUserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate(['page' => ['nullable', 'integer', 'min:1']]);

        return response()->json(User::query()->with('client:id,name')->select(['id', 'name', 'email', 'role', 'client_id'])->orderBy('name')->paginate(20));
    }

    public function update(Request $request, User $user): JsonResponse
    {
        abort_unless($user->role === 'User', 422, 'Only client accounts can be linked to a client.');
        $data = $request->validate([
            'client_id' => ['present', 'nullable', 'integer', 'exists:clients,id', Rule::unique('users', 'client_id')->ignore($user)],
        ]);
        $user->client_id = $data['client_id'];
        try {
            $user->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['client_id' => 'This client already has an account.']);
        }

        return response()->json($user->fresh()->load('client:id,name'));
    }

    public function store(Request $request): JsonResponse
    {
        $request->merge(['email' => strtolower((string) $request->input('email'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'], 'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'max:255', Password::min(12)->letters()->numbers()],
            'role' => ['required', Rule::in(User::ROLES)],
            'client_id' => [Rule::requiredIf($request->input('role') === 'User'), 'nullable', 'integer', 'exists:clients,id', 'unique:users,client_id'],
        ]);
        $user = new User;
        $user->fill(collect($data)->only(['name', 'email', 'password'])->all());
        $user->role = $data['role'];
        $user->client_id = $data['role'] === 'User' ? $data['client_id'] : null;
        $user->save();

        return response()->json($user->only(['id', 'name', 'email', 'role', 'client_id']), 201);
    }
}
