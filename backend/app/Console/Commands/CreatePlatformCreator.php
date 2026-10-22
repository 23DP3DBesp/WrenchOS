<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

#[Signature('wrench:platform-creator')]
#[Description('Create the single initial WrenchOS platform creator account')]
class CreatePlatformCreator extends Command
{
    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Run this command interactively. Passwords cannot be supplied as command arguments.');

            return self::FAILURE;
        }

        if (User::query()->where('system_role', User::SYSTEM_ROLE_PLATFORM_CREATOR)->exists()) {
            $this->error('A platform creator already exists. This command cannot replace or add another creator.');

            return self::FAILURE;
        }

        $data = [
            'name' => $this->ask('Name'),
            'email' => strtolower((string) $this->ask('Email address')),
            'password' => $this->secret('Password (12+ characters, letters and numbers)'),
        ];
        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'max:255', Password::min(12)->letters()->numbers()],
        ]);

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

        $user = DB::transaction(function () use ($data): User {
            $user = new User([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
            ]);
            $user->role = 'User';
            $user->system_role = User::SYSTEM_ROLE_PLATFORM_CREATOR;
            $user->is_active = true;
            $user->save();

            return $user;
        });
        $user->sendEmailVerificationNotification();

        $this->info('Platform creator created. Confirm the email, sign in, then open /platform.');

        return self::SUCCESS;
    }
}
