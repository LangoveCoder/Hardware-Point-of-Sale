<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategoriesSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->categories() as $cat) {
            Category::query()->updateOrCreate(
                ['code' => $cat['code']],
                [
                    'name'      => $cat['name'],
                    'slug'      => Str::slug($cat['name']),
                    'is_active' => true,
                ]
            );
        }
    }

    /** @return array<int, array{code: string, name: string}> */
    private function categories(): array
    {
        return [
            ['code' => 'TILE',    'name' => 'Tiles'],
            ['code' => 'MARBLE',  'name' => 'Marble'],
            ['code' => 'PLUMB',   'name' => 'Plumbing'],
            ['code' => 'SANIT',   'name' => 'Sanitary'],
            ['code' => 'PAINT',   'name' => 'Paint'],
            ['code' => 'ELEC',    'name' => 'Electrical'],
            ['code' => 'HARDW',   'name' => 'Hardware'],
            ['code' => 'CEMENT',  'name' => 'Cement & Adhesives'],
        ];
    }
}
