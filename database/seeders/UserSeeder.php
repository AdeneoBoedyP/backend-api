<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            // ── ADMIN ──────────────────────────────────────────────────
            [
                'id'               => Str::uuid(),
                'email'            => 'admin@gmail.com',
                'password'         => Hash::make('password'),
                'display_name'     => 'Admin Utama',
                'phone'            => '081200000001',
                'phone_verified'   => 1,
                'address'          => 'Jl. Admin No. 1, Malang',
                'latitude'         => -7.97572700,
                'longitude'        => 112.63286100,
                'default_address_id' => null,
                'photo_url'        => null,
                'ktp_photo'        => null,
                'role'             => 'admin',
                'merchant_type'    => null,
                'created_at'       => now(),
                'updated_at'       => now(),
            ],

            // ── MERCHANT (Catering) ────────────────────────────────────
            [
                'id'               => Str::uuid(),
                'email'            => 'merchant.catering@gmail.com',
                'password'         => Hash::make('password'),
                'display_name'     => 'Merchant Catering',
                'phone'            => '081200000002',
                'phone_verified'   => 1,
                'address'          => 'Jl. Merchant No. 2, Malang',
                'latitude'         => -7.96500000,
                'longitude'        => 112.61500000,
                'default_address_id' => null,
                'photo_url'        => null,
                'ktp_photo'        => null,
                'role'             => 'merchant',
                'merchant_type'    => 'catering',
                'created_at'       => now(),
                'updated_at'       => now(),
            ],

            // ── MERCHANT (Laundry) ─────────────────────────────────────
            [
                'id'               => Str::uuid(),
                'email'            => 'merchant.laundry@gmail.com',
                'password'         => Hash::make('password'),
                'display_name'     => 'Merchant Laundry',
                'phone'            => '081200000005',
                'phone_verified'   => 1,
                'address'          => 'Jl. Merchant No. 5, Malang',
                'latitude'         => -7.96700000,
                'longitude'        => 112.61700000,
                'default_address_id' => null,
                'photo_url'        => null,
                'ktp_photo'        => null,
                'role'             => 'merchant',
                'merchant_type'    => 'laundry',
                'created_at'       => now(),
                'updated_at'       => now(),
            ],

            // ── USER ───────────────────────────────────────────────────
            [
                'id'               => Str::uuid(),
                'email'            => 'user@gmail.com',
                'password'         => Hash::make('password'),
                'display_name'     => 'User Biasa',
                'phone'            => '081200000003',
                'phone_verified'   => 0,
                'address'          => null,
                'latitude'         => null,
                'longitude'        => null,
                'default_address_id' => null,
                'photo_url'        => null,
                'ktp_photo'        => null,
                'role'             => 'user',
                'merchant_type'    => null,
                'created_at'       => now(),
                'updated_at'       => now(),
            ],

            // ── OWNER ──────────────────────────────────────────────────
            [
                'id'               => Str::uuid(),
                'email'            => 'owner@gmail.com',
                'password'         => Hash::make('password'),
                'display_name'     => 'Owner Kos',
                'phone'            => '081200000004',
                'phone_verified'   => 1,
                'address'          => 'Jl. Owner No. 4, Malang',
                'latitude'         => -7.98000000,
                'longitude'        => 112.62000000,
                'default_address_id' => null,
                'photo_url'        => null,
                'ktp_photo'        => null,
                'role'             => 'owner',
                'merchant_type'    => null,
                'created_at'       => now(),
                'updated_at'       => now(),
            ],
        ];

        DB::table('users')->insert($users);
    }
}