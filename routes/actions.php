<?php

use CraftCms\Cms\Route\Routes as CraftRoutes;
use Illuminate\Support\Facades\Route;
use PutYourLightsOn\Datastar\Http\Controllers\StreamController;

$routes = app(CraftRoutes::class);
$cpPrefix = $routes->cpActionTriggerRoutePrefix();
$sitePrefix = $routes->actionTriggerRoutePrefix();
$methods = ['GET', 'QUERY', 'POST', 'PUT', 'PATCH', 'DELETE'];

Route::prefix($cpPrefix)
    ->middleware(['web', 'craft', 'craft.cp', 'auth', 'can:accessCp'])
    ->match($methods, 'datastar-module', StreamController::class)
    ->name('datastar.cp.stream');

if ($cpPrefix !== $sitePrefix) {
    Route::prefix($sitePrefix)
        ->middleware(['craft', 'craft.web'])
        ->match($methods, 'datastar-module', StreamController::class)
        ->name('datastar.site.stream');
}
