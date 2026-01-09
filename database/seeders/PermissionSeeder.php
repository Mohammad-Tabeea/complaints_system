<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Permission::create(['name' => 'update_complaint_status']);
        Permission::create(['name' => 'view_complaints']);
        Permission::create(['name' => 'assign_complaint']);
        Permission::create(['name' => 'delete_complaint']);
    }
}
