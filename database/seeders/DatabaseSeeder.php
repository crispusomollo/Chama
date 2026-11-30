<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Minimalist Core Structural Framework Seeder.
     * ✨ SECURE DEFENSIVE EDITION: Avoids unique key constraint collisions.
     */
    public function run(): void
    {
        // 1. CHAMA CORE TENANT ANCHOR (Defensive firstOrCreate approach via query builder)
        $hasChama = DB::table('chamas')->where('id', 1)->exists();
        if (!$hasChama) {
            DB::table('chamas')->insert([
                'id'                   => 1,
                'name'                 => 'Umoja Investment Group Hub',
                'monthly_contribution' => 1500.00,
                'description'          => 'Core structural framework repository.',
                'created_at'           => now(),
                'updated_at'           => now()
            ]);
        }

        // 2. SPATIE AUTHORIZATION ROLES MAP (Defensive check)
        $roles = ['admin', 'treasurer', 'secretary', 'auditor', 'member'];
        foreach ($roles as $role) {
            $hasRole = DB::table('roles')->where('name', $role)->exists();
            if (!$hasRole) {
                DB::table('roles')->insert([
                    'name'       => $role,
                    'guard_name' => 'web',
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }
        }

        // 3. CORE OPERATOR USER PROFILE (Defensive check)
        $adminEmail = 'admin@chama.test';
        $user = User::where('email', $adminEmail)->first();
        
        if (!$user) {
            $user = User::create([
                'name'              => 'Chama Administrator',
                'email'             => $adminEmail,
                'password'          => Hash::make('secret123'),
                'email_verified_at' => now(),
            ]);
        }

        // Assign Spatie Role securely if not already linked
        $adminRoleId = DB::table('roles')->where('name', 'admin')->value('id');
        $hasRoleMapping = DB::table('model_has_roles')
            ->where('role_id', $adminRoleId)
            ->where('model_id', $user->id)
            ->exists();

        if (!$hasRoleMapping && $adminRoleId) {
            DB::table('model_has_roles')->insert([
                'role_id'    => $adminRoleId,
                'model_type' => 'App\Models\User',
                'model_id'   => $user->id
            ]);
        }

        // 4. FOUNDATIONAL SETTINGS BASE (Uses firstOrCreate to prevent unique key exceptions)
        $settingsBatch = [
            ['key' => 'chama_name', 'value' => 'Umoja Investment Group Hub'],
            ['key' => 'reporting_currency', 'value' => 'KES'],
            ['key' => 'financial_year_start', 'value' => '2026-01'],
            ['key' => 'statement_branding_title', 'value' => 'CHAMA YETU - GENERAL FINANCIAL STATEMENT'],
            ['key' => 'chart_theme_accent', 'value' => '#059669'],
            ['key' => 'scoring_engine_status', 'value' => 'enabled'],
        ];

        foreach ($settingsBatch as $setting) {
            // This prevents duplicate key constraint crashes perfectly
            Setting::firstOrCreate(
                ['key' => $setting['key']],
                ['value' => $setting['value']]
            );
        }

        $this->command->info('🏆 SUCCESS: System infrastructure database configuration rails are fully unified!');
    }
}
