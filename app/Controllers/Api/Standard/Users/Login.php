<?php

namespace App\Controllers\Api\Standard\Users;

use App\Controllers\Api\ApiBaseController;
use App\Libraries\AppUser;
use App\Models\ApiSessionModel;
use App\Models\UserModel;
use App\Traits\LoginHistoryTrait;
use CodeIgniter\API\ResponseTrait;
use Config\Database;
use Exception;

use OpenApi\Attributes as OA;
use Random\RandomException;

class Login extends ApiBaseController
{
    use ResponseTrait;
    use LoginHistoryTrait;

    protected $userModel;
    protected $sessionModel;
    protected $helpers;
    protected array $currentUser;

    public function __construct()
    {
        $this->userModel = new UserModel();
        $this->sessionModel = new ApiSessionModel();
    }

    public function process() {

    }

    /**
     * Handles the POST request for user login.
     * @throws Exception
     */
    #[OA\Post(
        path: '/api/public/index.php/ws/Standard/Users/Login',
        description: "Logs user into the system",
        summary: 'Authentication API',
        security: [
            [
                'BasicAuth' => [],
                'ApiKeyAuth' => [],
            ],
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'username', type: 'string', example: 'admin_user'),
                    new OA\Property(property: 'password', type: 'string', format: 'password', example: 'Secret123')
                ]
            )
        ),
        tags: ['Users'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Successful login',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'token', type: 'string'),
                        new OA\Property(property: 'expires_at', type: 'string', format: 'date-time')
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Invalid credentials'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 404, description: 'User not found'),
            new OA\Response(response: 405, description: 'User not found'),
            new OA\Response(response: 500, description: 'Internal server error')
        ]
    )]
    public function post()
    {
        // 1. Validate Credentials
        $this->checkAccess();

        // 2. 2FA Check
        if ($this->currentUser['login_method'] === 'PLL_PASSWORD_2FA' && ($response = $this->twoFactorAuth())) {
            $res = service('response');
            $res->setStatusCode(412);
            $res->setJSON([
                'status' => 0,
                'error' => [
                    'message' => "2FA Required: $response",
                    'code' => 412,
                ],
            ]);
            $res->send();
            exit;
        }

        // 3. Save Session & Logs
        $this->saveData();

        // 4. Return Data to Dispatcher (which wraps it in status: 1)
        return $this->returnData();
    }

    /**
     * Update user session.
     * Replicates YetiForce createSession logic for CI4.
     *
     * @return void
     */
    protected function createSession(): void
    {
        // 1. Generate unique SID (Session ID)
        $sid = hash('sha256', microtime(true) . random_int(1, 999999) . random_int(1, 999999));
        $this->setUserData('sid', $sid);

        // 2. Extract params from JSON body (CI4 equivalent to getArray('params'))
        $params = $this->request->getJSONVar('params') ?? [];

        // 3. Handle Language Logic
        if (!empty($params['language'])) {
            $this->setUserData('language', $params['language']);
            unset($params['language']);
        } else {
            // Fallback to class method or app default
            $this->setUserData('language', $this->getLanguage());
        }

        // 4. Persistence via Query Builder
        $db = Database::connect();
        $tableName = $this->app['tables']['session']; // Injected from Dispatcher/Registry

        $db->table($tableName)->insert([
            'id'          => $this->getUserData('sid'),
            'user_id'     => $this->getUserData('id'),
            'created'     => date('Y-m-d H:i:s'),
            'changed'     => date('Y-m-d H:i:s'),
            'language'    => $this->getUserData('language'),
            'params'      => json_encode($params),
            'ip'          => $this->request->getIPAddress(),
            'last_method' => $this->request->getServer('REQUEST_URI'),
            'agent'       => substr($this->request->getUserAgent()->getAgentString() ?: '-', 0, 100),
        ]);
    }


    /**
     * Check access data.
     *
     * @return void
     *@throws Exception
     */
    protected function checkAccess(): void
    {
        // 1. Setup DB and Query
        $db = Database::connect();
        // Assuming $this->app['tables']['user'] was injected by the Dispatcher via Registry
        $tableName = $this->app['tables']['user'] ?? 'w_yf_api_user';

        $userData = $db->table($tableName)
            ->where([
                'user_name' => $this->request->getJSONVar('username'),
                'status'    => 1
            ])
            ->get()
            ->getRowArray();

        // 2. Handle User Not Found
        $passwordRaw = $this->request->getJSONVar('password') ?? '';
        if (!$userData) {
            $this->saveLoginHistory(['status' => 'ERR_USER_NOT_FOUND']);

            // Anti-timing attack: verify against an empty string/hash
            password_verify($passwordRaw, '');

            throw new Exception('Invalid data access', 401);
        }

        // 3. Set User Data in context (Internal state)
        $this->currentUser = $userData;
        $this->currentUser['type'] = (int)$userData['type'];
        $this->currentUser['custom_params'] = [
            'ip' => $this->request->getIPAddress(),
        ];
        $this->setAllUserData($this->currentUser);

        // 4. Verify Password
        // In CI4, password_verify is the standard for hashes.
        if (!password_verify($passwordRaw, $userData['password'])) {
            $this->updateUser([
                'custom_params' => json_encode([
                    'invalid_login'      => 'Invalid user password',
                    'invalid_login_time' => date('Y-m-d H:i:s'),
                ]),
            ]);

            $this->saveLoginHistory(['status' => 'ERR_INCORRECT_PASSWORD']);

            throw new Exception('Invalid username or password', 401);
        }
    }


    /**
     * Create a custom API token/session record in the database.
     * @throws RandomException
     */
    protected function saveData(): string
    {
        $this->updateUser([
            'login_time' => date(static::DATE_TIME_FORMAT),
        ]);

        $this->createSession();
        $this->currentUser['sid'] = $this->getUserData('sid');

        $this->saveLoginHistory([
            'status' => 'LBL_SIGNED_IN',
        ]);

        return $this->currentUser['sid'];
    }

    /**
     * Build the response array with all user details and preferences.
     * @throws Exception
     */
    protected function returnData(): array
    {
        // Use the library to get the current user context
        AppUser::setCurrentUserId($this->getUserData('user_id'));
        $userModel = AppUser::getCurrentUserModel();
        return [
            'token'         => $this->currentUser['sid'],
            'name'          => $this->currentUser['user_name'],
            'lastLoginTime' => date('Y-m-d H:i:s'),
            'logged'        => true,
            'preferences'   => [
                'date_format' => 'Y-m-d',
                'time_zone'   => 'UTC',
            ],
        ];
    }

    private function twoFactorAuth(): string
    {
        return '';
    }
}