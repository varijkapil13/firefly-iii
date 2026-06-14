<?php

/**
 * SpendingHeatmapController.php
 *
 * Fork-only. Returns a daily withdrawal sum for the last N days (default 91)
 * for rendering a calendar heatmap (GitHub-contributions style).
 */

declare(strict_types=1);

namespace FireflyIII\Http\Controllers\Fork;

use Carbon\Carbon;
use FireflyIII\Enums\TransactionTypeEnum;
use FireflyIII\Helpers\Collector\GroupCollectorInterface;
use FireflyIII\Http\Controllers\Controller;
use FireflyIII\Support\Facades\Amount;
use Illuminate\Http\JsonResponse;

final class SpendingHeatmapController extends Controller
{
    private const int DEFAULT_DAYS = 91;
    private const int MAX_DAYS     = 365;

    public function index(): JsonResponse
    {
        $days     = (int) request()->query('days', (string) self::DEFAULT_DAYS);
        $days     = max(14, min(self::MAX_DAYS, $days));

        $primary  = Amount::getPrimaryCurrency();
        $today    = today(config('app.timezone'));
        $start    = $today->copy()->subDays($days - 1)->startOfDay();
        $end      = $today->copy()->endOfDay();

        /** @var GroupCollectorInterface $collector */
        $collector = app(GroupCollectorInterface::class);
        $set       = $collector->setRange($start, $end)
            ->setTypes([TransactionTypeEnum::WITHDRAWAL->value])
            ->getExtractedJournals();

        $perDay   = [];
        $countDay = [];
        for ($i = 0; $i < $days; ++$i) {
            $key            = $start->copy()->addDays($i)->format('Y-m-d');
            $perDay[$key]   = 0.0;
            $countDay[$key] = 0;
        }

        foreach ($set as $j) {
            $rawDate = (string) ($j['date'] ?? '');
            if ('' === $rawDate) {
                continue;
            }
            $key = substr($rawDate, 0, 10);
            if (!array_key_exists($key, $perDay)) {
                continue;
            }
            $perDay[$key] += abs((float) ($j['amount'] ?? 0));
            ++$countDay[$key];
        }

        $cells = [];
        $max   = 0.0;
        foreach ($perDay as $date => $value) {
            if ($value > $max) {
                $max = $value;
            }
            $cells[] = [
                'date'  => $date,
                'value' => round($value, 2),
                'count' => $countDay[$date],
            ];
        }

        return response()->json([
            'currency_code'           => $primary->code,
            'currency_symbol'         => $primary->symbol,
            'currency_decimal_places' => $primary->decimal_places,
            'start'                   => $start->format('Y-m-d'),
            'end'                     => $end->format('Y-m-d'),
            'max'                     => round($max, 2),
            'cells'                   => $cells,
        ]);
    }
}
