<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PlanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Plans are usually managed in Stripe, but we keep a local reference or simple seeder
        $plans = [
            [
                'name' => 'Starter',
                'stripe_price_id' => 'price_starter_1997',
                'price' => 1997,
                'features' => json_encode(['50 Targets', 'Email Alerts', 'Tor Access']),
            ],
            [
                'name' => 'Professional',
                'stripe_price_id' => 'price_pro_4997',
                'price' => 4997,
                'features' => json_encode(['500 Targets', 'Telegram + Slack', 'CV Screenshots', 'PDF Reports']),
            ],
            [
                'name' => 'Enterprise',
                'stripe_price_id' => 'price_ent_12500',
                'price' => 12500,
                'features' => json_encode(['Unlimited Targets', 'Custom Scrapers', 'API Access', 'Dedicated .onion']),
            ],
        ];

        // This is a placeholder since plans are mostly Stripe-side with Cashier
        $this->command->info("Plans defined. Ensure price IDs: price_starter_1997, price_pro_4997, price_ent_12500 are created in Stripe.");
    }
}
