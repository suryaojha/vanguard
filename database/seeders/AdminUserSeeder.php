<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        // ============================================================
        // DEFAULT SUPER ADMIN — Surya Ojha
        // Email: suryaojha507@gmail.com
        // Password: Surya@321
        // ============================================================

        $adminId = DB::table('users')->insertGetId([
            'name'              => 'Surya Ojha',
            'email'             => 'suryaojha507@gmail.com',
            'mobile'            => '9999999999',         // update with real mobile
            'password'          => Hash::make('Surya@321'),
            'referral_code'     => 'SURYA001',
            'kyc_status'        => 'approved',
            'status'            => 'active',
            'city'              => 'Nagpur',
            'state'             => 'Maharashtra',
            'email_verified_at' => now(),
            'mobile_verified_at'=> now(),
            'kyc_approved_at'   => now(),
            'created_at'        => now(),
            'updated_at'        => now(),
        ]);

        // Create 5 wallets for admin
        foreach (['main', 'deposit', 'investment', 'referral', 'bonus'] as $type) {
            DB::table('wallets')->insert([
                'user_id'     => $adminId,
                'wallet_type' => $type,
                'balance'     => 0,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
        }

        // Create or find super-admin role
        $roleId = DB::table('roles')->where('slug', 'super-admin')->value('id');
        if (!$roleId) {
            $roleId = DB::table('roles')->insertGetId([
                'name'        => 'Super Admin',
                'slug'        => 'super-admin',
                'description' => 'Full platform access',
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
        }

        // Attach role to admin user
        DB::table('user_roles')->insertOrIgnore([
            'user_id'    => $adminId,
            'role_id'    => $roleId,
            'created_at' => now(),
        ]);

        $this->command->info('✅ Admin created: suryaojha507@gmail.com / Surya@321');
        $this->command->info('   Admin ID: ' . $adminId);
        $this->command->warn('⚠️  Change this password after first login!');
    }
}
