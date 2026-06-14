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
    }
);
