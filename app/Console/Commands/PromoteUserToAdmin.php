<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:make-admin {email : Email address of the existing account}')]
#[Description('Grant administrator access to an existing account')]
class PromoteUserToAdmin extends Command
{
    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if ($user === null) {
            $this->error('No account found with that email address.');

            return self::FAILURE;
        }

        if ($user->isAdmin()) {
            $this->info("{$user->name} already has administrator access.");

            return self::SUCCESS;
        }

        $user->forceFill(['role' => 'admin'])->save();

        $this->info("Administrator access granted to {$user->name}.");

        return self::SUCCESS;
    }
}
