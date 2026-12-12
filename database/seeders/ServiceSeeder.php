<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            ['name' => 'Corte feminino',         'duration_minutes' => 60,  'price_cents' => 8000],
            ['name' => 'Corte masculino',        'duration_minutes' => 45,  'price_cents' => 5000],
            ['name' => 'Escova',                 'duration_minutes' => 45,  'price_cents' => 6000],
            ['name' => 'Coloração',              'duration_minutes' => 120, 'price_cents' => 20000],
            ['name' => 'Hidratação',             'duration_minutes' => 60,  'price_cents' => 12000],
            ['name' => 'Manicure',               'duration_minutes' => 30,  'price_cents' => 4000],
            ['name' => 'Pedicure',               'duration_minutes' => 45,  'price_cents' => 5000],
            ['name' => 'Design de sobrancelha',  'duration_minutes' => 30,  'price_cents' => 3500],
        ];

        foreach ($services as $s) {
            Service::firstOrCreate(['name' => $s['name']], $s + ['active' => true]);
        }
    }
}
