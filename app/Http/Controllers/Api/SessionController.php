<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class SessionController extends Controller
{
    public function csrfCookie(): Response
    {
        return response()->noContent(204, ['Cache-Control' => 'no-store']);
    }

    public function store(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $login = ['id' => User::loginIdForEmail($credentials['email']), 'password' => $credentials['password']];
        if (! Auth::guard('web')->attemptWhen($login, fn (User $user) => $user->canAccessHai())) {
            throw ValidationException::withMessages(['email' => [__('auth.failed')]]);
        }
        $request->session()->forget('account_grant');
        $request->session()->regenerate(true);
        $request->session()->put('auth_version', $request->user('web')->auth_version);

        return $this->show($request);
    }

    public function show(Request $request): JsonResponse
    {
        $user = $request->user('web');

        return response()->json([
            'data' => ['id' => $user->public_id] + $user->only(['name', 'email', 'role']),
        ], 200, ['Cache-Control' => 'no-store']);
    }

    public function destroy(Request $request): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent(204, ['Cache-Control' => 'no-store']);
    }
}
