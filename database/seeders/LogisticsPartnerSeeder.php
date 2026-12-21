<?php

namespace Database\Seeders;

use App\Models\LogisticsPartner;
use Illuminate\Database\Seeder;

class LogisticsPartnerSeeder extends Seeder
{
    public function run(): void
    {
        $partners = [
            [
                'code' => 'supplylink-express',
                'name' => 'SupplyLink Express (Sponsor Utama)',
                'is_sponsored' => true,
                'is_default' => true,
                'fee_discount_percent' => 1.00,
                'base_shipping_cost' => 15000,
                'estimated_days' => 'Same Day / 1 hari',
                'is_active' => true,
            ],
            [
                'code' => 'agro-cargo',
                'name' => 'AgroCargo ColdChain (Sponsor)',
                'is_sponsored' => true,
                'is_default' => false,
                'fee_discount_percent' => 0.75,
                'base_shipping_cost' => 22000,
                'estimated_days' => '1 hari (Berpendingin)',
                'is_active' => true,
            ],
            [
                'code' => 'armada-mandiri',
                'name' => 'Armada Reguler / Ambil Sendiri',
                'is_sponsored' => false,
                'is_default' => false,
                'fee_discount_percent' => 0.00,
                'base_shipping_cost' => 0,
                'estimated_days' => 'Sesuai kesepakatan',
                'is_active' => true,
            ],
        ];

        foreach ($partners as $partner) {
            LogisticsPartner::query()->updateOrCreate(
                ['code' => $partner['code']],
                $partner,
            );
        }
    }
}
