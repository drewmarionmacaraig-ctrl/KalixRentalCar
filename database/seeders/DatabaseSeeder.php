<?php

namespace Database\Seeders;

use App\Models\Addon;
use App\Models\PaymentMethod;
use App\Models\PaymentSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Admin user (only seed if no users exist so admin password edits persist)
        if (! User::exists()) {
            User::create([
                'name' => 'KLX Admin',
                'email' => 'admin@kalixrental.ph',
                'password' => Hash::make('password'),
            ]);
        }

        // Payment settings (Percentage 50% default, Fixed 5000 option, 6% credit card fee)
        PaymentSetting::current();

        // Default Payment Methods (only seed if empty)
        if (PaymentMethod::count() === 0) {
            $defaultMethods = [
                [
                    'code' => 'gcash',
                    'name' => 'GCash',
                    'account_name' => 'KLX Affordable Cars for Rent',
                    'account_number' => '0907-883-8861',
                    'sort_order' => 1,
                ],
                [
                    'code' => 'palawanpay',
                    'name' => 'PalawanPay',
                    'account_name' => 'KLX Affordable Cars for Rent',
                    'account_number' => '0907-883-8861',
                    'sort_order' => 2,
                ],
                [
                    'code' => 'bank_transfer',
                    'name' => 'Bank Transfer (BDO / BPI)',
                    'account_name' => 'KLX Affordable Cars for Rent',
                    'account_number' => '0012-3456-7890',
                    'sort_order' => 3,
                ],
            ];
            foreach ($defaultMethods as $m) {
                PaymentMethod::create($m + ['is_enabled' => true]);
            }
        }

        // Default Add-ons (only seed if empty)
        if (Addon::count() === 0) {
            $addons = [
                [
                    'name' => 'Professional Driver',
                    'description' => 'Experienced Palawan local driver (8 hrs/day, excludes driver meals/accommodation for out-of-town).',
                    'pricing_type' => 'per_day',
                    'price' => 1000.00,
                    'is_active' => true,
                ],
                [
                    'name' => 'Child Safety Seat',
                    'description' => 'ISOFIX/belt-compatible toddler or infant car seat.',
                    'pricing_type' => 'per_day',
                    'price' => 250.00,
                    'is_active' => true,
                ],
                [
                    'name' => 'Carwash Fee',
                    'description' => 'Mandatory standard carwash fee for 4-wheel vehicles upon return.',
                    'pricing_type' => 'flat',
                    'price' => 300.00,
                    'applies_to_scope' => 'four_wheels',
                    'is_mandatory' => true,
                    'is_active' => true,
                ],
                [
                    'name' => 'Delivery Fee',
                    'description' => 'Mandatory vehicle delivery fee when delivery is selected (rate editable in Admin).',
                    'pricing_type' => 'flat',
                    'price' => 500.00,
                    'applies_to_scope' => 'all',
                    'is_mandatory' => false,
                    'is_delivery_fee' => true,
                    'is_active' => true,
                ],
                [
                    'name' => 'El Nido / San Vicente Out-of-Town Permit',
                    'description' => 'Extended northern Palawan travel clearance & roadside support.',
                    'pricing_type' => 'flat',
                    'price' => 1500.00,
                    'is_active' => true,
                ],
                [
                    'name' => 'Roof Rack / Cargo Carrier',
                    'description' => 'Extra luggage capacity for surfboards or group travel.',
                    'pricing_type' => 'per_day',
                    'price' => 300.00,
                    'is_active' => true,
                ],
            ];

            foreach ($addons as $addonData) {
                Addon::create($addonData);
            }
        }
    }
}
