<?php

use Illuminate\Process\PendingProcess;
use Illuminate\Support\Composer;
use Illuminate\Support\Facades\Process;
use Mockery\MockInterface;
use XBB\Support\Updater;

/**
 * Stand in for Composer, which would install the packages for real.
 */
function fakeComposer(bool $succeeds = true): void
{
    app()->instance('composer', Mockery::mock(Composer::class, function (MockInterface $mock) use ($succeeds) {
        $mock->shouldReceive('setWorkingPath')->with(storage_path())->andReturnSelf();
        $mock->shouldReceive('requirePackages')
            ->once()
            ->withArgs(fn (array $packages) => $packages === ['xbackbone/core:4.0.0-RC2', '--with-all-dependencies'])
            ->andReturn($succeeds);
    }));
}

/**
 * Fake the maintenance steps, which run as separate processes, and record them in order.
 *
 * @return ArrayObject<int, string>
 */
function fakeSteps(?string $failing = null): ArrayObject
{
    $steps = new ArrayObject;

    Process::fake(function (PendingProcess $process) use ($steps, $failing) {
        $steps[] = $step = implode(' ', array_slice((array) $process->command, 2));

        return Process::result(exitCode: $step === $failing ? 1 : 0);
    });

    return $steps;
}

beforeEach(function () {
    app()->detectEnvironment(fn () => 'production');
    putenv('APP_ROOT='.storage_path());
});

afterEach(function () {
    putenv('APP_ROOT');
});

test('an upgrade installs the new dependencies, migrates, rebuilds the caches and restarts the workers', function () {
    fakeComposer();
    $steps = fakeSteps();

    $this->artisan('xbackbone:upgrade', ['--to' => '4.0.0-RC2'])->assertSuccessful();

    expect($steps->getArrayCopy())->toBe([
        'optimize:clear --except=cache',
        'migrate --force',
        'optimize',
        'queue:restart',
    ])->and(app(Updater::class)->status()['state'])->toBe('done');
});

test('an upgrade stops and is reported as failed when the migrations fail', function () {
    fakeComposer();
    $steps = fakeSteps(failing: 'migrate --force');

    $this->artisan('xbackbone:upgrade', ['--to' => '4.0.0-RC2'])->assertFailed();

    expect($steps->getArrayCopy())->toBe(['optimize:clear --except=cache', 'migrate --force'])
        ->and(app(Updater::class)->status())
        ->state->toBe('failed')
        ->message->toContain('xbb migrate --force');
});

test('nothing runs after Composer fails', function () {
    fakeComposer(succeeds: false);
    $steps = fakeSteps();

    $this->artisan('xbackbone:upgrade', ['--to' => '4.0.0-RC2'])->assertFailed();

    expect($steps->getArrayCopy())->toBe([])
        ->and(app(Updater::class)->status()['state'])->toBe('failed');
});
