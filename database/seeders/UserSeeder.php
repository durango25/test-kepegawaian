<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Carbon;

use App\Models\User;

use Faker\Factory as Faker;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $faker = Faker::create(config('app.faker_locale', 'id_ID'));
        $now = Carbon::now();

        // // Seeder faker
        // $user = User::create([
        //     'name' => 'Hanggara Bima Pramesti',
        //     'email' => 'hanggarabp123@gmail.com',
        //     'username' => 'durango',
        //     'phone_number' => '6282284674247',
        //     'email_verified_at' => date('Y-m-d H:i:s'),
        //     'password' => Hash::make('Njsgbimapockie123-'),
        //     'is_change_password' => 1,
        //     'level' => 1,
        //     'id_pegawai' => 6,
        //     'created_at' => Carbon::now(),
        //     'updated_at' => Carbon::now(),
        // ]);
    }
}
