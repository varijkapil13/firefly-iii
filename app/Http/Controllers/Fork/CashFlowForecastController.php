<?php

/**
 * CashFlowForecastController.php
 *
 * Fork-only. Projects expected cash flow for the next 60 days using:
 *   - Bills with pay-dates in range (their average expected amount)
 *   - Recurring transactions with occurrences in range
 *   - A rolling average of "everyday" discretionary spend (last 90 days,
 *     excluding bill/recurring-matched transactions)
 *
 * Returns a daily series of (date, inflow, outflow, net, projected_balance).
 */

declare(strict_types=1);

namespace FireflyIII\Http\Controllers\Fork;

use Carbon\Carbon;
use FireflyIII\Enums\AccountTypeEnum;
use FireflyIII\Enums\TransactionTypeEnum;
use FireflyIII\Helpers\Collector\GroupCollectorInterface;
use FireflyIII\Http\Controllers\Controller;
use FireflyIII\Models\Bill;
use FireflyIII\Models\Recurrence;
use FireflyIII\Repositories\Account\AccountRepositoryInterface;
use FireflyIII\Repositories\Bill\BillRepositoryInterface;
use FireflyIII\Repositories\Recurring\RecurringRepositoryInterface;
use FireflyIII\Support\Facades\Amount;
use FireflyIII\Support\Facades\Steam;
use FireflyIII\User;
use Illuminate\Http\JsonResponse;

final class CashFlowForecastController extends Controller
{
    private const int DEFAULT_DAYS = 60;
    private const int MAX_DAYS     = 180;
    private const int HISTORY_DAYS = 90;

    private AccountRepositoryInterface  $accountRepository;
    private BillRepositoryInterface     $billRepository;
    private RecurringRepositoryInterface $recurringRepository;

    public function __construct()
    {
        parent::__construct();
        $this->middleware(function ($request, $next) {
            /** @var User $user */
            $user                        = auth()->user();
            $this->accountRepository     = app(AccountRepositoryInterface::class);
            $this->billRepository        = app(BillRepositoryInterface::class);
            $this->recurringRepository   = app(RecurringRepositoryInterface::class);
            $this->accountRepository->setUser($user);
            $this->billRepository->setUser($user);
            $this->recurringRepository->setUser($user);

            return $next($request);
        });
    }

    public function forecast(): JsonResponse
    {
        $days     = (int) request()->query('days', (string) self::DEFAULT_DAYS);
        $days     = max(7, min(self::MAX_DAYS, $days));

        $primary  = Amount::getPrimaryCurrency();
        $today    = today(config('app.timezone'));
        $end      = $today->copy()->addDays($days);

        // 1. Bills expected in range.
        $billFlows = $this->expectedBillFlows($today, $end);

        // 2. Recurring transactions in range.
        $recurringFlows = $this->expectedRecurringFlows($today, $end);

        // 3. Discretionary daily average from last 90 days (excluding bills/recurring would
        //    be ideal but is expensive; we approximate by using all withdrawals minus bill paid).
        $discretionary = $this->averageDailyDiscretionary($today);

        // Build daily series.
        $series  = [];
        $balance = $this->currentLiquidBalance($today, $primary);

        for ($d = 0; $d < $days; ++$d) {
            $date  = $today->copy()->addDays($d);
            $key   = $date->format('Y-m-d');
            $in    = (float) ($billFlows[$key]['in'] ?? 0) + (float) ($recurringFlows[$key]['in'] ?? 0);
            $out   = (float) ($billFlows[$key]['out'] ?? 0)
                + (float) ($recurringFlows[$key]['out'] ?? 0)
                + $discretionary;
            $net   = $in - $out;
            $balance += $net;
            $series[] = [
                'date'     => $key,
                'label'    => $date->format('M j'),
                'inflow'   => round($in, 2),
                'outflow'  => round($out, 2),
                'net'      => round($net, 2),
                'balance'  => round($balance, 2),
            ];
        }

        $endBalance     = $series[count($series) - 1]['balance'] ?? 0;
        $totalIn        = array_sum(array_column($series, 'inflow'));
        $totalOut       = array_sum(array_column($series, 'outflow'));
        $lowBalance     = min(array_column($series, 'balance')) ?: 0;
        $lowBalanceDate = '';
        foreach ($series as $row) {
            if ((float) $row['balance'] === (float) $lowBalance) {
                $lowBalanceDate = $row['date'];
                break;
            }
        }

        return response()->json([
            'currency_code'           => $primary->code,
            'currency_symbol'         => $primary->symbol,
            'currency_decimal_places' => $primary->decimal_places,
            'days'                    => $days,
            'series'                  => $series,
            'total_inflow'            => round($totalIn, 2),
            'total_outflow'           => round($totalOut, 2),
            'end_balance'             => round($endBalance, 2),
            'low_balance'             => round($lowBalance, 2),
            'low_balance_date'        => $lowBalanceDate,
        ]);
    }

    /**
     * @return array<string, array{in: float, out: float}>
     */
    private function expectedBillFlows(Carbon $start, Carbon $end): array
    {
        $out = [];
        foreach ($this->billRepository->getActiveBills() as $bill) {
            /** @var Bill $bill */
            $dates  = $this->billRepository->getPayDatesInRange($bill, $start, $end);
            $min    = (float) ($bill->amount_min ?? 0);
            $max    = (float) ($bill->amount_max ?? 0);
            $avg    = ($min + $max) / 2;
            foreach ($dates as $date) {
                $key             = $date instanceof Carbon ? $date->format('Y-m-d') : (string) $date;
                $out[$key] ??= ['in' => 0.0, 'out' => 0.0];
                $out[$key]['out'] += $avg;
            }
        }

        return $out;
    }

    /**
     * @return array<string, array{in: float, out: float}>
     */
    private function expectedRecurringFlows(Carbon $start, Carbon $end): array
    {
        $out = [];
        foreach ($this->recurringRepository->get() as $recurrence) {
            /** @var Recurrence $recurrence */
            if (!$recurrence->active) {
                continue;
            }
            foreach ($recurrence->recurrenceRepetitions as $rep) {
                $occurrences = $this->recurringRepository->getOccurrencesInRange($rep, $start, $end);
                foreach ($recurrence->recurrenceTransactions as $tx) {
                    $amount = (float) ($tx->amount ?? 0);
                    $type   = strtolower((string) ($recurrence->transactionType->type ?? ''));
                    $isIn   = TransactionTypeEnum::DEPOSIT->value === ucfirst($type);
                    foreach ($occurrences as $occ) {
                        $key             = $occ instanceof Carbon ? $occ->format('Y-m-d') : (string) $occ;
                        $out[$key] ??= ['in' => 0.0, 'out' => 0.0];
                        if ($isIn) {
                            $out[$key]['in'] += $amount;
                        } else {
                            $out[$key]['out'] += $amount;
                        }
                    }
                }
            }
        }

        return $out;
    }

    private function averageDailyDiscretionary(Carbon $today): float
    {
        $start = $today->copy()->subDays(self::HISTORY_DAYS);
        /** @var GroupCollectorInterface $collector */
        $collector = app(GroupCollectorInterface::class);
        $set       = $collector->setRange($start, $today)
            ->setTypes([TransactionTypeEnum::WITHDRAWAL->value])
            ->getExtractedJournals();

        $total = 0.0;
        foreach ($set as $j) {
            // Skip if linked to a bill (bill flows are counted separately above).
            if (!empty($j['bill_id'])) {
                continue;
            }
            $total += abs((float) ($j['amount'] ?? 0));
        }

        return $total / max(1, self::HISTORY_DAYS);
    }

    private function currentLiquidBalance(Carbon $today, $primary): float
    {
        $accounts = $this->accountRepository->getActiveAccountsByType([
            AccountTypeEnum::ASSET->value,
            AccountTypeEnum::DEFAULT->value,
        ]);
        $balances = Steam::accountsBalancesOptimized($accounts, $today, null, true);
        $total    = 0.0;
        foreach ($balances as $row) {
            $total += (float) ($row['pc_balance'] ?? $row['balance'] ?? 0);
        }

        return $total;
    }
}
