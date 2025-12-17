<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  Public
 * @brief    Front controller bootstrap.
 */

use App\Core\App;

require __DIR__ . '/../vendor/autoload.php';

$app = new App();

$defaultTimezone = 'America/New_York';
$configuredTimezone = $app->settings()->get('app_timezone', $defaultTimezone);
if (function_exists('date_default_timezone_set')) {
    date_default_timezone_set($configuredTimezone ?: $defaultTimezone);
}

$routes = require base_path('routes/web.php');
$routes($app);

$app->run();
