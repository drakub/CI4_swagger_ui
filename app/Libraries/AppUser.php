<?php
/**
 * Core user identity and permission resolution.
 *
 * Resolves the current authenticated user, computes their effective
 * permissions (role -> profile -> module/action grants), and caches
 * the result.
 *
 * @package   MFAS
 * @copyright Copyright (c) 2026 Draku Job. All rights reserved.
 * @license   Proprietary - not licensed for redistribution
 * @author    Job Draku <jobdraku497@gmail.com>
 */

namespace App\Libraries;

use App\Models\UserModel;
use Config\Database;
use Config\Services;
use Exception;

class AppUser
{
    protected static $currentUserId = null;
    protected static $currentUserCache = false;
    protected static $userModelCache = [];
    protected static $userPrivilegesCache = [];
    protected static $userSharingCache = [];
    private static $existsCache;

    public $privileges = [];
    public $userData = [];

    public static function getCurrentUserId(): ?int
    {
        return static::$currentUserId;
    }

    /**
     * Set current user Id and clear cache to ensure model consistency.
     * @throws Exception
     */
    public static function setCurrentUserId($userId): void
    {
        if (!static::isExists($userId, false)) {
            throw new Exception('User does not exist: ' . $userId, 404);
        }
        static::$currentUserId = (int) $userId;
        static::$currentUserCache = false; // Reset cache when user changes
    }

    /**
     * Get current user model.
     */
    public static function getCurrentUserModel(): AppUser|false
    {
        if (static::$currentUserCache) {
            return static::$currentUserCache;
        }

        if (!static::$currentUserId) {
            $sessionUserId = (int) session()->get('authenticated_user_id');
            if ($sessionUserId) {
                static::$currentUserId = $sessionUserId;
            }
        }

        if (static::$currentUserId) {
            static::$currentUserCache = static::getUserModel(static::$currentUserId);
        }

        return static::$currentUserCache;
    }

    /**
     * Get user model by reference.
     */
    public static function &getUserModel($userId)
    {
        if (isset(static::$userModelCache[$userId])) {
            return static::$userModelCache[$userId];
        }

        $userModel = new self();
        if ($userId) {
            $privData = static::getPrivilegesFile($userId);

            $details = $privData['user_info'] ?? [];
            $details['record_id'] = $userId;
            $details['roleid']    = $privData['roleid'] ?? null;
            $details['is_admin']  = $privData['is_admin'] ?? false;

            $userModel->privileges = [
                'details'                   => $details,
                'profiles'                  => $privData['profiles'] ?? [],
                'groups'                    => $privData['groups'] ?? [],
                'profile_tabs_permission'   => $privData['profile_tabs_permission'] ?? [],
                'profile_action_permission' => $privData['profile_action_permission'] ?? [],
                'parent_roles'              => $privData['parent_roles'] ?? [],
                'parent_role_seq'           => $privData['parent_role_seq'] ?? '',
                'displayName'               => trim((new AppUser)->getDisplayName($details)),
            ];

            static::$userModelCache[$userId] = $userModel;
        }
        return $userModel;
    }

    protected static function computePrivileges(int $userId): array
    {
        $user = (new UserModel())
            ->select('user_id, user_name, first_name, last_name, email1, status, is_admin, role_id')
            ->where('user_id', $userId)
            ->first();

        if (!$user) {
            return [];
        }

        $valueMap = [
            'id'        => $userId,
            'is_admin'  => strtolower((string) $user['is_admin']) === 'on', // confirmed mixed-case data - exact match was silently failing
            'user_info' => $user,
            'roleid'    => $user['role_id'] ?? null,
        ];

        if ($valueMap['is_admin']) {
            return $valueMap;
        }

        $db = Database::connect();
        $valueMap['groups'] = array_column(
            $db->table('mfas_user_groups')->select('group_id')->where('user_id', $userId)->get()->getResultArray(),
            'group_id'
        );

        if (empty($valueMap['roleid'])) {
            $valueMap['profiles'] = [];
            $valueMap['profile_tabs_permission'] = [];
            $valueMap['profile_action_permission'] = [];
            return $valueMap;
        }

        $profileIds = array_column(
            $db->table('mfas_role_profile')->select('profileid')->where('roleid', $user['role_id'])->get()->getResultArray(),
            'profileid'
        );

        $mergedTabs = [];
        $mergedActions = [];
        foreach ($profileIds as $profileId) {
            $perms = static::computeProfilePermissions((int) $profileId);
            $mergedTabs += $perms['tabs'];
            foreach ($perms['actions'] as $module => $moduleActions) {
                $mergedActions[$module] = ($mergedActions[$module] ?? []) + $moduleActions;
            }
        }

        $valueMap['profiles'] = $profileIds;
        $valueMap['profile_tabs_permission'] = $mergedTabs;
        $valueMap['profile_action_permission'] = $mergedActions;

        return $valueMap;
    }

    protected static function computeProfilePermissions(int $profileId): array
    {
        $cache = Services::cache();
        $version = $cache->get('permissions_version') ?: 1;
        $cacheKey = "profile_perms_v{$version}_{$profileId}";

        if ($cached = $cache->get($cacheKey)) {
            return $cached;
        }

        $db = Database::connect();
        $rows = $db->table('mfas_profile_permissions')
            ->where('profile_id', $profileId)->where('allowed', 1)->get()->getResultArray();

        $tabs = [];
        $actions = [];
        foreach ($rows as $row) {
            $tabs[$row['module_id']] = 0;
            $actions[$row['module_id']][$row['activity_id']] = 0;
        }

        $result = ['tabs' => $tabs, 'actions' => $actions];
        $cache->save($cacheKey, $result, 3600);
        return $result;
    }

    public static function getPrivilegesFile($userId)
    {
        if (isset(static::$userPrivilegesCache[$userId])) {
            return static::$userPrivilegesCache[$userId];
        }

        $cache = Services::cache();
        $version = $cache->get('permissions_version') ?: 1;
        $cacheKey = "user_privileges_v{$version}_{$userId}";

        if ($cached = $cache->get($cacheKey)) {
            static::$userPrivilegesCache[$userId] = $cached;
            return $cached;
        }

        $valueMap = static::computePrivileges($userId);

        $cache->save($cacheKey, $valueMap, 3600);
        static::$userPrivilegesCache[$userId] = $valueMap;

        return $valueMap;
    }

    /**
     * Clears cached privilege data.
     */
    public static function clearCache($userId = false): void
    {
        $cache = Services::cache();

        if ($userId) {
            $version = $cache->get('permissions_version') ?: 1;
            $cache->delete("user_privileges_v{$version}_{$userId}");
            unset(static::$userPrivilegesCache[$userId], static::$userSharingCache[$userId], static::$userModelCache[$userId]);
            if (static::$currentUserId === (int) $userId) {
                static::$currentUserCache = false;
            }
        } else {
            $cache->save('permissions_version', ($cache->get('permissions_version') ?: 1) + 1, 0);
            static::$userPrivilegesCache = static::$userSharingCache = static::$userModelCache = [];
            static::$currentUserCache = false;
        }
    }

    public function getId()
    {
        return $this->privileges['details']['record_id'] ?? null;
    }

    public function getName()
    {
        return $this->privileges['displayName'] ?? '';
    }

    public function getDetail($name)
    {
        return $this->privileges['details'][$name] ?? null;
    }

    public function getDetails()
    {
        return $this->privileges['details'] ?? null;
    }

    /** Array of profile ids linked to this user's role - a role can have many. */
    public function getProfiles(): array
    {
        return $this->privileges['profiles'] ?? [];
    }

    public function getGroups()
    {
        return $this->privileges['groups'] ?? [];
    }

    /** A user has exactly one role. */
    public function getRole()
    {
        return $this->privileges['details']['roleid'] ?? '';
    }

    public function getParentRoles()
    {
        return $this->privileges['parent_roles'] ?? [];
    }

    public function getParentRolesSeq()
    {
        return $this->privileges['parent_role_seq'] ?? '';
    }

    public function isAdmin(): bool
    {
        return !empty($this->privileges['details']['is_admin']);
    }

    public function isSuperUser(): bool
    {
        return !empty($this->privileges['details']['super_user']);
    }

    public function isActive(): bool
    {
        return ($this->privileges['details']['status'] ?? null) === 'Active';
    }

    public function get($key)
    {
        return $this->privileges[$key] ?? null;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->privileges);
    }

    public function set(string $key, $value): static
    {
        $this->privileges[$key] = $value;
        return $this;
    }

    /**
     * Check if user exists in the database.
     * status is the string 'Active'/'Inactive', not an integer.
     */
    public static function isExists(int $userId, bool $active = true): bool
    {
        if (empty($userId)) return false;

        $cacheKey = $active ? 'active' : 'any';
        if (isset(static::$existsCache[$cacheKey][$userId])) {
            return static::$existsCache[$cacheKey][$userId];
        }

        // No setTable() needed - UserModel already defaults to mfas_users.
        $userModel = new UserModel();
        $query = $userModel->where('user_id', $userId);
        if ($active) {
            $query->where('status', 'Active');
        }

        $exists = $query->countAllResults() > 0;

        static::$existsCache[$cacheKey][$userId] = $exists;

        return $exists;
    }

    /**
     * Returns the ID of the first active admin found.
     */
    public static function getActiveAdminId()
    {
        $db = Database::connect();
        $rows = $db->table('mfas_users')
            ->select('user_id, is_admin')
            ->where('status', 'Active')
            ->orderBy('user_id', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($rows as $row) {
            if (strtolower((string) $row['is_admin']) === 'on') {
                return (int) $row['user_id'];
            }
        }

        return 1;
    }

    public static function getUserIdByName(string $name): ?int
    {
        $cache = Services::cache();
        $cacheKey = "UserIdByName_" . md5($name);

        if ($cached = $cache->get($cacheKey)) {
            return $cached;
        }

        $db = Database::connect();
        $row = $db->table('mfas_users')
            ->select('user_id')
            ->where('user_name', $name)
            ->get()
            ->getRow();

        // select('user_id') returns a property named user_id, not id -
        // $row->id was always null, silently.
        $userId = $row ? (int) $row->user_id : null;
        $cache->save($cacheKey, $userId, 3600);

        return $userId;
    }

    /**
     * Gets member structure.
     * Used for complex permission checks (Users, Groups, Roles).
     */
    public function getMemberStructure(): array
    {
        $member = [];
        $member[] = "Users:{$this->getId()}";

        foreach ($this->getGroups() as $groupId) {
            $member[] = "Groups:{$groupId}";
        }

        $member[] = "Roles:{$this->getRole()}";

        $parentRoles = $this->getParentRolesSeq();
        if (!empty($parentRoles)) {
            foreach (explode('::', $parentRoles) as $role) {
                $member[] = "RoleAndSubordinates:{$role}";
            }
        }

        return $member;
    }

    /**
     * Get number of active users (excluding admin/system users).
     */
    public static function getNumberOfUsers(): int
    {
        $cache = Services::cache();
        if ($cached = $cache->get('NumberOfUsersCount')) {
            return $cached;
        }

        $db = Database::connect();
        $count = $db->table('mfas_users')
            ->where('status', 'Active')
            ->where('user_id !=', 1)
            ->countAllResults();

        $cache->save('NumberOfUsersCount', $count, 3600);
        return $count;
    }

    public function getDisplayName(array $row): string
    {
        $name = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
        return $name !== '' ? $name : ($row['user_name'] ?? ('User #' . ($row['record_id'] ?? '')));
    }

    /**
     * Check if a password exists in the user's password history.
     */
    public static function checkPreviousPassword(int $userId, string $password): bool
    {
        $db = Database::connect('log');
        $hashedPassword = hash('sha256', $password);

        return $db->table('l_userpass_history')
                ->where(['user_id' => $userId, 'pass' => $hashedPassword])
                ->countAllResults() > 0;
    }
}