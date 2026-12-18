<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (['Fiction', 'Literature', 'Technology', 'Science', 'History', 'Mathematics'] as $name) {
            Category::firstOrCreate(['name' => $name]);
        }
    }
}
