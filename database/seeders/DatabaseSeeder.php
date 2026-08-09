<?php

namespace Database\Seeders;

use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\Location;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);

        $admin = User::firstOrCreate(
            ['email' => 'admin@clinic.test'],
            ['name' => 'Clinic Admin', 'password' => Hash::make('password')]
        );
        $admin->syncRoles(['admin']);

        $globalAdmin = User::firstOrCreate(
            ['email' => 'global-admin@clinic.test'],
            ['name' => 'Global Admin', 'password' => Hash::make('password')]
        );
        $globalAdmin->syncRoles(['global_admin']);

        $services = collect([
            'Consultation',
            'Prescription',
            'Medical Certificate',
            'Pathology / Lab Tests',
            'Vaccination',
            'X-Ray / Imaging',
            'Health Screening',
            'Minor Surgery',
            'Physiotherapy Session',
            'Dental Cleaning',
            'Eye Test',
            'Ultrasound',
        ])->map(fn ($name) => Service::firstOrCreate(['name' => $name]));

        $clinics = [
            ['name' => 'City Central GP Clinic', 'type' => 'GP', 'location' => 'Colombo', 'address' => '12 Galle Road, Colombo 03', 'phone' => '011-2233445', 'services' => ['Consultation', 'Prescription', 'Medical Certificate', 'Vaccination']],
            ['name' => 'Bright Smile Dental Care', 'type' => 'Dental', 'location' => 'Colombo', 'address' => '45 Duplication Road, Colombo 04', 'phone' => '011-2233446', 'services' => ['Consultation', 'Dental Cleaning', 'X-Ray / Imaging']],
            ['name' => 'Clearskin Dermatology Center', 'type' => 'Skin', 'location' => 'Kandy', 'address' => '8 Peradeniya Road, Kandy', 'phone' => '081-2233447', 'services' => ['Consultation', 'Prescription', 'Minor Surgery']],
            ['name' => 'Metro Pathology Labs', 'type' => 'Pathology', 'location' => 'Colombo', 'address' => '90 Union Place, Colombo 02', 'phone' => '011-2233448', 'services' => ['Pathology / Lab Tests', 'Health Screening', 'Ultrasound']],
            ['name' => 'Little Ones Pediatric Clinic', 'type' => 'Pediatric', 'location' => 'Galle', 'address' => '3 Lighthouse Street, Galle', 'phone' => '091-2233449', 'services' => ['Consultation', 'Vaccination', 'Medical Certificate']],
            ['name' => 'Heartcare Cardiology Clinic', 'type' => 'Cardiology', 'location' => 'Colombo', 'address' => '77 Havelock Road, Colombo 05', 'phone' => '011-2233450', 'services' => ['Consultation', 'Health Screening', 'Ultrasound']],
            ['name' => 'ClearVision Eye Clinic', 'type' => 'Eye Care', 'location' => 'Negombo', 'address' => '21 Lewis Place, Negombo', 'phone' => '031-2233451', 'services' => ['Consultation', 'Eye Test']],
            ['name' => 'MoveWell Physiotherapy', 'type' => 'Physiotherapy', 'location' => 'Kandy', 'address' => '14 Katugastota Road, Kandy', 'phone' => '081-2233452', 'services' => ['Consultation', 'Physiotherapy Session', 'Medical Certificate']],
            ['name' => 'SoundCare ENT Clinic', 'type' => 'ENT', 'location' => 'Galle', 'address' => '5 Wackwella Road, Galle', 'phone' => '091-2233453', 'services' => ['Consultation', 'Prescription', 'Minor Surgery']],
        ];

        $locations = collect($clinics)
            ->pluck('location')
            ->unique()
            ->mapWithKeys(fn ($name) => [$name => Location::firstOrCreate(['name' => $name])->id]);

        foreach ($clinics as $data) {
            $serviceNames = $data['services'];
            unset($data['services']);
            $data['location_id'] = $locations[$data['location']];
            unset($data['location']);

            $clinic = Clinic::firstOrCreate(['name' => $data['name']], $data);

            $clinic->services()->sync(
                $services->whereIn('name', $serviceNames)->pluck('id')
            );

            Doctor::factory()->count(random_int(1, 3))->create([
                'clinic_id' => $clinic->id,
                'specialty' => $clinic->type,
            ]);
        }
    }
}

