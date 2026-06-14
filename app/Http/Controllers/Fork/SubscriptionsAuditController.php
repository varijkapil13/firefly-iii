<?php

/**
 * SubscriptionsAuditController.php
 *
 * Fork-only. Surfaces a "subscriptions audit" view: total monthly burn,
 * upcoming renewals, and dormant bills (active but not paid recently).
 */

declare(strict_types=1);

namespace FireflyIII\Http\Controllers\Fork;

use Carbon\Carbon;
use FireflyIII\Http\Controllers\Controller;
use FireflyIII\Models\Bill;
use FireflyIII\Repositories\Bill\BillRepositoryInterface;
use FireflyIII\Support\Facades\Amount;
use FireflyIII\User;
use Illuminate\Http\JsonResponse;

final class SubscriptionsAuditController extends Controller
{
    private const int UPCOMING_DAYS = 30;
    private const int DORMANT_DAYS  = 60;

    private BillRepositoryInterface $billRepository;

    public function __construct()
    {
        parent::__construct();
        $this->middleware(function ($request, $next) {
            /** @var User $user */
            $user                 = auth()->user();
            $this->billRepository = app(BillRepositoryInterface::class);
            $this->billRepository->setUser($user);

            return $next($request);
        });
    }

    public function index(): JsonResponse
    {
        $primary       = Amount::getPrimaryCurrency();
        $today         = today(config('app.timezone'));
        $upcomingEnd   = $today->copy()->addDays(self::UPCOMING_DAYS);
        $dormantSince  = $today->copy()->subDays(self::DORMANT_DAYS);

        $monthlyBurn   = 0.0;
        $upcoming      = [];
        $dormant       = [];
        $topExpensive  = [];

        foreach ($this->billRepository->getActiveBills() as $bill) {
            /** @var Bill $bill */
            $min        = (float) ($bill->amount_min ?? 0);
            $max        = (float) ($bill->amount_max ?? 0);
            $avg        = ($min + $max) / 2;
            $monthly    = $this->normaliseToMonthly($bill, $avg);
            $monthlyBurn += $monthly;

            $payDates   = $this->billRepository->getPayDatesInRange($bill, $today, $upcomingEnd);
            foreach ($payDates as $date) {
                $d         = $date instanceof Carbon ? $date : Carbon::parse((string) $date);
                $upcoming[] = [
                    'bill_id'  => $bill->id,
                    'name'     => $bill->name,
                    'date'     => $d->format('Y-m-d'),
                    'in_days'  => (int) $today->diffInDays($d, false),
                    'amount'   => round($avg, 2),
                ];
            }

            $paidDates  = $this->billRepository->getPaidDatesInRange($bill, $dormantSince, $today);
            if (0 === $paidDates->count()) {
                $dormant[] = [
                    'bill_id'        => $bill->id,
                    'name'           => $bill->name,
                    'amount'         => round($avg, 2),
                    'monthly_value'  => round($monthly, 2),
                ];
            }

            $topExpensive[] = [
                'bill_id'       => $bill->id,
                'name'          => $bill->name,
                'amount'        => round($avg, 2),
                'monthly_value' => round($monthly, 2),
                'currency_code' => $primary->code,
            ];
        }

        usort($upcoming, fn($a, $b) => $a['date'] <=> $b['date']);
        usort($topExpensive, fn($a, $b) => $b['monthly_value'] <=> $a['monthly_value']);
        usort($dormant, fn($a, $b) => $b['monthly_value'] <=> $a['monthly_value']);

        return response()->json([
            'currency_code'           => $primary->code,
            'currency_symbol'         => $primary->symbol,
            'currency_decimal_places' => $primary->decimal_places,
            'monthly_burn'            => round($monthlyBurn, 2),
            'annual_burn'             => round($monthlyBurn * 12, 2),
            'count_active'            => count($topExpensive),
            'upcoming'                => array_slice($upcoming, 0, 10),
            'top_expensive'           => array_slice($topExpensive, 0, 10),
            'dormant'                 => $dormant,
        ]);
    }

    /**
     * Normalise a bill's average amount to an approximate monthly cost,
     * regardless of its repeat frequency.
     */
    private function normaliseToMonthly(Bill $bill, float $amount): float
    {
        $period = (string) ($bill->repeat_freq ?? 'monthly');
        $skip   = (int) ($bill->skip ?? 0) + 1;
        $factor = match ($period) {
            'weekly'   => 4.345 / $skip,
            'monthly'  => 1 / $skip,
            'quarterly'=> 1 / (3 * $skip),
            'half-year'=> 1 / (6 * $skip),
            'yearly'   => 1 / (12 * $skip),
            'daily'    => 30 / $skip,
            default    => 1 / $skip,
        };

        return $amount * $factor;
    }
}
