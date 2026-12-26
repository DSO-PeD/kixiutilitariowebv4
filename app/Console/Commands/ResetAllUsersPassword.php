<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ResetAllUsersPassword extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'users:reset-default-password';

    /**
     * The console command description.
     */
    protected $description = 'Reset all users passwords to a default password';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        // Default password for all users
        $defaultPassword = 'kU@dwb_261226';

        // Confirm before updating all users
        if (!$this->confirm(
            'Are you sure you want to reset ALL users passwords?'
        )) {
            $this->warn('Operation cancelled.');

            return self::SUCCESS;
        }

        // Hash the password only once
        $hashedPassword = Hash::make($defaultPassword);

        // Update all users
        $affectedRows = DB::table('tkxusutilizador')->update([
            'UtSenha' => $hashedPassword,
            'first_login' => 1,
        ]);

        $this->newLine();
        $this->info('All users passwords have been reset successfully!');
        $this->info("Users affected: {$affectedRows}");
        $this->warn("Temporary password: {$defaultPassword}");
        $this->warn('All users must change their password on first login.');

        return self::SUCCESS;
    }
}
