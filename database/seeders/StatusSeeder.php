<?php

namespace Database\Seeders;

use App\Models\status;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class StatusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $statuses = [
            ['name' => 'new', 'display_name' => 'جديدة'],
            ['name' => 'in_progress', 'display_name' => 'قيد المعالجة'],
            ['name' => 'completed', 'display_name' => 'منجزة'],
            ['name' => 'rejected', 'display_name' => 'مرفوضة'],
        ];
        foreach ($statuses as $status) {
            Status::create($status);
        }
    }
}
