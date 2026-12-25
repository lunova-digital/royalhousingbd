<?php

/*
 * Front controller for cPanel when the domain's document root has to stay `public_html`
 * and the application lives next to it (recommended: keep the app OUTSIDE public_html).
 *
 *   /home/<user>/royalhousingbd/        the application (app, bootstrap, vendor, storage, .env …)
 *   /home/<user>/public_html/           the contents of the application's `public/` folder, plus THIS index.php
 *
 * Change APP_PATH if the application folder has another name. Nothing else needs editing.
 */

use Illuminate\Http\Request;

const APP_PATH = __DIR__.'/../royalhousingbd';

define('LARAVEL_START', microtime(true));

if (file_exists($maintenance = APP_PATH.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

require APP_PATH.'/vendor/autoload.php';

$app = require_once APP_PATH.'/bootstrap/app.php';
$app->usePublicPath(__DIR__); // the files of `public/` live here, not under the application folder

$app->handleRequest(Request::capture());
