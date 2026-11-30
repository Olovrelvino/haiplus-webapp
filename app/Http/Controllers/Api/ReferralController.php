<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\PublicId;
use App\Support\ReferralWorkflow;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReferralController extends Controller
{
    private const FIELDS = ['r.public_id as id', 'pm.public_id as referrer_program_member_id',
        'r.status', 'r.bonus_points', 'r.candidate_joined_at', 'r.created_at', 'r.updated_at'];

    public function code(Request $request, string $membership): JsonResponse
    {
        return response()->json(['data' => ['code' => ReferralWorkflow::code($request->user()->id, $membership)]]);
    }

    public function store(Request $request, string $membership): JsonResponse
    {
        $data = $request->validate([
            'candidate_email' => ['required', 'string', 'email:rfc', 'max:255', 'regex:/\A[\x00-\x7F]+\z/'],
            'referral_code' => ['required', 'string', 'max:64'],
            'data_notice_acknowledged' => ['required', 'accepted'],
            'idempotency_key' => ['required', 'alpha_dash:ascii', 'lowercase', 'max:128'],
        ]);
        $result = ReferralWorkflow::submit($request->user()->id, $membership, $data['candidate_email'],
            $data['referral_code'], $data['idempotency_key']);

        return $this->detail($result['record']->public_id, $result['created'] ? 201 : 200);
    }

    public function memberIndex(Request $request, string $membership): JsonResponse
    {
        $member = $request->user()->accessibleMembership($membership);

        return response()->json($this->query()->where('pm.id', $member->id)->orderByDesc('r.id')->simplePaginate(25, self::FIELDS));
    }

    public function memberShow(Request $request, string $membership, string $referral): JsonResponse
    {
        $member = $request->user()->accessibleMembership($membership);

        return response()->json(['data' => $this->query()->where('pm.id', $member->id)->where('r.public_id', $referral)->firstOrFail(self::FIELDS)]);
    }

    public function index(): JsonResponse
    {
        return response()->json($this->query()->orderByDesc('r.id')->simplePaginate(25, self::FIELDS));
    }

    public function show(string $referral): JsonResponse
    {
        return $this->detail($referral);
    }

    public function review(Request $request, string $referral): JsonResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:under_review,approved,rejected,joined'],
            'reason' => ['required', 'string', 'max:1000'],
            'candidate_program_member_id' => ['required_if:decision,joined', 'nullable', PublicId::RULE],
        ]);
        ReferralWorkflow::review($request->user()->id, $referral, $data['decision'], $data['reason'], $data['candidate_program_member_id'] ?? null);

        return $this->detail($referral);
    }

    private function detail(string $referral, int $status = 200): JsonResponse
    {
        return response()->json(['data' => $this->query()->where('r.public_id', $referral)->firstOrFail(self::FIELDS)], $status);
    }

    private function query(): Builder
    {
        return DB::table('referral_invites as r')->join('program_members as pm', 'pm.id', '=', 'r.referrer_program_member_id')
            ->join('users as u', 'u.id', '=', 'pm.user_id')->where('u.role', 'member');
    }
}
