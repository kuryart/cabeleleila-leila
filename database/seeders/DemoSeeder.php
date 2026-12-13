<?php

namespace Database\Seeders;

use App\Enums\AppointmentStatus;
use App\Enums\ServiceStatus;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use App\Services\AppointmentScheduler;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // Admin padrão (senha: password — troque em produção)
        $admin = User::firstOrCreate(
            ['email' => 'leila@cabeleleila.com'],
            [
                'name' => 'Leila',
                'password' => Hash::make('password'),
                'role' => UserRole::Admin,
                'email_verified_at' => now(),
            ]
        );

        // Clientes
        $clients = collect([
            ['name' => 'Ana Silva', 'email' => 'ana@example.com'],
            ['name' => 'Bruno Costa', 'email' => 'bruno@example.com'],
            ['name' => 'Carla Dias', 'email' => 'carla@example.com'],
            ['name' => 'Diego Rocha', 'email' => 'diego@example.com'],
            ['name' => 'Eva Martins', 'email' => 'eva@example.com'],
        ])->map(fn ($c) => User::firstOrCreate(
            ['email' => $c['email']],
            [
                'name' => $c['name'],
                'password' => Hash::make('password'),
                'role' => UserRole::Client,
                'email_verified_at' => now(),
            ]
        ));

        // Serviços
        $services = [
            ['name' => 'Corte feminino', 'duration_minutes' => 60, 'price_cents' => 8000],
            ['name' => 'Corte masculino', 'duration_minutes' => 45, 'price_cents' => 5000],
            ['name' => 'Escova', 'duration_minutes' => 45, 'price_cents' => 6000],
            ['name' => 'Coloração', 'duration_minutes' => 120, 'price_cents' => 20000],
            ['name' => 'Hidratação', 'duration_minutes' => 60, 'price_cents' => 12000],
            ['name' => 'Manicure', 'duration_minutes' => 30, 'price_cents' => 4000],
            ['name' => 'Pedicure', 'duration_minutes' => 45, 'price_cents' => 5000],
            ['name' => 'Design de sobrancelha', 'duration_minutes' => 30, 'price_cents' => 3500],
        ];
        foreach ($services as $s) {
            Service::firstOrCreate(['name' => $s['name']], $s + ['active' => true]);
        }

        // Agendamentos da semana atual + próximas
        $allServices = Service::all();
        $scheduler = app(AppointmentScheduler::class);
        $startOfWeek = Date::now()->startOfWeek()->setTime(9, 0);

        foreach ($clients as $i => $client) {
            $day = $startOfWeek->copy()->addDays($i % 5);
            $service = $allServices->random();

            $appointment = Appointment::create([
                'user_id' => $client->id,
                'scheduled_at' => $day->copy()->setTime(10 + $i, 0),
                'total_duration_minutes' => $service->duration_minutes,
                'total_cents' => $service->price_cents,
                'status' => $i % 3 === 0 ? AppointmentStatus::Confirmed : AppointmentStatus::Pending,
                'confirmed_at' => $i % 3 === 0 ? now() : null,
                'confirmed_by_user_id' => $i % 3 === 0 ? $admin->id : null,
            ]);

            $appointment->items()->create([
                'service_id' => $service->id,
                'status' => ServiceStatus::Pending,
                'price_cents_at_booking' => $service->price_cents,
                'duration_minutes_at_booking' => $service->duration_minutes,
            ]);
        }

        $this->command->info('Demo criado. Admin: leila@cabeleleila.com / password');
    }
}
