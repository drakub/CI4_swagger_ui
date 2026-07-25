<?php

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
    public $userData = []; // To store user_info

    /**
     * Get current user Id.
     */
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
        static::$currentUserId = (int)$userId;
        static::$currentUserCache = false; // Reset cache when user changes
    }

    /**
     * Get current user model.
     * checks cache, then session, then loads via getUserModel
     */
    public static function getCurrentUserModel(): AppUser|false
    {
        if (static::$currentUserCache) {
            return static::$currentUserCache;
        }

        if (!static::$currentUserId) {
            $session = session();
            log_message('debug', 'Session User ID: ' . $session->get('authenticated_user_id'));
            static::$currentUserId = (int)$session->get('authenticated_user_id');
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
            $privilegeData = static::getPrivilegesFile($userId);

            // Load the generated PHP privilege file
            $privData = static::getPrivilegesFile($userId);

            // Map keys to match the methods above
            $userModel->privileges = [
                'details'          => $privData['user_info'] ?? [],
                'profiles'         => $privData['profiles'] ?? [],
                'groups'           => $privData['groups'] ?? [],
                'parent_roles'     => $privData['parent_roles'] ?? [],
                'parent_role_seq'  => $privData['parent_role_seq'] ?? '',
                'displayName'      => ($privData['user_info']['first_name'] ?? '') . ' ' . ($privData['user_info']['last_name'] ?? ''),
            ];

            // Ensure record_id is set for getId()
            $userModel->privileges['details']['record_id'] = $userId;
            $userModel->privileges['details']['is_admin'] = $privData['is_admin'] ?? false;

//            $userModel->privileges = $privilegeData['_privileges'] ?? [];
//            $userModel->userData = $privilegeData['user_info'] ?? [];
            static::$userModelCache[$userId] = $userModel;
        }
        return $userModel;
    }

    /**
     * Get base privileges from file by id.
     * Replicates the extraction of variables defined in the required file.
     */
    public static function getPrivilegesFile($userId)
    {
        if (isset(static::$userPrivilegesCache[$userId])) {
            return static::$userPrivilegesCache[$userId];
        }

        // Adjust path to your writable or storage directory
        $file = WRITEPATH . "user_privileges/user_privileges_{$userId}.php";

        if (!file_exists($file)) {
            return [];
        }

        $privileges = require $file;
        $valueMap = [
            'id' => $userId,
            'is_admin' => (bool)($is_admin ?? false),
            'user_info' => $user_info ?? [],
            '_privileges' => $privileges,
        ];

        if (!$valueMap['is_admin']) {
            $valueMap['roleid'] = $current_user_roles ?? '';
            $valueMap['parent_role_seq'] = $current_user_parent_role_seq ?? '';
            $valueMap['profiles'] = $current_user_profiles ?? [];
            $valueMap['groups'] = $current_user_groups ?? [];

            $sharingPrivileges = static::getSharingFile($userId);
            $valueMap['defaultOrgSharingPermission'] = $sharingPrivileges['defOrgShare'] ?? [];
            $valueMap['related_module_share'] = $sharingPrivileges['relatedModuleShare'] ?? [];
        }

        static::$userPrivilegesCache[$userId] = $valueMap;
        return $valueMap;
    }

    /**
     * Get sharing privileges from file.
     */
    public static function getSharingFile($userId)
    {
        if (isset(static::$userSharingCache[$userId])) {
            return static::$userSharingCache[$userId];
        }

        $file = WRITEPATH . "user_privileges/sharing_privileges_{$userId}.php";
        if (!file_exists($file)) {
            return null;
        }

        $sharingPrivileges = require $file;
        static::$userSharingCache[$userId] = $sharingPrivileges;

        return $sharingPrivileges;
    }

    /**
     * Clear user cache.
     */
    public static function clearCache($userId = false): void
    {
        if ($userId) {
            unset(
                static::$userPrivilegesCache[$userId],
                static::$userSharingCache[$userId],
                static::$userModelCache[$userId]
            );
            if (static::$currentUserId === (int)$userId) {
                static::$currentUserCache = false;
            }
        } else {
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
        return $this->userData[$name] ?? null;
    }

    public function getDetails()
    {
        return $this->privileges['details'] ?? null;
    }

    public function getProfiles()
    {
        return $this->privileges['profiles'] ?? [];
    }

    public function getGroups()
    {
        return $this->privileges['groups'] ?? [];
    }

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
     */
    public static function isExists(int $userId, bool $active = true): bool
    {
        if (empty($userId)) return false;

        $cacheKey = $active ? 'active' : 'any';
        if (isset(static::$existsCache[$cacheKey][$userId])) {
            return static::$existsCache[$cacheKey][$userId];
        }

        $userModel = new UserModel();
        $userModel->setTable('vtiger_users');
        $query = $userModel->where('id', $userId);
        if ($active) {
            $query->where('status', 1);
        }

        $exists = $query->countAllResults() > 0;

        static::$existsCache[$cacheKey][$userId] = $exists;

        return $exists;
    }

    /**
     * Get real current user Id (handles impersonation/base user logic).
     */
    public static function getCurrentUserRealId()
    {
        if (static::$currentUserRealId) {
            return static::$currentUserRealId;
        }

        $session = session();
        if ($session->has('baseUserId')) {
            $id = $session->get('baseUserId');
        } else {
            $id = static::getCurrentUserId();
        }

        static::$currentUserRealId = $id;
        return $id;
    }

    /**
     * Returns the ID of the first active admin found.
     */
    public static function getActiveAdminId()
    {
        $db = Database::connect();
        $admin = $db->table('vtiger_users')
            ->select('id')
            ->where(['is_admin' => 'on', 'status' => 'Active'])
            ->orderBy('id', 'ASC')
            ->get()
            ->getRow();

        return $admin ? (int)$admin->id : 1;
    }

    public static function getUserIdByName(string $name): ?int
    {
        $cache = Services::cache();
        $cacheKey = "UserIdByName_$name";

        if ($cached = $cache->get($cacheKey)) {
            return $cached;
        }

        $db = Database::connect();
        $row = $db->table('vtiger_users')
            ->select('id')
            ->where('user_name', $name)
            ->get()
            ->getRow();

        $userId = $row ? (int)$row->id : null;
        $cache->save($cacheKey, $userId, 3600); // Cache for 1 hour

        return $userId;
    }

    public function getImage(): array
    {
        $cache = Services::cache();
        $cacheKey = "UserImageById_" . $this->getId();

        if ($cached = $cache->get($cacheKey)) {
            return $cached;
        }

        $imageJson = $this->getDetail('imagename');
        $image = json_decode($imageJson, true);

        if (empty($image) || !($imageData = current($image))) {
            return [];
        }

        // Adjust paths for CI4 (FCPATH is the public folder)
        $imageData['path'] = FCPATH . $imageData['path'];
        $imageData['url'] = "file/download?module=Users&record={$this->getId()}&key={$imageData['key']}";

        $cache->save($cacheKey, $imageData, 3600);
        return $imageData;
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
        $count = $db->table('vtiger_users')
            ->where('status', 'Active')
            ->where('id !=', 1)
            ->countAllResults();

        $cache->save('NumberOfUsersCount', $count, 3600);
        return $count;
    }

    /**
     * Static helper to get image by ID.
     */
    public static function getImageById(int $userId): array
    {
        $userModel = static::getUserModel($userId);
        return $userModel ? $userModel->getImage() : [];
    }

    /**
     * Check if a password exists in the user's password history.
     * Replicates YetiForce 'l_#__userpass_history' check.
     */
    public static function checkPreviousPassword(int $userId, string $password): bool
    {
        $db = Database::connect('log'); // Usually stored in log database

        // Note: You should use the same hashing logic as your main Auth
        $hashedPassword = hash('sha256', $password);

        return $db->table('l_userpass_history')
                ->where(['user_id' => $userId, 'pass' => $hashedPassword])
                ->countAllResults() > 0;
    }
}
