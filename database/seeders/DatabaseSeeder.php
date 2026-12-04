<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Seeds the demonstration dataset (synthetic sample data for
 * demonstration) in dependency order.
 *
 * Order notes:
 * - AccountSeeder runs first so ledger posting can resolve account codes.
 * - BranchSeeder runs before UserSeeder so branch-scoped users
 *   (branch managers, field officers) can reference their branch.
 * - All financial seeding flows through the domain services
 *   (LoanService, SavingsService, RepaymentService), never through
 *   direct inserts for ledger-affecting data.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Demonstration data must never be seeded into a production
        // system: the demo users (admin@mis.demo / password) exist only
        // for local evaluation. Refuse outright in production.
        if (app()->environment('production')) {
            $this->command->warn('Refusing to seed demonstration data in production.');

            return;
        }

        // Speed up the large demonstration seed on local SQLite only:
        // the seeder performs thousands of small writes through the
        // domain services, and per-commit fsync dominates the runtime.
        // This is a local-seed optimisation only and does not affect
        // application behaviour or the production MySQL target.
        if (\Illuminate\Support\Facades\DB::connection()->getDriverName() === 'sqlite') {
            \Illuminate\Support\Facades\DB::statement('PRAGMA journal_mode = WAL');
            \Illuminate\Support\Facades\DB::statement('PRAGMA synchronous = OFF');
        }

        $this->call([
            AccountSeeder::class,
            BranchSeeder::class,
            UserSeeder::class,
            CentreSeeder::class,
            GroupSeeder::class,
            LoanProductSeeder::class,
            MemberSeeder::class,
            LoanSeeder::class,
            SavingsSeeder::class,
            CollectionSeeder::class,
            BranchTargetSeeder::class,
        ]);
    }
}
