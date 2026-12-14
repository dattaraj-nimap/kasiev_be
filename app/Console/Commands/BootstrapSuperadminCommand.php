<?php

namespace App\Console\Commands;

use App\Models\Membership;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class BootstrapSuperadminCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'kasiev:bootstrap-superadmin';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create the initial KasiEV Superadmin account';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $superadminRole = Role::query()
            ->whereNull('organisation_id')
            ->where('slug', 'superadmin')
            ->first();

        if (! $superadminRole) {
            $this->error('System roles are missing. Run the database seeders first.');

            return Command::FAILURE;
        }

        if (Membership::query()->whereHas('roles', fn ($query) => $query->whereKey($superadminRole->getKey()))->exists()) {
            $this->error('A Superadmin account has already been configured.');

            return Command::FAILURE;
        }

        $name = trim((string) $this->ask('Superadmin name'));
        $email = strtolower(trim((string) $this->ask('Superadmin email')));
        $password = (string) $this->secret('Superadmin password');
        $passwordConfirmation = (string) $this->secret('Confirm password');

        if ($name === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 12 || $password !== $passwordConfirmation) {
            $this->error('Provide a name, valid email, and matching password with at least 12 characters.');

            return Command::FAILURE;
        }

        if (User::query()->where('email', $email)->exists()) {
            $this->error('That email address is already in use.');

            return Command::FAILURE;
        }

        DB::transaction(function () use ($name, $email, $password, $superadminRole): void {
            $user = User::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
                'status' => 'active',
            ]);

            $membership = Membership::query()->create([
                'user_id' => $user->getKey(),
                'organisation_id' => null,
                'agency_id' => null,
                'status' => 'active',
                'joined_at' => now(),
            ]);

            $membership->roles()->attach($superadminRole);
        });

        $this->info('Superadmin account created. Use the submitted email and password to sign in.');

        return Command::SUCCESS;
    }
}
