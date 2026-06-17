<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

use Faker\Factory as Faker;

use App\Models\Pegawai;

class PegawaiSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $faker = Faker::create(config('app.faker_locale', 'id_ID'));

        $data = [
            ['id_pegawai' => 1, 'nama' => 'Andi Pratama', 'gelar' => 'S1', 'id_jabatan' => 2],
            ['id_pegawai' => 2, 'nama' => 'Budi Hartono', 'gelar' => 'D3', 'id_jabatan' => 1],
            ['id_pegawai' => 3, 'nama' => 'Clara Wijaya', 'gelar' => 'S2', 'id_jabatan' => 3],
            ['id_pegawai' => 4, 'nama' => 'Dian Novita', 'gelar' => 'S1', 'id_jabatan' => 4],
            ['id_pegawai' => 5, 'nama' => 'Taufik Hidayat', 'gelar' => 'D3', 'id_jabatan' => 1],
            ['id_pegawai' => 6, 'nama' => 'Hanggara Bima Pramesti', 'gelar' => 'S1', 'id_jabatan' => 3],
        ];

        foreach ($data as $row) {
            $pegawai = Pegawai::updateOrCreate(['id_pegawai' => $row['id_pegawai']], $row);
            $pegawai->user()->updateOrCreate([], [
                'name' => $row['nama'],
                'email' => strtolower(str_replace(' ', '', $row['nama'])) . '@example.com',
                'username' => strtolower(str_replace(' ', '', $row['nama'])),
                'phone_number' => '628' . $faker->unique()->numberBetween(1000000000, 9999999999),
                'email_verified_at' => date('Y-m-d H:i:s'),
                'password' => bcrypt('Password123-'),
                'is_change_password' => 1,
                'level' => 1,
            ]);
        }
    }
}
