<?php

namespace Database\Seeders;

use App\Models\Task;
use Illuminate\Database\Seeder;

class TaskSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create 15 pending tasks and 5 completed tasks
        Task::factory()->count(15)->pending()->create();
        Task::factory()->count(5)->completed()->create();
    }
}
