<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Enum\UserRole;
use App\Http\Requests\Api\V1\Auth\LoginRequest;
use App\Http\Requests\Api\V1\Auth\RegisterRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use App\Notifications\AccountRegistered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();
        unset($data['role'], $data['restaurant_id']);
        $data['role'] = UserRole::Customer;
        $user = User::create($data);

        $user->notify(new AccountRegistered());

        $token = $user->createToken(
            'api',
            ['*'],
            now()->addHour()
        );

        return ApiResponse::created([
            'user' => new UserResource($user),
            'access_token' => $token->plainTextToken,
            'expires_in' => 3600,
        ], route('v1.me'));
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            Log::warning('Authentication failed.', [
                'email' => $request->email,
            ]);

            throw ValidationException::withMessages([
                'email' => 'Those credentials do not match our records.',
            ]);
        }

        // Allow one active API token per user.
        $user->tokens()->where('name', 'api')->delete();

        $token = $user->createToken(
            'api',
            ['*'],
            now()->addHour()
        );

        return ApiResponse::ok([
            'user' => new UserResource($user),
            'access_token' => $token->plainTextToken,
            'expires_in' => 3600,
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return ApiResponse::ok([
            'user' => new UserResource($request->user()),
        ]);
    }

    public function refresh(Request $request): JsonResponse
    {
        $user = $request->user();

        // Revoke the current token before issuing another.
        $request->user()->currentAccessToken()->delete();

        $token = $user->createToken(
            'api',
            ['*'],
            now()->addHour()
        );

        return ApiResponse::ok([
            'access_token' => $token->plainTextToken,
            'expires_in' => 3600,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return ApiResponse::noContent();
    }
}
