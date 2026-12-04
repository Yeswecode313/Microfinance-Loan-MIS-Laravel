<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\LoanService;
use Illuminate\Console\Command;

/**
 * Refresh arrears flags: instalments past their due date and unpaid
 * become overdue, and loans with any overdue instalment become arrears.
 * Arrears are set automatically by this command (and by the loan and
 * repayment services) — never by hand.
 */
class RefreshArrears extends Command
{
    protected $signature = 'loans:refresh-arrears';

    protected $description = 'Mark overdue instalments and update loan arrears flags.';

    public function handle(LoanService $loans): int
    {
        $loans->refreshArrears();

        $this->info('Arrears refreshed.');

        return self::SUCCESS;
    }
}
