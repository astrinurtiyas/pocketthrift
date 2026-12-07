<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run()
    {
        $categories = [
            ['name' => 'Women', 'slug' => 'women'],
            ['name' => 'Men', 'slug' => 'men'],
            ['name' => 'Kids', 'slug' => 'kids'],
            ['name' => 'Accessories / Bags', 'slug' => 'accessories-bags'],
        ];

        $builder = $this->db->table('categories');

        foreach ($categories as $category) {
            $exists = $builder->where('slug', $category['slug'])->get()->getRowArray();
            if (! $exists) {
                $builder->insert($category);
            }
        }
    }
}
