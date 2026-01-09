<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'citizen', 'guard_name' => 'web']);

        $user = User::updateOrCreate(
            
            [
                'email' => 'superadmin@example.com',
                'name' => 'Super Admin',
                'phone' => '0987643213',
                'last_name'=> 'moha',
                'father_name'=> 'moham',
                'password' => Hash::make('ChangeMe123!'),
                'email_verified_at' => now(),
                'role'=>'admin',
            ]
        );

        // عيّن دور admin عبر Spatie (إن لم يُعيّن بعد)
        if (method_exists($user, 'assignRole') && ! $user->hasRole('admin')) {
            $user->assignRole('admin');
        }

        // أنشئ توكن وصول شخصي لسهولة الاختبار (Sanctum)
        try {
            if (method_exists($user, 'createToken')) {
                $token = $user->createToken('initial_admin_token')->plainTextToken;

                // اطبعه في الكونسول عند تشغيل seeder
                if ($this->command) {
                    $this->command->info("✅ Admin ensured: {}");
                    $this->command->info("🔑 Admin token (copy now): {$token}");
                }

                Log::info("AdminSeeder created/updated admin: {}");
            } else {
                if ($this->command) {
                    $this->command->warn('User model does not support createToken(). Make sure HasApiTokens trait is used.');
                }
                Log::warning("AdminSeeder: createToken() not available on User model.");
            }
        } catch (\Exception $e) {
            if ($this->command) {
                $this->command->error('Failed to create admin token: ' . $e->getMessage());
            }
            Log::error('AdminSeeder token error: ' . $e->getMessage());
        }

        if ($this->command) {
            $this->command->warn('Remember to change the initial admin password on production.');
        }
    }
}
