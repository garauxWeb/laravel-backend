<?php

namespace Database\Seeders;

use App\Models\Subtask;
use Illuminate\Database\Seeder;

class SubTaskSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Crea 20 tasks casuali
        Subtask::factory()->count(20)->create();

        // Oppure con un mix specifico
        Subtask::factory()->count(10)->pending()->create();
        Subtask::factory()->count(5)->completed()->create();
    }
}
