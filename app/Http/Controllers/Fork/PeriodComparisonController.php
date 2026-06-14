<?php

/**
 * PeriodComparisonController.php
 *
 * Fork-only. Returns income / expense / savings rate for the current period
 * (default: current calendar month) and the previous period of the same
 * length, for easy month-over-month comparison.
 */

declare(strict_types=1);

namespace FireflyIII\Http\Controllers\Fork;

use Carbon\Carbon;
use FireflyIII\Enums\TransactionTypeEnum;
use FireflyIII\Helpers\Collector\GroupCollectorInterface;
use FireflyIII\Http\Controllers\Controller;
use FireflyIII\Support\Facades\Amount;
use FireflyIII\Support\Http\Api\ExchangeRateConverter;
use FireflyIII\Repositories\Currency\CurrencyRepositoryInterface;
use FireflyIII\User;
use Illuminate\Http\JsonResponse;

final class PeriodComparisonController extends Controller
{
    private CurrencyRepositoryInterface $currencyRepository;

    public function __construct()
    {
        parent::__construct();
        $this->middleware(function ($request, $next) {
            /** @var User $user */
            $user                     = auth()->user();
            $this->currencyRepository = app(CurrencyRepositoryInterface::class);
            $this->currencyRepository->setUser($user);

            return $next($request);
        });
    }

    public function compare(): JsonResponse
    {
        $primary    = Amount::getPrimaryCurrency();
        $today      = today(config('app.timezone'));
        $startStr   = (string) request()->query('start', '');
        $endStr     = (string) request()->query('end', '');

        try {
            $currentStart = '' !== $startStr ? Carbon::parse($startStr) : $today->copy()->startOfMonth();
            $currentEnd   = '' !== $endStr   ? Carbon::parse($endStr)   : $today->copy()->endOfMonth();
        } catch (\Throwable) {
            $currentStart = $today->copy()->startOfMonth();
            $currentEnd   = $today->copy()->endOfMonth();
        }

        $lengthDays   = (int) $currentStart->diffInDays($currentEnd) + 1;
        $previousEnd  = $currentStart->copy()->subDay()->endOfDay();
        $previousStart = $previousEnd->copy()->subDays($lengthDays - 1)->startOfDay();

        $cur = $this->periodSums($currentStart, $currentEnd, $primary);
        $prv = $this->periodSums($previousStart, $previousEnd, $primary);

        return response()->json([
            'currency_code'           => $primary->code,
            'currency_symbol'         => $primary->symbol,
            'currency_decimal_places' => $primary->decimal_places,
            'current' => [
                'start'    => $currentStart->format('Y-m-d'),
                'end'      => $currentEnd->format('Y-m-d'),
                'income'   => $cur['income'],
                'expense'  => $cur['expense'],
                'net'      => round($cur['income'] - $cur['expense'], 2),
                'rate'     => $cur['rate'],
                'txn_count'=> $cur['count'],
            ],
            'previous' => [
                'start'    => $previousStart->format('Y-m-d'),
                'end'      => $previousEnd->format('Y-m-d'),
                'income'   => $prv['income'],
                'expense'  => $prv['expense'],
                'net'      => round($prv['income'] - $prv['expense'], 2),
                'rate'     => $prv['rate'],
                'txn_count'=> $prv['count'],
            ],
            'delta' => [
                'income'  => $this->pctChange($prv['income'], $cur['income']),
                'expense' => $this->pctChange($prv['expense'], $cur['expense']),
                'net'     => $this->pctChange($prv['income'] - $prv['expense'], $cur['income'] - $cur['expense']),
                'rate'    => round($cur['rate'] - $prv['rate'], 1),
            ],
        ]);
    }

    /**
     * @return array{income: float, expense: float, rate: float, count: int}
     */
    private function periodSums(Carbon $start, Carbon $end, $primary): array
    {
        $income  = (float) $this->sumByType(TransactionTypeEnum::DEPOSIT->value, $start, $end, $primary);
        $expense = abs((float) $this->sumByType(TransactionTypeEnum::WITHDRAWAL->value, $start, $end, $primary));
        $rate    = $income > 0 ? round((($income - $expense) / $income) * 100, 1) : 0.0;
        $count   = $this->countByType([TransactionTypeEnum::DEPOSIT->value, TransactionTypeEnum::WITHDRAWAL->value], $start, $end);

        return [
            'income'  => round($income, 2),
            'expense' => round($expense, 2),
            'rate'    => $rate,
            'count'   => $count,
        ];
    }

    private function sumByType(string $type, Carbon $start, Carbon $end, $primary): string
    {
        /** @var GroupCollectorInterface $collector */
        $collector = app(GroupCollectorInterface::class);
        $journals  = $collector->setRange($start, $end)->setTypes([$type])->getExtractedJournals();
        $converter = new ExchangeRateConverter();
        $sum       = '0';
        foreach ($journals as $j) {
            $amount     = (string) ($j['amount'] ?? '0');
            $currencyId = (int) ($j['currency_id'] ?? $primary->id);
            if ($currencyId === $primary->id) {
                $sum = bcadd($sum, $amount);
                continue;
            }
            $currency = $this->currencyRepository->find($currencyId);
            if (null === $currency) {
                continue;
            }
            $sum = bcadd($sum, (string) $converter->convert($currency, $primary, $start, $amount));
        }

        return $sum;
    }

    private function countByType(array $types, Carbon $start, Carbon $end): int
    {
        /** @var GroupCollectorInterface $collector */
        $collector = app(GroupCollectorInterface::class);

        return count($collector->setRange($start, $end)->setTypes($types)->getExtractedJournals());
    }

    private function pctChange(float $previous, float $current): float
    {
        if (0.0 === $previous) {
            return 0.0;
        }

        return round((($current - $previous) / abs($previous)) * 100, 1);
    }
}
