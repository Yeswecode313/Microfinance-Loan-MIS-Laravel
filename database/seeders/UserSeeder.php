<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seeds the demonstration users: one administrator, one auditor, one
 * viewer, plus one branch manager and one field officer per branch.
 * All demonstration accounts share the documented demonstration
 * password; it is hashed here, never stored in plain text.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');

        User::updateOrCreate(
            ['email' => 'admin@mis.demo'],
            [
                'name' => 'System Administrator',
                'password' => $password,
                'role' => User::ROLE_ADMIN,
                'branch_id' => null,
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'auditor@mis.demo'],
            [
                'name' => 'Internal Auditor',
                'password' => $password,
                'role' => User::ROLE_AUDITOR,
                'branch_id' => null,
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'viewer@mis.demo'],
            [
                'name' => 'Report Viewer',
                'password' => $password,
                'role' => User::ROLE_VIEWER,
                'branch_id' => null,
                'email_verified_at' => now(),
            ]
        );

        foreach (Branch::all() as $branch) {
            $suffix = strtolower($branch->code);

            User::updateOrCreate(
                ['email' => 'manager.'.$suffix.'@mis.demo'],
                [
                    'name' => 'Branch Manager - '.$branch->name,
                    'password' => $password,
                    'role' => User::ROLE_BRANCH_MANAGER,
                    'branch_id' => $branch->id,
                    'email_verified_at' => now(),
                ]
            );

            User::updateOrCreate(
                ['email' => 'officer.'.$suffix.'@mis.demo'],
                [
                    'name' => 'Field Officer - '.$branch->name,
                    'password' => $password,
                    'role' => User::ROLE_FIELD_OFFICER,
                    'branch_id' => $branch->id,
                    'email_verified_at' => now(),
                ]
            );
        }
    }
}
