<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Role::firstOrCreate(['name' => 'admin']);
        Role::firstOrCreate(['name' => 'citizen']);
        Role::firstOrCreate(['name' => 'finance']);      // مالية
        Role::firstOrCreate(['name' => 'tech']);         // تقنية
        Role::firstOrCreate(['name' => 'hr']);           // موارد بشرية
        Role::firstOrCreate(['name' => 'support']);      // دعم
        Role::firstOrCreate(['name' => 'admin_staff']);
    }
}
