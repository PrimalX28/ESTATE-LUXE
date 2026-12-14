<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\users;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class AdminDeactivationConcurrencyTest extends TestCase
{
    use DatabaseMigrations;

    public function test_concurrent_deactivation_and_admin_membership_change_keep_one_active_admin(): void
    {
        $role = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        Permission::firstOrCreate([
            'name' => AdminDashboardAccess::SYSTEM_ADMIN_PERMISSION,
            'guard_name' => 'web',
        ]);
        [$firstAdmin, $secondAdmin] = $this->createAdminPair($role);

        $deactivationResults = $this->runConcurrently([
            ['mode' => 'deactivate', 'user' => $firstAdmin],
            ['mode' => 'deactivate', 'user' => $secondAdmin],
        ]);

        $this->assertEqualsCanonicalizing(['accepted', 'rejected'], $deactivationResults);
        $this->assertSame(1, AdminDashboardAccess::activeAdminCount());

        $inactiveAdmin = $firstAdmin->fresh()->is_active ? $secondAdmin : $firstAdmin;
        $activeAdmin = $firstAdmin->fresh()->is_active ? $firstAdmin : $secondAdmin;
        app(users::class)->changeStatusForAdministration(
            $inactiveAdmin,
            $activeAdmin,
            true
        );

        $membershipResults = $this->runConcurrently([
            ['mode' => 'deactivate', 'user' => $firstAdmin],
            ['mode' => 'remove-admin-role', 'user' => $secondAdmin],
        ]);

        $this->assertEqualsCanonicalizing(['accepted', 'rejected'], $membershipResults);
        $this->assertSame(1, AdminDashboardAccess::activeAdminCount());
    }

    private function createAdminPair(Role $role): array
    {
        $first = User::factory()->create();
        $second = User::factory()->create();
        $first->assignRole($role);
        $second->assignRole($role);

        return [$first, $second];
    }

    /**
     * Hold the shared rows until both independent MySQL sessions are waiting,
     * then release them together to exercise actual InnoDB lock contention.
     *
     * @param  array<int, array{mode: string, user: User}>  $workers
     * @return array<int, string>
     */
    private function runConcurrently(array $workers): array
    {
        if (! function_exists('proc_open')) {
            $this->markTestSkipped('PHP proc_open is required for concurrent MySQL sessions.');
        }

        $nonce = bin2hex(random_bytes(8));
        $go = sys_get_temp_dir().DIRECTORY_SEPARATOR.'estate-luxe-go-'.$nonce;
        $readyPaths = [];
        $startedPaths = [];
        $processes = [];
        $environment = is_array(getenv()) ? getenv() : [];
        $database = config('database.connections.mysql');
        $environment = array_merge($environment, [
            'APP_ENV' => 'testing',
            'APP_KEY' => (string) config('app.key'),
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => (string) $database['host'],
            'DB_PORT' => (string) $database['port'],
            'DB_DATABASE' => 'estate_luxe_test',
            'DB_USERNAME' => (string) $database['username'],
            'DB_PASSWORD' => (string) $database['password'],
            'DB_URL' => '',
            'CACHE_STORE' => 'array',
            'SESSION_DRIVER' => 'array',
        ]);
        $workerCode = <<<'PHP'
$root = $argv[1];
$userId = (int) $argv[2];
$mode = $argv[3];
$ready = $argv[4];
$go = $argv[5];
$started = $argv[6];
require $root.DIRECTORY_SEPARATOR.'vendor'.DIRECTORY_SEPARATOR.'autoload.php';
$app = require $root.DIRECTORY_SEPARATOR.'bootstrap'.DIRECTORY_SEPARATOR.'app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
file_put_contents($ready, 'ready');
while (! is_file($go)) {
    usleep(1000);
}

try {
    $user = App\Models\User::query()->findOrFail($userId);
    file_put_contents($started, 'started');
    if ($mode === 'deactivate') {
        app(App\Services\users::class)->deactivateSelf($user);
    } else {
        app(App\Services\users::class)->updateForAdministration($user, ['roles' => []]);
    }
    echo 'accepted';
} catch (Illuminate\Validation\ValidationException $exception) {
    echo 'rejected';
} catch (Throwable $exception) {
    fwrite(STDERR, $exception::class.': '.$exception->getMessage());
    exit(1);
}
PHP;
        $parentConnection = DB::connection();
        $workersReady = false;
        $workersStarted = false;

        try {
            $parentConnection->beginTransaction();
            AdminDashboardAccess::lockAdminMembershipCoordination();

            foreach ($workers as $index => $worker) {
                $readyPath = $go.'-'.$index;
                $startedPath = $readyPath.'-started';
                $readyPaths[] = $readyPath;
                $startedPaths[] = $startedPath;
                $descriptors = [
                    0 => ['pipe', 'r'],
                    1 => ['pipe', 'w'],
                    2 => ['pipe', 'w'],
                ];
                $process = proc_open([
                    PHP_BINARY,
                    '-r',
                    $workerCode,
                    base_path(),
                    (string) $worker['user']->getKey(),
                    $worker['mode'],
                    $readyPath,
                    $go,
                    $startedPath,
                ], $descriptors, $pipes, base_path(), $environment);

                if (! is_resource($process)) {
                    throw new RuntimeException('Unable to start a concurrent deactivation worker.');
                }

                fclose($pipes[0]);
                $processes[] = [
                    'process' => $process,
                    'stdout' => $pipes[1],
                    'stderr' => $pipes[2],
                ];
            }

            $deadline = microtime(true) + 10;
            while (
                count(array_filter($readyPaths, 'is_file')) !== count($workers)
                && microtime(true) < $deadline
            ) {
                usleep(10000);
            }
            $workersReady = count(array_filter($readyPaths, 'is_file')) === count($workers);
            file_put_contents($go, 'go');

            $deadline = microtime(true) + 10;
            while (
                count(array_filter($startedPaths, 'is_file')) !== count($workers)
                && microtime(true) < $deadline
            ) {
                usleep(10000);
            }
            $workersStarted = count(array_filter($startedPaths, 'is_file')) === count($workers);
            usleep(250000);
        } finally {
            if (! is_file($go)) {
                file_put_contents($go, 'go');
            }
            if ($parentConnection->transactionLevel() > 0) {
                $parentConnection->commit();
            }
        }

        $results = [];
        try {
            foreach ($processes as $worker) {
                $stdout = stream_get_contents($worker['stdout']);
                $stderr = stream_get_contents($worker['stderr']);
                fclose($worker['stdout']);
                fclose($worker['stderr']);
                $exitCode = proc_close($worker['process']);

                if ($exitCode !== 0) {
                    throw new RuntimeException('Concurrent worker failed: '.$stderr);
                }

                $results[] = trim($stdout);
            }
        } finally {
            foreach ($readyPaths as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }
            foreach ($startedPaths as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }
            if (is_file($go)) {
                unlink($go);
            }
        }

        $this->assertTrue($workersReady, 'Both MySQL workers must reach the concurrency barrier.');
        $this->assertTrue(
            $workersStarted,
            'Both MySQL workers must begin their database operations while the coordination rows are locked.'
        );

        return $results;
    }
}
