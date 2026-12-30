<?php

namespace XBB\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use XBB\Models\User;

class ResetTwoFactorCommand extends Command
{
    protected $signature = 'xbackbone:reset-two-factor
        {email : Email address of the locked-out user}
        {--apply : Turn two-factor login off; without it nothing is changed}';

    protected $description = 'Turn off two-factor login for a user who lost their phone and recovery codes';

    public function handle(DisableTwoFactorAuthentication $disable): int
    {
        $email = Str::lower($this->argument('email'));
        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $this->error("No user has the email address {$email}.");

            return self::FAILURE;
        }

        if (! $user->hasEnabledTwoFactorAuthentication()) {
            $this->info("Two-factor login is already off for {$email}.");

            return self::SUCCESS;
        }

        if (! $this->option('apply')) {
            $this->warn("Two-factor login is on for {$email}. Run this again with --apply to turn it off.");

            return self::SUCCESS;
        }

        $disable($user);

        $this->info("Two-factor login is now off for {$email}. They can sign in with only their password.");

        return self::SUCCESS;
    }
}
