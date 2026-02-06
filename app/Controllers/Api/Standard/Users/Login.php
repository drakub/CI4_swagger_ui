<?php

namespace App\Controllers\Api\Standard\Users;

use App\Controllers\Api\ApiBaseController;
use App\Models\ApiSessionModel;
use App\Models\UserModel;
use CodeIgniter\API\ResponseTrait;
use Exception;

use OpenApi\Attributes as OA;

class Login extends ApiBaseController
{
    use ResponseTrait;

    protected $userModel;
    protected $sessionModel;
    protected $helpers; // For general utilities

    public function __construct()
    {
        $this->userModel = new UserModel();
        $this->sessionModel = new ApiSessionModel();
    }

    /**
     * Handles the POST request for user login.
     */
    #[OA\Post(
        path: 'api/public/index.php/ws/Standard/{moduleName}/Login',
        description: "Logs user into the system",
        summary: 'Authentication API',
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
    public function index()
    {
        $username = $this->request->getPost('userName');
        $password = $this->request->getPost('password');

        try {
            $userData = $this->checkAccess($username, $password);

            // Mock check for 2FA requirement (YetiForce uses 'login_method' => 'PLL_PASSWORD_2FA')
            // Mock check for 2FA requirement (YetiForce uses 'login_method' => 'PLL_PASSWORD_2FA')
            $is2FARequired = false; // Implement your logic here based on $userData

            if ($is2FARequired) {
                // Return a specific HTTP 412 status code if 2FA is obligatory
                return $this->fail([
                    'status' => 0,
                    'error' => [
                        'message' => '2FA required', // Translate this
                        'code'    => 412,
                    ],
                ], 412, 'Precondition Failed');
            }

            // If access is fine and 2FA is passed, save data (create session/token)
            $token = $this->saveData($userData);

            // Build and return the final API response data
            return $this->respond($this->returnData($userData, $token));

        } catch (Exception $e) {
            // Generic error handler for checkAccess exceptions (401 Invalid access)
            return $this->failUnauthorized($e->getMessage());
        }
    }

    /**
     * Verify user credentials and existence.
     * Maps to YetiForce checkAccess()
     * @throws Exception
     */
    protected function checkAccess(string $username, string $password): array
    {
        $userData = $this->userModel->where('username', $username)->where('status', 1)->first();

        if (!$userData) {
            // Log this attempt
            throw new Exception('Invalid data access (User not found)');
        }

        // Verify the password hash
        if (!password_verify($password, $userData['password_hash'])) {
            // Log incorrect password attempt
            throw new Exception('Invalid data access (Incorrect password)');
        }

        return $userData;
    }

    /**
     * Create a custom API token/session record in the database.
     */
    protected function saveData(array $userData): string
    {
        // Generate a secure, unique API token (SID)
        $sid = bin2hex(random_bytes(32));

        $data = [
            'id'        => $sid,
            'user_id'   => $userData['id'],
            'created'   => date('Y-m-d H:i:s'),
            'changed'   => date('Y-m-d H:i:s'),
            'ip'        => $this->request->getIPAddress(),
            // Add language/params logic here from the request
        ];

        $this->sessionModel->insert($data);

        // Update last login time in user table
        $this->userModel->update($userData['id'], ['last_login_at' => date('Y-m-d H:i:s')]);

        // Log successful login history using a custom library/model
        // service('LoginHistoryLibrary')->save(['status' => 'LBL_SIGNED_IN']);

        return $sid;
    }

    /**
     * Build the response array with all user details and preferences.
     * Maps to YetiForce returnData()
     */
    protected function returnData(array $userData, string $token): array
    {
        // Fetch specific user preferences/details from other tables if needed
        // $userPreferences = $this->userModel->getPreferences($userData['id']);

        return [
            'token'         => $token,
            'name'          => $userData['username'], // Or full name
            'lastLoginTime' => $userData['last_login_at'],
            'logged'        => true,
            'preferences'   => [
                // Map all preferences (hour_format, time_zone, currency_id, etc.)
                'date_format' => 'Y-m-d',
                'time_zone'   => 'UTC',
            ],
            // Add 2FA related fields if necessary
        ];
    }
}