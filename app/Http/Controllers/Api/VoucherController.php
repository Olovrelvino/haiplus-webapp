<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\VoucherLifecycle;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VoucherController extends Controller
{
    private const FIELDS = ['v.public_id as id', 'c.public_id as reward_claim_id', 'pm.public_id as program_member_id',
        'v.code', 'v.status', 'v.issued_at', 'v.used_at', 'v.expires_at'];

    public function memberIndex(Request $request, string $membership): JsonResponse
    {
        $member = $request->user()->accessibleMembership($membership);

        return $this->listing($member->id);
    }

    public function memberShow(Request $request, string $membership, string $voucher): JsonResponse
    {
        $member = $request->user()->accessibleMembership($membership);

        return $this->detail($voucher, $member->id);
    }

    public function index(): JsonResponse
    {
        return $this->listing();
    }

    public function show(string $voucher): JsonResponse
    {
        return $this->detail($voucher);
    }

    public function verify(Request $request, string $voucher): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'size:32', 'regex:/\A[0-9A-F]{32}\z/'],
            'idempotency_key' => ['required', 'alpha_dash:ascii', 'lowercase', 'max:128'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);
        $record = $this->query()->where('v.public_id', $voucher)->first(['v.code']);
        abort_unless($record && hash_equals($record->code, $data['code']), 404);
        VoucherLifecycle::useVoucher($request->user()->id, $voucher, $data['idempotency_key'], $data['reason']);

        return $this->detail($voucher);
    }

    private function listing(?int $member = null): JsonResponse
    {
        $results = $this->query()->when($member !== null, fn ($query) => $query->where('c.program_member_id', $member))
            ->orderByDesc('v.id')->simplePaginate(25, self::FIELDS);
        $results->through(function ($voucher) {
            $voucher->status = VoucherLifecycle::effectiveStatus($voucher);

            return $voucher;
        });

        return response()->json($results);
    }

    private function detail(string $voucher, ?int $member = null): JsonResponse
    {
        $record = $this->query()->where('v.public_id', $voucher)
            ->when($member !== null, fn ($query) => $query->where('c.program_member_id', $member))->firstOrFail(self::FIELDS);
        $record->status = VoucherLifecycle::effectiveStatus($record);

        return response()->json(['data' => $record]);
    }

    private function query(): Builder
    {
        return DB::table('issued_vouchers as v')->join('reward_claims as c', 'c.id', '=', 'v.reward_claim_id')
            ->join('program_members as pm', 'pm.id', '=', 'c.program_member_id')
            ->join('users as u', 'u.id', '=', 'pm.user_id')->where('u.role', 'member');
    }
}
