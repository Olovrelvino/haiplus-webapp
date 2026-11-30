<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MemberProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'data' => ['id' => $user->public_id] + $user->only(['name', 'email', 'display_name', 'phone', 'instagram_handle', 'tiktok_handle']),
        ], 200, ['Cache-Control' => 'no-store']);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'display_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:32'],
            'instagram_handle' => ['sometimes', 'nullable', 'string', 'max:64'],
            'tiktok_handle' => ['sometimes', 'nullable', 'string', 'max:64'],
        ]);

        $request->user()->forceFill($validated)->save();

        return $this->show($request);
    }
}
