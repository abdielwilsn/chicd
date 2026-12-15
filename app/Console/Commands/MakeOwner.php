<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Makes an existing staff portal account the Owner: full access, and the
 * only level that can change, disable or demote an Owner account. Use it to
 * hand the system over; the Owner can then make other Owners in the portal.
 */
#[Signature('staff:make-owner {email : The email address of the account to make the Owner}')]
#[Description('Make an existing staff portal account the Owner')]
class MakeOwner extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $user = User::query()->where('email', strtolower(trim((string) $this->argument('email'))))->first();

        if ($user === null) {
            $this->components->error('No account has this email address. Create it with `php artisan staff:create --owner`.');

            return self::FAILURE;
        }

        if (! $user->isActive()) {
            $this->components->error(sprintf('%s\'s account is deactivated. Reactivate it first.', $user->name));

            return self::FAILURE;
        }

        $user->forceFill(['role' => UserRole::Owner, 'permissions' => null])->save();

        $this->components->info(sprintf('%s is now the Owner.', $user->name));

        return self::SUCCESS;
    }
}
