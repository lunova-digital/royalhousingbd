<?php

use Illuminate\Routing\Router;
use Modules\Notification\Http\Controllers\LeadPages;

/** @var Router $router */
$router->post('/contact/lead', [LeadPages::class, 'store'])->middleware('throttle:10,1');
