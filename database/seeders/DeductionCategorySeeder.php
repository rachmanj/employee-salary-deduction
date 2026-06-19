<?php

namespace Database\Seeders;

use App\Models\DeductionCategory;
use Illuminate\Database\Seeder;

class DeductionCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Tiket Beban Pribadi', 'type' => DeductionCategory::TYPE_ON_SLIP, 'sort_order' => 1],
            ['name' => 'Tagihan Telpon Beban Pribadi', 'type' => DeductionCategory::TYPE_ON_SLIP, 'sort_order' => 2],
            ['name' => 'Goodeva', 'type' => DeductionCategory::TYPE_ON_SLIP, 'sort_order' => 3],
            ['name' => 'BNI Simponi', 'type' => DeductionCategory::TYPE_OFF_SLIP_PERSONAL, 'sort_order' => 4],
            ['name' => 'Cicilan Rumah', 'type' => DeductionCategory::TYPE_OFF_SLIP_PERSONAL, 'sort_order' => 5],
            ['name' => 'Sumbangan Sukarela', 'type' => DeductionCategory::TYPE_OFF_SLIP_PERSONAL, 'sort_order' => 6],
            ['name' => 'Potongan Koperasi MAJU', 'type' => DeductionCategory::TYPE_OFF_SLIP_COOPERATIVE, 'sort_order' => 7],
        ];

        foreach ($categories as $category) {
            DeductionCategory::firstOrCreate(
                ['name' => $category['name']],
                $category
            );
        }
    }
}
