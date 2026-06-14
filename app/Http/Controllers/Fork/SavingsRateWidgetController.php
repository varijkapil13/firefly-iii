<?php

/**
 * SavingsRateWidgetController.php
 *
 * Part of the fork-only UI/UX improvements layer. Returns a per-month savings
 * rate series: (income - expenses) / income, expressed as a percentage.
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

final class SavingsRateWidgetController extends Controller
{
    private const int DEFAULT_MONTHS = 12;
    private const int MAX_MONTHS     = 60;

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

    public function trend(): JsonResponse
    {
        $months  = (int) request()->query('months', (string) self::DEFAULT_MONTHS);
        $months  = max(2, min(self::MAX_MONTHS, $months));

        $primary = Amount::getPrimaryCurrency();
        $today   = today(config('app.timezone'));
        $points  = [];

        for ($i = $months - 1; $i >= 0; --$i) {
            $start    = $today->copy()->subMonthsNoOverflow($i)->startOfMonth();
            $end      = $today->copy()->subMonthsNoOverflow($i)->endOfMonth();

            $income   = $this->sumForMonth(TransactionTypeEnum::DEPOSIT->value, $start, $end, $primary);
            $expense  = $this->sumForMonth(TransactionTypeEnum::WITHDRAWAL->value, $start, $end, $primary);

            // expense is stored negative; flip sign to get a positive outflow value
            $outflow  = bcmul($expense, '-1');
            $net      = bcsub($income, $outflow);
            $rate     = 0.0;
            if (1 === bccomp($income, '0')) {
                $rate = ((float) $net / (float) $income) * 100;
            }

            $points[] = [
                'date'    => $end->format('Y-m-d'),
                'label'   => $end->format('M Y'),
                'income'  => (float) $income,
                'expense' => (float) $outflow,
                'net'     => (float) $net,
                'rate'    => round($rate, 1),
            ];
        }

        $count   = count($points);
        $avg12   = 0.0;
        if ($count > 0) {
            $sum   = 0.0;
            foreach ($points as $p) {
                $sum += $p['rate'];
            }
            $avg12 = round($sum / $count, 1);
        }
        $latest  = $points[$count - 1]['rate'] ?? 0.0;

        return response()->json([
            'currency_code'           => $primary->code,
            'currency_symbol'         => $primary->symbol,
            'currency_decimal_places' => $primary->decimal_places,
            'points'                  => $points,
            'latest'                  => $latest,
            'average'                 => $avg12,
        ]);
    }

    /**
     * Sum of all transactions of a given type in [$start, $end] converted to
     * the primary currency. Returns a bcmath string.
     */
    private function sumForMonth(string $type, Carbon $start, Carbon $end, $primary): string
    {
        /** @var GroupCollectorInterface $collector */
        $collector = app(GroupCollectorInterface::class);
        $journals  = $collector
            ->setRange($start, $end)
            ->setTypes([$type])
            ->getExtractedJournals();

        $converter = new ExchangeRateConverter();
        $sum       = '0';
        foreach ($journals as $journal) {
            $amount       = (string) ($journal['amount'] ?? '0');
            $currencyId   = (int) ($journal['currency_id'] ?? $primary->id);

            if ($currencyId === $primary->id) {
                $sum = bcadd($sum, $amount);
                continue;
            }
            $currency = $this->currencyRepository->find($currencyId);
            if (null === $currency) {
                continue;
            }
            $converted = $converter->convert($currency, $primary, $start, $amount);
            $sum       = bcadd($sum, (string) $converted);
        }

        return $sum;
    }
}
