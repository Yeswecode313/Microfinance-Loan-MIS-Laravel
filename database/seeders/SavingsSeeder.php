<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Member;
use App\Models\User;
use App\Services\SavingsService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Seeds savings accounts through SavingsService (open / deposit /
 * withdraw), so ledger postings stay consistent. 350 members receive a
 * general savings account with regular deposits, 150 members receive a
 * DPS account with monthly deposits. All values are synthetic sample
 * data for demonstration.
 */
class SavingsSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@mis.demo')->firstOrFail();
        $savingsService = app(SavingsService::class);

        foreach (Member::inRandomOrder()->limit(350)->get() as $member) {
            $account = $savingsService->openAccount($member, 'general', $admin);

            $date = Carbon::now()->subMonths(random_int(6, 12));
            $deposits = random_int(1, 6);

            for ($k = 0; $k < $deposits; $k++) {
                $date = $date->copy()->addDays(random_int(7, 45));

                if ($date->isFuture()) {
                    break;
                }

                $savingsService->deposit(
                    $account->fresh(),
                    $this->money(random_int(500, 5000)),
                    $date->toDateString(),
                    $admin
                );
            }

            $account = $account->fresh();

            if (random_int(1, 100) <= 30 && bccomp((string) $account->balance, '1000.00', 2) > 0) {
                $savingsService->withdraw(
                    $account,
                    '1000.00',
                    Carbon::now()->subDays(random_int(0, 30))->toDateString(),
                    $admin
                );
            }
        }

        foreach (Member::inRandomOrder()->limit(150)->get() as $member) {
            $account = $savingsService->openAccount($member, 'dps', $admin);

            $date = Carbon::now()->subMonths(random_int(3, 12));
            $deposits = random_int(3, 12);

            for ($k = 0; $k < $deposits; $k++) {
                $date = $date->copy()->addDays(random_int(25, 35));

                if ($date->isFuture()) {
                    break;
                }

                $savingsService->deposit(
                    $account->fresh(),
                    $this->money(random_int(1000, 2000)),
                    $date->toDateString(),
                    $admin
                );
            }
        }
    }

    private function money(int $amount): string
    {
        return number_format($amount, 2, '.', '');
    }
}
