<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\MemberConsent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class MemberConsentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $policies = collect(config('hai.policies'))
            ->filter(fn (array $policy) => filled($policy['version']) && filled($policy['url']))
            ->map(fn (array $policy, string $type) => [
                'type' => $type,
                'version' => $policy['version'],
                'url' => $policy['url'],
                'accepted' => MemberConsent::accepted($request->user(), $type, $policy['version']),
            ])->values();

        return response()->json(['data' => $policies], 200, ['Cache-Control' => 'no-store']);
    }

    public function store(Request $request, string $type): Response
    {
        $policy = MemberConsent::policy($type);
        $data = $request->validate([
            'version' => ['required', 'string', 'max:255'],
            'accepted' => ['required', 'accepted'],
        ]);

        abort_unless($data['version'] === $policy['version'], 409, 'The policy version has changed.');

        DB::transaction(function () use ($data, $request, $type): void {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);

            if (! MemberConsent::accepted($user, $type, $data['version'])) {
                DB::table('user_consents')->insert([
                    'user_id' => $user->id,
                    'consent_type' => $type,
                    'policy_version' => $data['version'],
                    'accepted_at' => now(),
                ]);
            }
        });

        return response()->noContent();
    }

    public function withdrawDisplay(Request $request): Response
    {
        DB::transaction(function () use ($request): void {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            DB::table('user_consents')->where('user_id', $user->id)
                ->where('consent_type', 'leaderboard_display')->whereNull('withdrawn_at')
                ->update(['withdrawn_at' => now()]);
        });

        return response()->noContent();
    }
}
