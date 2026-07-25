<?php

namespace App\Libraries\Api;

use App\Libraries\AppUser;

class Privilege
{
    /**
     * Checks if the user has access to a specific module.
     */
    public static function isPermitted(string $moduleName, string $actionName = 'DetailView'): bool
    {
        $user = AppUser::getCurrentUserModel();
        if (!$user) {
            return true;
        }
        if ($user->isAdmin()) return true;

        $privileges = $user->get('profile_tabs_permission') ?? [];
        $tabId = static::getTabId($moduleName);

        // Check if module is allowed (0 = Allowed in YetiForce)
        if (isset($privileges[$tabId]) && $privileges[$tabId] !== 0) {
            return false;
        }

        return static::isActionPermitted($tabId, $actionName);
    }

    /**
     * Checks action-level permissions (e.g., EditView, Delete, CreateView).
     */
    public static function isActionPermitted(int $tabId, string $actionName): bool
    {
        $user = AppUser::getCurrentUserModel();
        $actionPermissions = $user->get('profile_action_permission')[$tabId] ?? [];

        $actionId = static::getActionId($actionName);

        // 0 = Permitted in YetiForce action structure
        return isset($actionPermissions[$actionId]) && $actionPermissions[$actionId] === 0;
    }

    /**
     * Checks if a specific field is readable or writable.
     * @param int $readWrite 1 for Read, 2 for Write
     */
    public static function isFieldPermitted(string $moduleName, string $fieldName, int $readWrite = 1): bool
    {
        $user = AppUser::getCurrentUserModel();
        if ($user->isAdmin()) return true;

        $tabId = static::getTabId($moduleName);
        $fieldPermissions = $user->get('profile_fields_permission')[$tabId] ?? [];
        $fieldId = static::getFieldId($tabId, $fieldName);

        // YetiForce field permissions: 0 = Read/Write, 1 = Read Only
        if (!isset($fieldPermissions[$fieldId])) return false;

        return ($readWrite === 1) ? true : ($fieldPermissions[$fieldId] === 0);
    }

    private function isAdmin()
    {
        return false;
    }

    private static function getTabId($moduleName) { /* Mock DB lookup or mapping */ return 1; }
    private static function getActionId($action) { /* Mapping: EditView => 1, etc */ return 1; }
    private static function getFieldId($tabId, $field) { /* Mock mapping */ return 1; }
}