<?php

namespace App\Services;

use App\DTOs\ForgotPasswordDTO;
use App\DTOs\RegisterUserDTO;
use App\DTOs\ResetPasswordDTO;
use App\DTOs\VerifyOtpPasswordDTO;
use App\Models\Otp;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Exception;
use App\DTOs\AdminLoginDTO;

use App\Jobs\SendOtpJob;

class AuthService
{
    public function register(RegisterUserDTO $dto)
    {
        return DB::transaction(function () use ($dto) {
            try {
                $user = User::create([
                    'name' => $dto->name,
                    'last_name' => $dto->last_name,
                    'father_name' => $dto->father_name,
                    'email' => $dto->email,
                    'phone' => $dto->phone,
                    'password' => Hash::make($dto->password),
                    'role' => $dto->role ?? 'citizen',
                ]);

                if (method_exists($user, 'assignRole') && $dto->role) {
                    $user->assignRole($dto->role);
                }

                SendOtpJob::dispatch($user);

                $token = $user->createToken('auth_token')->plainTextToken;

                Log::info(" User registered: {$user->email}");
                return ['user' => $user, 'token' => $token];
            } catch (Exception $e) {
                Log::error(' Registration transaction failed: ' . $e->getMessage());
                throw $e;
            }
        });
    }

   




    public function login(string $email, string $password)
    {
        try {
            $user = User::where('email', $email)->first();

            if (!$user) {
                Log::warning("️ Login failed: user not found: {$email}");
                return null;
            }

            if (!Hash::check($password, $user->password)) {
                Log::warning("Login failed: incorrect password for {$email}");
                return null;
            }

            if (!$user->email_verified_at) {
                Log::warning(" Login failed: unverified account {$email}");
                return null;
            }

            Log::info(" User logged in: {$email}");
            return $user;
        } catch (Exception $e) {
            Log::error(" Login error for {$email}: " . $e->getMessage());
            return null;
        }
    }



    public function adminLogin(AdminLoginDTO $dto): ?User
    {
        $user = User::where('email', $dto->email)->first();

        if (!$user || !Hash::check($dto->password, $user->password)) {
            return null;
        }
        return $user;
    }
}
