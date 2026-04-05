<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $settings = [
            // Analysis Configuration
            [
                'key' => 'default_algorithm',
                'value' => 'apriori',
                'type' => 'select',
                'group' => 'analysis',
                'label' => 'Default Algorithm',
                'options' => json_encode(['apriori' => 'Apriori', 'fpgrowth' => 'FP-Growth', 'eclat' => 'Eclat']),
            ],
            [
                'key' => 'default_min_support',
                'value' => '0.01',
                'type' => 'number',
                'group' => 'analysis',
                'label' => 'Default Min Support',
                'options' => null,
            ],
            [
                'key' => 'default_min_confidence',
                'value' => '0.1',
                'type' => 'number',
                'group' => 'analysis',
                'label' => 'Default Min Confidence',
                'options' => null,
            ],
            [
                'key' => 'max_transaction_limit',
                'value' => '10000',
                'type' => 'number',
                'group' => 'analysis',
                'label' => 'Max Transaction Limit',
                'options' => null,
            ],

            // Data Maintenance
            [
                'key' => 'auto_delete_history',
                'value' => '30',
                'type' => 'select',
                'group' => 'maintenance',
                'label' => 'Auto Delete History (Days)',
                'options' => json_encode(['0' => 'Never', '7' => '7 Days', '30' => '30 Days', '90' => '90 Days']),
            ],
        ];

        foreach ($settings as $setting) {
            Setting::updateOrCreate(['key' => $setting['key']], $setting);
        }
    }
}
