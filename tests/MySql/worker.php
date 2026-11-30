<?php

require __DIR__.'/bootstrap.php';

use App\Http\Controllers\Api\ProgramMemberController;
use App\Models\User;
use App\Support\InAppNotification;
use App\Support\ReferralWorkflow;
use App\Support\RewardRedemption;
use App\Support\VoucherLifecycle;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\MySql\Application;
use Tests\MySql\Isolation;
use Tests\MySql\PhaseTwoTestCase;

try {
    $settings = Isolation::settings();
    $path = str_replace('\\', '/', $argv[1] ?? '');
    if (! preg_match('~^'.preg_quote($settings['run'], '~').'/race-[a-f0-9]{16}/worker-[01]\.json$~D', $path)) {
        throw new RuntimeException('Invalid isolated worker job path.');
    }
    Isolation::verifyPath($path);
    $job = json_decode(file_get_contents($path), true, 32, JSON_THROW_ON_ERROR);
    Application::boot();
    Carbon::setTestNow($job['now']);
    config(PhaseTwoTestCase::policy());
    file_put_contents($path.'.ready', (string) DB::selectOne('SELECT CONNECTION_ID() AS id')->id);
    $deadline = microtime(true) + 20;
    while (! is_file(dirname($path).'/go')) {
        if (microtime(true) > $deadline) {
            throw new RuntimeException('Isolated worker barrier timed out.');
        }
        usleep(10000);
    }

    try {
        if ($job['operation'] === 'activate') {
            [$actorId, $membership, $reason] = $job['arguments'];
            $request = Request::create('/api/admin/program-members/'.$membership.'/activation', 'PATCH', ['reason' => $reason]);
            $request->setUserResolver(fn () => User::query()->findOrFail($actorId));
            $response = app(ProgramMemberController::class)->activate($request, $membership);
            echo json_encode(['status' => $response->getStatusCode()], JSON_THROW_ON_ERROR);
            exit(0);
        }

        $result = match ($job['operation']) {
            'claim' => RewardRedemption::claim(...$job['arguments']),
            'transition' => RewardRedemption::transition(...$job['arguments']),
            'useVoucher' => VoucherLifecycle::useVoucher(...$job['arguments']),
            'referralReview' => ReferralWorkflow::review(...$job['arguments']),
            'referralSubmit' => ReferralWorkflow::submit(...$job['arguments']),
            'notify' => InAppNotification::send(...$job['arguments']),
            default => throw new RuntimeException('Unknown isolated worker operation.'),
        };
        $record = is_array($result) ? $result['record'] : $result;
        echo json_encode(['status' => 200, 'id' => $record?->public_id, 'state' => $record?->status,
            'created' => is_array($result) ? $result['created'] : null], JSON_THROW_ON_ERROR);
    } catch (HttpExceptionInterface $exception) {
        echo json_encode(['status' => $exception->getStatusCode()], JSON_THROW_ON_ERROR);
    } catch (QueryException $exception) {
        echo json_encode(['status' => 500, 'sqlstate' => $exception->errorInfo[0] ?? null], JSON_THROW_ON_ERROR);
    }
} catch (Throwable $exception) {
    fwrite(STDERR, 'Isolated worker failed: '.$exception::class.PHP_EOL);
    exit(1);
}
