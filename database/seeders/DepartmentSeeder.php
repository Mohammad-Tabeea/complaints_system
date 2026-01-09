<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Department;
use Illuminate\Support\Facades\Log;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            ['name' => 'finance', 'description' => 'Police department handling law enforcement'],
            ['name' => 'tech', 'description' => 'Health department handling medical issues'],
            ['name' => 'hr', 'description' => 'Education department handling schools and universities'],
            ['name' => 'admin_staff', 'description' => 'Education department handling schools and universities'],
            ['name' => 'admin_staff', 'description' => 'Education department handling schools and universities'],

        ];
        foreach ($departments as $dept) {
            try {
                Department::updateOrCreate(
                    ['name' => $dept['name']], // Prevent duplicates
                    ['description' => $dept['description']]
                );
                Log::info("✅ Department created or updated: {$dept['name']}");
            } catch (\Exception $e) {
                Log::error("❌ Failed to create department {$dept['name']}: " . $e->getMessage());
            }
        }
    }
}
