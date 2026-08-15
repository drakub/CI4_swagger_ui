<?php
/**
 * Spark command to invalidate all cached user/profile privilege data.
 *
 * @package   MFAS
 * @copyright Copyright (c) 2026 Draku Job. All rights reserved.
 * @license   Proprietary - not licensed for redistribution
 * @author    Job Draku <jobdraku497@gmail.com>
 */
namespace App\Commands;

use App\Libraries\AppUser;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Run after ANY change to permission computation logic
 * (computePrivileges()/computeProfilePermissions() in AppUser.php) or
 * to permission DATA (mfas_profile_permissions, mfas_role_profile,
 * mfas_users.role_id/is_admin) - neither is automatically detected by
 * the cache, since it has no way to know the underlying computation or
 * data changed.
 *
 * Usage: php spark permissions:clear
 *
 * Bumps permissions_version, which invalidates every cached
 * user_privileges_* and profile_perms_* entry at once (see
 * AppUser::clearCache()'s no-arg branch) - no need to enumerate users
 * or manually clear cache files.
 */
class ClearPermissionsCache extends BaseCommand
{
    protected $group       = 'permissions';
    protected $name        = 'permissions:clear';
    protected $description = 'Invalidates all cached user/profile privilege data (run after changing permission logic or data).';

    public function run(array $params)
    {
        AppUser::clearCache();
        CLI::write('Permission cache cleared - next request for any user recomputes fresh.', 'green');
    }
}