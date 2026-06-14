<?php

/**
 * fork.php
 *
 * Routes added by the fork's UI/UX layer. Required from routes/web.php at the
 * very end so it adds to the upstream route table without conflicting with
 * anything. Group is isolated under the 'fork.' prefix.
 */

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

Route::group(
    [
        'namespace'  => 'FireflyIII\Http\Controllers\Fork',
        'middleware' => 'user-full-auth',
        'prefix'     => 'fork',
        'as'         => 'fork.',
    ],
    static function (): void {
        Route::get('widgets/net-worth-trend', [
            'uses' => 'NetWorthWidgetController@trend',
            'as'   => 'widgets.net-worth-trend',
        ]);
        Route::get('widgets/savings-rate', [
            'uses' => 'SavingsRateWidgetController@trend',
            'as'   => 'widgets.savings-rate',
        ]);
        Route::get('widgets/cash-flow-forecast', [
            'uses' => 'CashFlowForecastController@forecast',
            'as'   => 'widgets.cash-flow-forecast',
        ]);
        Route::get('widgets/spending-heatmap', [
            'uses' => 'SpendingHeatmapController@index',
            'as'   => 'widgets.spending-heatmap',
        ]);
        Route::get('widgets/subscriptions-audit', [
            'uses' => 'SubscriptionsAuditController@index',
            'as'   => 'widgets.subscriptions-audit',
        ]);
        Route::get('widgets/anomalies', [
            'uses' => 'AnomaliesController@index',
            'as'   => 'widgets.anomalies',
        ]);
        Route::get('widgets/period-comparison', [
            'uses' => 'PeriodComparisonController@compare',
            'as'   => 'widgets.period-comparison',
        ]);
        Route::get('palette/search', [
            'uses' => 'CommandPaletteController@search',
            'as'   => 'palette.search',
        ]);
    }
);
