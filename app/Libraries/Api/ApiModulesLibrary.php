<?php

namespace App\Libraries\Api;

class ApiModulesLibrary
{
    /** @var array Permitted modules cache */
    protected static array $permittedModules;

    /**
     * Get permitted modules for the current user.
     *
     * @return array
     */
    public static function getPermittedModules(): array
    {
        if (isset(static::$permittedModules)) {
            return static::$permittedModules;
        }

        // Use CI4 Cache service if desired
        // if ($cached = cache('api_permitted_modules_' . ApiRegistry::$userData['user_id'] ?? 'guest')) {
        //     return static::$permittedModules = $cached;
        // }

        $modules = [];
        $moduleService = service('modules');

        // This is where we simulate getting all installed application modules
        $allModules = ['Contacts', 'Accounts', 'Users']; // Replace with real discovery logic

        // Check permission using Shield's auth() helper
        $user = auth()->user();

        foreach ($allModules as $moduleName) {
            // Check if the current user has the specific permission required for this module
            // Shield permissions are usually strings like 'modules.contacts.access'
            if ($user && $user->can('modules.' . strtolower($moduleName) . '.access')) {
                // In CI4, language translation uses the lang() helper
                $modules[$moduleName] = lang($moduleName);
            }
        }

        // Cache::save('api_permitted_modules_' . $user->id, $modules, 300); // Cache for 5 minutes

        return static::$permittedModules = $modules;
    }

    /**
     * Check single module access for the current user.
     *
     * @param string $moduleName
     * @return bool
     */
    public static function checkModuleAccess($moduleName): bool
    {
        if (isset(static::$permittedModules)) {
            return isset(static::$permittedModules[$moduleName]);
        }

        $user = auth()->user();
        return $user && $user->can('modules.' . strtolower($moduleName) . '.access');
    }
}