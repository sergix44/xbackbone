<?php

namespace XBB\Actions\Admin;

use Illuminate\Support\Facades\Process;
use RuntimeException;
use XBB\Support\Updater;

use function Illuminate\Support\php_binary;

class UpgradeApplication
{
    public function __construct(private readonly Updater $updater) {}

    /**
     * Upgrade the core package to the given version, then run post-upgrade
     * maintenance. Designed to run inside the detached upgrade process, where
     * blocking on Composer is fine because it is not the web request.
     *
     * @param  (callable(string, string):void)|null  $output  Streams Composer/process output; defaults to STDOUT.
     */
    public function __invoke(string $version, ?callable $output = null): void
    {
        abort_unless($this->updater->isSupported(), 403);

        $output ??= static function (string $type, string $buffer): void {
            fwrite(STDOUT, $buffer);
        };

        $appRoot = $this->updater->appRoot();
        $package = config('updater.package');

        $output('out', "Requiring {$package}:{$version}...\n");

        $succeeded = app('composer')
            ->setWorkingPath($appRoot)
            ->requirePackages(
                // Without the flag Composer keeps every other package at its locked version,
                // and refuses a release that needs a newer one.
                ["{$package}:{$version}", '--with-all-dependencies'],
                false,
                $output,
                config('updater.composer_binary'),
            );

        if (! $succeeded) {
            throw new RuntimeException("Composer failed to install {$package}:{$version}.");
        }

        $this->runPostUpgradeSteps($appRoot, $output);
    }

    /**
     * Run maintenance steps as fresh subprocesses so they execute the newly
     * installed code rather than the classes already loaded in this process.
     *
     * The application cache is kept, as it holds the status of this upgrade.
     *
     * @param  callable(string, string):void  $output
     */
    private function runPostUpgradeSteps(string $appRoot, callable $output): void
    {
        $steps = [
            ['optimize:clear', '--except=cache'],
            ['migrate', '--force'],
            ['optimize'],
            ['queue:restart'],
        ];

        foreach ($steps as $arguments) {
            $step = 'xbb '.implode(' ', $arguments);

            $output('out', "\nRunning {$step}...\n");

            $result = Process::path($appRoot)
                ->timeout(300)
                ->run([php_binary(), $appRoot.'/xbb', ...$arguments], $output);

            if ($result->failed()) {
                throw new RuntimeException("The new version is installed, but \"{$step}\" failed.");
            }
        }
    }
}
