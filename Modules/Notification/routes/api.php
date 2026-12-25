<?php

use Illuminate\Routing\Router;
use Modules\Notification\Http\Controllers\LeadController;
use Modules\Notification\Http\Controllers\NotificationController;

/** @var Router $router */
$router->prefix('admin')->middleware('auth')->group(function (Router $router) {
    $router->get('notifications/rules', [NotificationController::class, 'rules']);
    $router->put('notifications/rules', [NotificationController::class, 'saveRules']);
    $router->post('notifications/rules/{event}/test', [NotificationController::class, 'test']);
    $router->get('notifications/smtp', [NotificationController::class, 'smtp']);
    $router->put('notifications/smtp', [NotificationController::class, 'saveSmtp']);
    $router->post('notifications/smtp/test', [NotificationController::class, 'testSmtp'])->middleware('throttle:10,1');
    $router->get('notifications/unread', [NotificationController::class, 'unread']);
    $router->post('notifications/read-all', [NotificationController::class, 'readAll']);
    $router->get('notifications', [NotificationController::class, 'index']);
    $router->post('notifications/{notification}/read', [NotificationController::class, 'read'])->whereNumber('notification');
    $router->delete('notifications/{notification}', [NotificationController::class, 'destroy'])->whereNumber('notification');

    $router->get('leads', [LeadController::class, 'index']);
    $router->put('leads/{lead}', [LeadController::class, 'update'])->whereNumber('lead');
    $router->delete('leads/{lead}', [LeadController::class, 'destroy'])->whereNumber('lead');
});
