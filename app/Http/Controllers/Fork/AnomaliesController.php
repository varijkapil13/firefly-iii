<?php

/**
 * AnomaliesController.php
 *
 * Fork-only. Flags withdrawal transactions in the current month that are
 * more than ANOMALY_SIGMA standard deviations above their category's
 * 90-day mean. Returns the top N hits, sorted by sigma magnitude.
 */

declare(strict_types=1);

namespace FireflyIII\Http\Controllers\Fork;

use Carbon\Carbon;
use FireflyIII\Enums\TransactionTypeEnum;
use FireflyIII\Helpers\Collector\GroupCollectorInterface;
use FireflyIII\Http\Controllers\Controller;
use FireflyIII\Support\Facades\Amount;
use Illuminate\Http\JsonResponse;

final class AnomaliesController extends Controller
{
    private const float ANOMALY_SIGMA  = 2.0;
    private const int   LOOKBACK_DAYS  = 90;
    private const int   MAX_RESULTS    = 10;
    private const int   MIN_BASELINE_N = 4;

    public function index(): JsonResponse
    {
        $primary = Amount::getPrimaryCurrency();
        $today   = today(config('app.timezone'));
        $lookbackStart = $today->copy()->subDays(self::LOOKBACK_DAYS);

        /** @var GroupCollectorInterface $collector */
        $collector = app(GroupCollectorInterface::class);
        $journals  = $collector->setRange($lookbackStart, $today)
            ->setTypes([TransactionTypeEnum::WITHDRAWAL->value])
            ->getExtractedJournals();

        // Group amounts by category for the historical baseline (excluding current month).
        $monthStart = $today->copy()->startOfMonth();
        $byCategory = [];
        $current    = [];
        foreach ($journals as $j) {
            $catId = (int) ($j['category_id'] ?? 0);
            $key   = $catId > 0 ? (string) $catId : '__uncategorised__';
            $amt   = abs((float) ($j['amount'] ?? 0));
            $date  = Carbon::parse((string) ($j['date'] ?? $today->format('Y-m-d H:i:s')));

            if ($date->lt($monthStart)) {
                $byCategory[$key] ??= [];
                $byCategory[$key][] = $amt;
            } else {
                $current[] = [
                    'category_key' => $key,
                    'amount'       => $amt,
                    'journal'      => $j,
                ];
            }
        }

        $stats = [];
        foreach ($byCategory as $key => $values) {
            if (count($values) < self::MIN_BASELINE_N) {
                continue;
            }
            $mean = array_sum($values) / count($values);
            $var  = 0.0;
            foreach ($values as $v) {
                $var += ($v - $mean) ** 2;
            }
            $sd          = sqrt($var / count($values));
            $stats[$key] = ['mean' => $mean, 'sd' => $sd];
        }

        $anomalies = [];
        foreach ($current as $item) {
            $key  = $item['category_key'];
            $stat = $stats[$key] ?? null;
            if (null === $stat || $stat['sd'] <= 0) {
                continue;
            }
            $sigma = ($item['amount'] - $stat['mean']) / $stat['sd'];
            if ($sigma < self::ANOMALY_SIGMA) {
                continue;
            }
            $j           = $item['journal'];
            $anomalies[] = [
                'transaction_journal_id' => (int) ($j['transaction_journal_id'] ?? 0),
                'transaction_group_id'   => (int) ($j['transaction_group_id'] ?? 0),
                'description'            => (string) ($j['description'] ?? ''),
                'amount'                 => round($item['amount'], 2),
                'date'                   => substr((string) ($j['date'] ?? ''), 0, 10),
                'category'               => (string) ($j['category_name'] ?? 'Uncategorised'),
                'sigma'                  => round($sigma, 2),
                'category_mean'          => round($stat['mean'], 2),
            ];
        }
        usort($anomalies, fn($a, $b) => $b['sigma'] <=> $a['sigma']);

        return response()->json([
            'currency_code'           => $primary->code,
            'currency_symbol'         => $primary->symbol,
            'currency_decimal_places' => $primary->decimal_places,
            'anomalies'               => array_slice($anomalies, 0, self::MAX_RESULTS),
            'sigma_threshold'         => self::ANOMALY_SIGMA,
            'lookback_days'           => self::LOOKBACK_DAYS,
        ]);
    }
}
