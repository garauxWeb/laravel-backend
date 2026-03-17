<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            ['key' => 'personal', 'order' => 1],
            ['key' => 'projects', 'order' => 2],
            ['key' => 'work', 'order' => 3],
            ['key' => 'home', 'order' => 4],
            ['key' => 'training', 'order' => 5],
        ];

        foreach ($categories as $category) {
            Category::create($category);
        }
    }
}
