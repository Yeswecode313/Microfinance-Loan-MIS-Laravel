<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Loan;
use Carbon\Carbon;
use DomainException;

/**
 * Generates repayment schedules from a loan's frozen (snapshot) values.
 *
 * Money is handled as decimal strings with bcmath, scale 2. Each
 * instalment is rounded to 2 decimals and the LAST instalment is
 * adjusted so the schedule totals match the principal plus total
 * interest exactly.
 */
class ScheduleService
{
    /**
     * Build the schedule rows for a disbursed loan, using the loan's
     * frozen interest rate, interest method and term — never the
     * product's current values.
     *
     * @return array<int, array{installment_no: int, due_date: string, principal_due: string, interest_due: string, total_due: string}>
     */
    public function generate(Loan $loan): array
    {
        if ($loan->disbursement_date === null) {
            throw new DomainException('Cannot generate a schedule for a loan without a disbursement date.');
        }

        $start = $loan->disbursement_date instanceof Carbon
            ? $loan->disbursement_date->copy()->startOfDay()
            : Carbon::parse((string) $loan->disbursement_date)->startOfDay();

        $principal = (string) $loan->principal;
        $rate = (string) $loan->interest_rate;
        $term = (int) $loan->term_months;

        return match ($loan->interest_method) {
            'flat' => $this->flatSchedule($principal, $rate, $term, $start),
            'declining' => $this->decliningSchedule($principal, $rate, $term, $start),
            default => throw new DomainException(
                "Unknown interest method '{$loan->interest_method}' on loan {$loan->loan_no}."
            ),
        };
    }

    /**
     * Flat method: total interest = principal x (monthly rate / 100) x term;
     * each instalment = (principal + total interest) / term, rounded to
     * 2 decimals, with the last instalment adjusted to match the totals.
     *
     * @return array<int, array{installment_no: int, due_date: string, principal_due: string, interest_due: string, total_due: string}>
     */
    public function flatSchedule(string $principal, string $monthlyRate, int $term, Carbon $start): array
    {
        $this->guardInputs($principal, $monthlyRate, $term);

        $rateDecimal = bcdiv($monthlyRate, '100', 8);
        $totalInterest = self::round2(
            bcmul(bcmul($principal, $rateDecimal, 8), (string) $term, 8)
        );
        $principalPer = self::round2(bcdiv($principal, (string) $term, 8));
        $interestPer = self::round2(bcdiv($totalInterest, (string) $term, 8));

        $rows = [];
        $principalAccumulated = '0.00';
        $interestAccumulated = '0.00';

        for ($i = 1; $i <= $term; $i++) {
            if ($i === $term) {
                // Last instalment absorbs all rounding remainder.
                $principalDue = bcsub($principal, $principalAccumulated, 2);
                $interestDue = bcsub($totalInterest, $interestAccumulated, 2);
            } else {
                $principalDue = $principalPer;
                $interestDue = $interestPer;
                $principalAccumulated = bcadd($principalAccumulated, $principalDue, 2);
                $interestAccumulated = bcadd($interestAccumulated, $interestDue, 2);
            }

            $rows[] = $this->row($i, $start, $principalDue, $interestDue);
        }

        return $rows;
    }

    /**
     * Declining-balance method: interest each month is charged on the
     * outstanding principal; the instalment is the amortising amount
     * (EMI) that brings the balance to zero on the final due date.
     * The last instalment pays off whatever principal remains.
     *
     * @return array<int, array{installment_no: int, due_date: string, principal_due: string, interest_due: string, total_due: string}>
     */
    public function decliningSchedule(string $principal, string $monthlyRate, int $term, Carbon $start): array
    {
        $this->guardInputs($principal, $monthlyRate, $term);

        $rateDecimal = bcdiv($monthlyRate, '100', 10);

        if (bccomp($rateDecimal, '0', 10) === 0) {
            // Zero rate: equal principal instalments, no interest.
            $principalPer = self::round2(bcdiv($principal, (string) $term, 8));
            $rows = [];
            $accumulated = '0.00';

            for ($i = 1; $i <= $term; $i++) {
                $principalDue = $i === $term
                    ? bcsub($principal, $accumulated, 2)
                    : $principalPer;

                if ($i !== $term) {
                    $accumulated = bcadd($accumulated, $principalDue, 2);
                }

                $rows[] = $this->row($i, $start, $principalDue, '0.00');
            }

            return $rows;
        }

        // EMI = P x r x (1+r)^n / ((1+r)^n - 1), computed with bcmath.
        $factor = bcpow(bcadd('1', $rateDecimal, 10), (string) $term, 10);
        $emi = self::round2(
            bcdiv(
                bcmul(bcmul($principal, $rateDecimal, 10), $factor, 10),
                bcsub($factor, '1', 10),
                10
            )
        );

        $rows = [];
        $balance = $principal;

        for ($i = 1; $i <= $term; $i++) {
            $interestDue = self::round2(bcmul($balance, $rateDecimal, 10));

            if ($i === $term) {
                // Final instalment clears the remaining principal exactly.
                $principalDue = $balance;
            } else {
                $principalDue = bcsub($emi, $interestDue, 2);

                if (bccomp($principalDue, '0', 2) < 0) {
                    // Instalment does not cover the month's interest; the
                    // shortfall is carried by the final instalment.
                    $principalDue = '0.00';
                }

                if (bccomp($principalDue, $balance, 2) > 0) {
                    $principalDue = $balance;
                }
            }

            $rows[] = $this->row($i, $start, $principalDue, $interestDue);
            $balance = bcsub($balance, $principalDue, 2);
        }

        return $rows;
    }

    /**
     * One schedule row. The first due date is the start date + 1 month,
     * then monthly; addMonthsNoOverflow keeps month-end dates stable
     * (e.g. 31 January -> 28 February, not 3 March).
     */
    private function row(int $installmentNo, Carbon $start, string $principalDue, string $interestDue): array
    {
        return [
            'installment_no' => $installmentNo,
            'due_date' => $start->copy()->addMonthsNoOverflow($installmentNo)->toDateString(),
            'principal_due' => $principalDue,
            'interest_due' => $interestDue,
            'total_due' => bcadd($principalDue, $interestDue, 2),
        ];
    }

    private function guardInputs(string $principal, string $monthlyRate, int $term): void
    {
        if ($term < 1) {
            throw new DomainException('Loan term must be at least 1 month.');
        }

        if (bccomp($principal, '0', 2) <= 0) {
            throw new DomainException('Loan principal must be greater than zero.');
        }

        if (bccomp($monthlyRate, '0', 4) < 0) {
            throw new DomainException('Monthly interest rate cannot be negative.');
        }
    }

    /**
     * Round a decimal string to 2 places, half away from zero,
     * using bcmath only (no floats).
     */
    private static function round2(string $value): string
    {
        if (bccomp($value, '0', 8) < 0) {
            return bcsub($value, '0.005', 2);
        }

        return bcadd($value, '0.005', 2);
    }
}
