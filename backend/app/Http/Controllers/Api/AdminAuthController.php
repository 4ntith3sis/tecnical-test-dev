<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AdminAuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $user = User::where('email', $credentials['email'])->first();
        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => ['The provided credentials are incorrect.']]);
        }
        return response()->json(['success' => true, 'message' => 'Login successful', 'data' => [
            'token' => $user->createToken('admin-api')->plainTextToken,
            'admin' => $user->only(['id', 'name', 'email']),
        ]]);
    }

    public function logout(Request $request): JsonResponse
    {
        $plainTextToken = $request->bearerToken();
        if ($plainTextToken) {
            \Laravel\Sanctum\PersonalAccessToken::findToken($plainTextToken)?->delete();
        }
        return response()->json(['success' => true, 'message' => 'Logout successful', 'data' => null]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['success' => true, 'message' => 'Request successful', 'data' => $request->user()->only(['id', 'name', 'email'])]);
    }
}
