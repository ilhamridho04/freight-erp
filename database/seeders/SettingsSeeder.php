<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    /**
     * Seed the settings table from the current config defaults (.env).
     */
    public function run(): void
    {
        $defaults = [
            'company.name' => config('company.name'),
            'company.legal_name' => config('company.legal_name'),
            'company.address' => config('company.address'),
            'company.city' => config('company.city'),
            'company.country' => config('company.country'),
            'company.phone' => config('company.phone'),
            'company.email' => config('company.email'),
            'company.website' => config('company.website'),
            'company.npwp' => config('company.npwp'),
            'company.currency' => config('company.currency'),
            'company.bank.name' => config('company.bank.name'),
            'company.bank.account_title' => config('company.bank.account_title'),
            'company.bank.account_number' => config('company.bank.account_number'),
            'company.bank.iban' => config('company.bank.iban'),
            'company.bank.swift' => config('company.bank.swift'),
            'tax.ppn_rate' => config('tax.ppn_rate'),
            'tax.pph_rate' => config('tax.pph_rate'),
        ];

        foreach ($defaults as $key => $value) {
            if (! Setting::query()->where('key', $key)->exists()) {
                Setting::set($key, $value);
            }
        }
    }
}
