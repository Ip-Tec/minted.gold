<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class MakeAdmin extends Command
{
    protected $signature = 'app:make-admin {email : Email of an existing user} {--revoke : Remove admin rights instead}';

    protected $description = 'Give (or take away) admin access to the shop for an existing user';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('No user with that email. Register the account on the site first.');

            return self::FAILURE;
        }

        $user->is_admin = ! $this->option('revoke');
        if ($user->is_admin && ! $user->email_verified_at) {
            // Admin routes require a verified email.
            $user->email_verified_at = now();
        }
        $user->save();

        $this->info($user->is_admin ? "{$user->email} is now an admin." : "{$user->email} is no longer an admin.");

        return self::SUCCESS;
    }
}
