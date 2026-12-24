<?php

declare(strict_types=1);

namespace Config;

use Modules\AccessControl\Services\GroupService;
use Modules\AccessControl\Services\PermissionService;
use Modules\AccessControl\Services\UserService;
use CodeIgniter\Config\BaseService;

class Services extends BaseService
{
    public static function permissionService(bool $getShared = true): PermissionService
    {
        if ($getShared) {
            return static::getSharedInstance('permissionService');
        }

        return new PermissionService();
    }

    public static function groupService(bool $getShared = true): GroupService
    {
        if ($getShared) {
            return static::getSharedInstance('groupService');
        }

        return new GroupService(
            service('settings'),
            db_connect(),
            static::permissionService(false)
        );
    }

    public static function userService(bool $getShared = true): UserService
    {
        if ($getShared) {
            return static::getSharedInstance('userService');
        }

        return new UserService(
            auth()->getProvider(),
            db_connect(),
            static::groupService(false),
            static::permissionService(false)
        );
    }
}
