<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('cinematch:promote {email : Registered account email}')]
#[Description('Grant administrator access to an existing CineMatch member')]
class PromoteAdmin extends Command
{
    public function handle(): int
    {
        $user = User::where('email', strtolower(trim($this->argument('email'))))->first();

        if (! $user) {
            $this->error('No account found for this email.');

            return self::FAILURE;
        }

        if (! $this->confirm("Grant admin access to account #{$user->id} ({$user->email})?")) {
            return self::FAILURE;
        }

        $user->role = 'admin';
        $user->save();
        $this->info('Administrator access granted.');

        return self::SUCCESS;
    }
}
