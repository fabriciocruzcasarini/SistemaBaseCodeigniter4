<?php

declare(strict_types=1);

use CodeIgniter\Router\RouteCollection;
use Modules\AccessControl\Controllers\GroupController;
use Modules\AccessControl\Controllers\PermissionController;
use Modules\AccessControl\Controllers\UserController;

/**
 * @var RouteCollection $routes
 */
$routes->group('admin', ['filter' => 'session'], static function (RouteCollection $routes): void {
    // Módulo: Usuários
    $routes->group('users', static function (RouteCollection $routes): void {
        $routes->get('', [UserController::class, 'index'], [
            'filter' => 'permission:users.list',
            'as'     => 'admin.users.index',
        ]);
        $routes->get('new', [UserController::class, 'new'], [
            'filter' => 'permission:users.create',
            'as'     => 'admin.users.new',
        ]);
        $routes->post('', [UserController::class, 'create'], [
            'filter' => 'permission:users.create',
            'as'     => 'admin.users.create',
        ]);
        $routes->get('(:num)/edit', [UserController::class, 'edit'], [
            'filter' => 'permission:users.edit',
            'as'     => 'admin.users.edit',
        ]);
        $routes->put('(:num)', [UserController::class, 'update'], [
            'filter' => 'permission:users.edit',
            'as'     => 'admin.users.update',
        ]);
        $routes->delete('(:num)', [UserController::class, 'delete'], [
            'filter' => 'permission:users.delete',
            'as'     => 'admin.users.delete',
        ]);
    });

    // Módulo: Grupos
    $routes->group('groups', static function (RouteCollection $routes): void {
        $routes->get('', [GroupController::class, 'index'], [
            'filter' => 'permission:groups.list',
            'as'     => 'admin.groups.index',
        ]);
        $routes->get('new', [GroupController::class, 'new'], [
            'filter' => 'permission:groups.create',
            'as'     => 'admin.groups.new',
        ]);
        $routes->post('', [GroupController::class, 'create'], [
            'filter' => 'permission:groups.create',
            'as'     => 'admin.groups.create',
        ]);
        $routes->get('(:segment)/edit', [GroupController::class, 'edit'], [
            'filter' => 'permission:groups.edit',
            'as'     => 'admin.groups.edit',
        ]);
        $routes->put('(:segment)', [GroupController::class, 'update'], [
            'filter' => 'permission:groups.edit',
            'as'     => 'admin.groups.update',
        ]);
        $routes->delete('(:segment)', [GroupController::class, 'delete'], [
            'filter' => 'permission:groups.delete',
            'as'     => 'admin.groups.delete',
        ]);
    });

    // Módulo: Permissões
    $routes->group('permissions', static function (RouteCollection $routes): void {
        $routes->get('', [PermissionController::class, 'index'], [
            'filter' => 'permission:permissions.list',
            'as'     => 'admin.permissions.index',
        ]);
        $routes->get('new', [PermissionController::class, 'new'], [
            'filter' => 'permission:permissions.create',
            'as'     => 'admin.permissions.new',
        ]);
        $routes->post('', [PermissionController::class, 'create'], [
            'filter' => 'permission:permissions.create',
            'as'     => 'admin.permissions.create',
        ]);
        $routes->get('(:segment)/edit', [PermissionController::class, 'edit'], [
            'filter' => 'permission:permissions.edit',
            'as'     => 'admin.permissions.edit',
        ]);
        $routes->put('(:segment)', [PermissionController::class, 'update'], [
            'filter' => 'permission:permissions.edit',
            'as'     => 'admin.permissions.update',
        ]);
        $routes->delete('(:segment)', [PermissionController::class, 'delete'], [
            'filter' => 'permission:permissions.delete',
            'as'     => 'admin.permissions.delete',
        ]);
    });
});
