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
     * @return RequestInterface|ResponseInterface|string|void
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        // Get the token from headers using the CI4 Request service
        $token = $request->getHeaderLine('x-token');

        // If token is missing, RETURN the response to stop execution
        if (empty($token)) {
            return service('response')->setJSON(['error' => 'No sent token'])->setStatusCode(401);
        }

        // Connect to the webservice database as defined in app/Config/Database.php
        $db = Database::connect('webservice');

        // Query the session and user data using CI4 Query Builder
        $userData = $db->table('w_users') // userTable
        ->select('w_users.*, w_sessions.id as sid, w_sessions.created, w_sessions.changed')
            ->join('w_sessions', 'w_sessions.user_id = w_users.id')
            ->where(['w_sessions.id' => $token, 'w_users.status' => 1])
            ->get()->getRowArray();

        // If no user/session matches, stop the request
        if (!$userData) {
            return service('response')->setJSON(['error' => 'Invalid token'])->setStatusCode(401);
        }

        // Lifetime Calculation
        $now = time();
        $lifeCreate = (int)config('Security')->apiLifetimeSessionCreate * 60;
        $lifeUpdate = (int)config('Security')->apiLifetimeSessionUpdate * 60;

        // Check if session has expired based on creation or last update
        if (($now > strtotime($userData['created']) + $lifeCreate) || ($now > strtotime($userData['changed']) + $lifeUpdate)) {
            // Delete the expired session from the database
            $db->table('w_sessions')->delete(['id' => $token]);

            return service('response')->setJSON(['error' => 'Token has expired'])->setStatusCode(401);
        }

        /**
         * SUCCESS: Store the user data in the global Request object.
         * This makes $userData available to all Controllers that extend BaseController.
         */
        ApiRegistry::$userData = $userData;

        // No return statement here means "Keep going to the controller"
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // No logic needed after the action finishes
    }
}