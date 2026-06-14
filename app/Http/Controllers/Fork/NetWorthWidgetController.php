<?php

/**
 * NetWorthWidgetController.php
 *
 * Part of the fork-only UI/UX improvements layer. Lives entirely under the
 * Fork namespace so upstream merges never touch it.
 */

declare(strict_types=1);

namespace FireflyIII\Http\Controllers\Fork;

use Carbon\Carbon;
use FireflyIII\Enums\AccountTypeEnum;
use FireflyIII\Helpers\Report\NetWorthInterface;
use FireflyIII\Http\Controllers\Controller;
use FireflyIII\Models\Account;
use FireflyIII\Repositories\Account\AccountRepositoryInterface;
use FireflyIII\Support\Facades\Amount;
use FireflyIII\User;
use Illuminate\Http\JsonResponse;

final class NetWorthWidgetController extends Controller
{
    private const int DEFAULT_MONTHS = 12;
    private const int MAX_MONTHS     = 60;

    private AccountRepositoryInterface $accountRepository;
    private NetWorthInterface          $netWorthHelper;

    public function __construct()
    {
        parent::__construct();
        $this->middleware(function ($request, $next) {
            /** @var User $user */
            $user                    = auth()->user();
            $this->accountRepository = app(AccountRepositoryInterface::class);
            $this->accountRepository->setUser($user);
            $this->netWorthHelper    = app(NetWorthInterface::class);
            $this->netWorthHelper->setUser($user);

            return $next($request);
        });
    }

    public function trend(): JsonResponse
    {
        $months   = (int) request()->query('months', (string) self::DEFAULT_MONTHS);
        $months   = max(2, min(self::MAX_MONTHS, $months));

        $accounts = $this->relevantAccounts();
        $primary  = Amount::getPrimaryCurrency();

        $today    = today(config('app.timezone'));
        $points   = [];

        for ($i = $months - 1; $i >= 0; --$i) {
            $end    = $today->copy()->subMonthsNoOverflow($i)->endOfMonth();
            $set    = $this->netWorthHelper->byAccounts($accounts, $end);
            $value  = $this->extractPrimaryValue($set, $primary->code);
            $points[] = [
                'date'  => $end->format('Y-m-d'),
                'label' => $end->format('M Y'),
                'value' => $value,
            ];
        }

        $current  = (float) ($points[count($points) - 1]['value'] ?? 0);
        $previous = (float) ($points[count($points) - 2]['value'] ?? 0);
        $delta    = $current - $previous;
        $deltaPct = 0.0 !== $previous ? ($delta / abs($previous)) * 100 : 0.0;

        return response()->json([
            'currency_code'           => $primary->code,
            'currency_symbol'         => $primary->symbol,
            'currency_decimal_places' => $primary->decimal_places,
            'points'                  => $points,
            'current'                 => $current,
            'delta'                   => $delta,
            'delta_pct'               => $deltaPct,
        ]);
    }

    /**
     * Asset + liability accounts that are included in net worth.
     */
    private function relevantAccounts(): \Illuminate\Support\Collection
    {
        $accounts = $this->accountRepository->getActiveAccountsByType([
            AccountTypeEnum::ASSET->value,
            AccountTypeEnum::DEFAULT->value,
            AccountTypeEnum::LOAN->value,
            AccountTypeEnum::MORTGAGE->value,
            AccountTypeEnum::DEBT->value,
        ]);

        return $accounts->filter(function (Account $account): bool {
            $include = $this->accountRepository->getMetaValue($account, 'include_net_worth');

            return null === $include || '1' === $include;
        });
    }

    /**
     * Pick the primary-currency total from a NetWorth::byAccounts() result.
     * Falls back to summing all currencies' primary-converted balances if no
     * row matches the primary code directly.
     */
    private function extractPrimaryValue(array $netWorthSet, string $primaryCode): string
    {
        if (isset($netWorthSet[$primaryCode]['balance'])) {
            return (string) $netWorthSet[$primaryCode]['balance'];
        }

        $sum = '0';
        foreach ($netWorthSet as $key => $row) {
            if ('pc' === $key) {
                continue;
            }
            if (isset($row['native_balance'])) {
                $sum = bcadd($sum, (string) $row['native_balance']);
                continue;
            }
            if (isset($row['balance']) && $key === $primaryCode) {
                $sum = bcadd($sum, (string) $row['balance']);
            }
        }

        return $sum;
    }
}
