<?php

namespace App\Filters\Api;

use App\Libraries\Api\ApiRegistry;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

/**
 * SessionFilter handles token validation and session lifetime checks.
 */
class SessionFilter implements FilterInterface
{
    /**
     * Runs BEFORE the controller.
     * Returning a Response object here stops the request immediately.
     *
     *  Extracts X-TOKEN, validates session, and populates Registry.
     *
     *
     * @return RequestInterface|ResponseInterface|string|void
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        // Get the token from headers using the CI4 Request service
        $token = $request->getHeaderLine('x-token');

        // If token is missing, RETURN the response to stop execution
        if (empty($token)) {
            return service('response')->setJSON([
                'status' => 0,
                'error' => ['message' => 'LBL_PERMISSION_DENIED (Missing Token)', 'code' => 401]
            ])->setStatusCode(401);
        }

        // 2. Lookup session and associated user
        $db = Database::connect('webservice');
        $sessionTable = ApiRegistry::$app['tables']['session'] ?? 'w_tokens_session';
        $userTable    = ApiRegistry::$app['tables']['user'] ?? 'w_tokens_users';

        $sessionData = $db->table($sessionTable)
            ->select("$sessionTable.*, $userTable.*, $sessionTable.id as sid")
            ->join($userTable, "$userTable.id = $sessionTable.user_id")
            ->where("$sessionTable.id", $token)
            ->get()
            ->getRowArray();

        // 3. Validate Session Existence and Expiry
        if (!$sessionData) {
            return service('response')->setJSON([
                'status' => 0,
                'error' => ['message' => 'LBL_AUTHENTICATION_ERROR (Invalid Token)', 'code' => 401]
            ])->setStatusCode(401);
        }

        // Lifetime Calculation
        $sessionLifetime = 14400; // TODO: Make this as a configuration
        $lastActivity = strtotime($sessionData['changed']);

        if ((time() - $lastActivity) > $sessionLifetime) {
            $db->table($sessionTable)->where('id', $token)->delete();
            return $this->failResponse('LBL_AUTHENTICATION_ERROR (Session Expired)', 401);
        }

        // 4. Populate the Registry for the Dispatcher
        ApiRegistry::$userData = $sessionData;

        // Update the session "changed" time to prevent premature timeout
        $db->table($sessionTable)
            ->where('id', $token)
            ->update(['changed' => date('Y-m-d H:i:s')]);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // No logic needed after the action finishes
    }

    private function failResponse(string $message, int $code): ResponseInterface
    {
        return service('response')->setJSON([
            'status' => 0,
            'error'  => [
                'message' => $message,
                'code'    => $code
            ]
        ])->setStatusCode($code);
    }
}