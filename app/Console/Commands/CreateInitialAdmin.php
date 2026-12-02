<?php

namespace App\Console\Commands;

use App\Models\Admin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;
use Throwable;

class CreateInitialAdmin extends Command
{
    protected $signature = 'app:create-initial-admin';
    protected $description = 'Create the first administrator interactively on an empty admins table';

    public function handle(): int
    {
        if (!$this->input->isInteractive()) {
            $this->error('Interactive terminal required.');
            return self::FAILURE;
        }
        try {
            if (Admin::query()->exists()) {
                $this->error('An administrator already exists. No changes made.');
                return self::FAILURE;
            }
            $name = $this->ask('Administrator name');
            $email = $this->ask('Administrator email');
            $password = $this->secret('Password (at least 16 characters)');
            $confirmation = $this->secret('Confirm password');
            if (Validator::make(compact('name', 'email', 'password'), [
                'name' => 'required|string|max:255', 'email' => 'required|email|max:255',
                'password' => 'required|string|min:16|max:72',
            ])->fails() || $password !== $confirmation || strlen((string) $password) > 72) {
                $this->error('Invalid input or password confirmation.');
                return self::FAILURE;
            }
            DB::transaction(function () use ($name, $email, $password) {
                $role = Role::query()->where('name', 'super_admin')->where('guard_name', 'admin')->lockForUpdate()->firstOrFail();
                if (Admin::query()->exists()) {
                    throw new \RuntimeException('Administrator exists');
                }
                $admin = Admin::create(['name' => $name, 'email' => $email, 'password' => $password, 'is_active' => true]);
                $admin->assignRole($role);
            });
            $this->info('Initial administrator created.');
            return self::SUCCESS;
        } catch (Throwable) {
            $this->error('Administrator creation failed. Check migrations and admin role setup privately.');
            return self::FAILURE;
        }
    }
}
