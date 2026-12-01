<?php


namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function register(array $data): array
    {
    $user = User::create([
    'name' => $data['name'],
    'email' => $data['email'],
    'password' => $data['password'],
    ]);

    $user->role = UserRole::CUSTOMER;
    $user->save();

    $token = $user->createToken('order-management')->plainTextToken;

    return [
    'user' => $user,
    'token' => $token,
    ];
    }

    public function login(array $credentials): array
    {
    $user = User::where('email', $credentials['email'])->first();

    if (!$user || !Hash::check($credentials['password'], $user->password)) {
    throw ValidationException::withMessages([
    'email' => ['The provided credentials are incorrect.'],
    ]);
    }

    $token = $user->createToken('order-management')->plainTextToken;

    return [
    'user' => $user,
    'token' => $token,
    ];
    }

    public function logout(User $user): void
    {
    $user->currentAccessToken()?->delete();
    }
}