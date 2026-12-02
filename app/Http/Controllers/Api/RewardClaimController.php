<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\PublicId;
use App\Support\RewardRedemption;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RewardClaimController extends Controller
{
    private const FIELDS = ['c.public_id as id', 'r.public_id as reward_id', 'pm.public_id as program_member_id',
        'c.points_spent', 'c.status', 'c.claimed_at', 'c.expires_at', 'c.verified_at', 'c.fulfilled_at'];

    public function store(Request $request, string $membership): JsonResponse
    {
        $data = $request->validate([
            'reward_id' => ['required', PublicId::RULE],
            'idempotency_key' => ['required', 'alpha_dash:ascii', 'lowercase', 'max:128'],
        ]);
        $result = RewardRedemption::claim($request->user()->id, $membership, $data['reward_id'], $data['idempotency_key']);

        return $this->response($result['record']->public_id, $result['created'] ? 201 : 200);
    }

    public function memberIndex(Request $request, string $membership): JsonResponse
    {
        $member = $request->user()->accessibleMembership($membership);

        return response()->json($this->query()->where('c.program_member_id', $member->id)
            ->orderByDesc('c.id')->simplePaginate(25, self::FIELDS));
    }

    public function memberShow(Request $request, string $membership, string $claim): JsonResponse
    {
        $member = $request->user()->accessibleMembership($membership);

        return response()->json(['data' => $this->query()->where('c.program_member_id', $member->id)
            ->where('c.public_id', $claim)->firstOrFail(self::FIELDS)]);
    }

    public function index(): JsonResponse
    {
        return response()->json($this->query()->orderByDesc('c.id')->simplePaginate(25, [...self::FIELDS, 'c.fulfillment_reference']));
    }

    public function show(string $claim): JsonResponse
    {
        return $this->response($claim, operational: true);
    }

    public function cancel(Request $request, string $membership, string $claim): JsonResponse
    {
        $this->memberShow($request, $membership, $claim);
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        RewardRedemption::transition($request->user()->id, $claim, 'cancel', $data['reason'], true);

        return $this->response($claim);
    }

    public function transition(Request $request, string $claim): JsonResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:approve,reject,cancel,reverse,fulfill,expire'],
            'reason' => ['required', 'string', 'max:1000'],
            'fulfillment_reference' => ['required_if:action,fulfill', 'string', 'max:255'],
        ]);
        RewardRedemption::transition($request->user()->id, $claim, $data['action'], $data['reason'], false, $data['fulfillment_reference'] ?? null);

        return $this->response($claim, operational: true);
    }

    private function response(string $claim, int $status = 200, bool $operational = false): JsonResponse
    {
        return response()->json(['data' => $this->query()->where('c.public_id', $claim)->firstOrFail(
            $operational ? [...self::FIELDS, 'c.fulfillment_reference'] : self::FIELDS)], $status);
    }

    private function query(): Builder
    {
        return DB::table('reward_claims as c')->join('rewards as r', 'r.id', '=', 'c.reward_id')
            ->join('program_members as pm', 'pm.id', '=', 'c.program_member_id')
            ->join('users as u', 'u.id', '=', 'pm.user_id')->where('u.role', 'member');
    }
}
