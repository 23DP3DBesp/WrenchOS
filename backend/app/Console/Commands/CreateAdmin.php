<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdmin extends Command
{
    protected $signature = 'wrench:admin {email : Email address of the new administrator}';

    protected $description = 'Create an administrator using an interactive, hidden password prompt';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Run this command interactively to choose a password.');

            return self::FAILURE;
        }
        $data = ['email' => strtolower($this->argument('email')), 'name' => $this->ask('Name'), 'password' => $this->secret('Password (12+ characters, letters and numbers)')];
        $validator = Validator::make($data, ['email' => ['required', 'email', 'max:255', 'unique:users,email'], 'name' => ['required', 'string', 'max:255'], 'password' => ['required', 'string', 'max:255', Password::min(12)->letters()->numbers()]]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

return self::FAILURE;
        }
        if ($data['password'] !== $this->secret('Confirm password')) {
            $this->error('Passwords do not match.');

            return self::FAILURE;
        }
        $user = new User($data);
        $user->role = 'Admin';
        $user->save();
        $this->info('Administrator created. Sign in with the email and password you chose.');

        return self::SUCCESS;
    }
}
