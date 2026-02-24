<?php
declare(strict_types=1);

namespace App\Core;

use App\Controllers\AuthController;
use App\Controllers\HomeController;
use App\Controllers\PersonnelController;
use App\Controllers\UnitsController;

final class Routes
{
    public static function register(Router $router): void
    {
        $router->get('/', AuthController::class, 'entry');
        $router->get('/login', AuthController::class, 'showLogin');
        $router->post('/login', AuthController::class, 'login');
        $router->post('/logout', AuthController::class, 'logout');
        $router->get('/dashboard', HomeController::class, 'index');

        $router->get('/units', UnitsController::class, 'index');
        $router->get('/units/create', UnitsController::class, 'createForm');
        $router->post('/units/create', UnitsController::class, 'create');
        $router->get('/units/edit', UnitsController::class, 'editForm');
        $router->post('/units/edit', UnitsController::class, 'update');
        $router->post('/units/toggle', UnitsController::class, 'toggleStatus');
        $router->post('/units/delete', UnitsController::class, 'delete');

        $router->get('/personnel', PersonnelController::class, 'index');
        $router->get('/personnel/create', PersonnelController::class, 'createForm');
        $router->post('/personnel/create', PersonnelController::class, 'create');
        $router->get('/personnel/edit', PersonnelController::class, 'editForm');
        $router->post('/personnel/edit', PersonnelController::class, 'update');
        $router->post('/personnel/toggle', PersonnelController::class, 'toggleStatus');
        $router->post('/personnel/delete', PersonnelController::class, 'delete');

        $router->get('/personnel/import', PersonnelController::class, 'importForm');
        $router->post('/personnel/import', PersonnelController::class, 'import');
    }
}
