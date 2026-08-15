<?php
/**
 * Authenticates API requests - app-level credentials (Basic Auth + API key) and, when present, resolves a user session from the x-token header.
 *
 * @package   MFAS
 * @copyright Copyright (c) 2026 Draku Job. All rights reserved.
 * @license   Proprietary - not licensed for redistribution
 * @author    Job Draku <jobdraku497@gmail.com>
 */

namespace App\Filters\Api;

use App\Libraries\Api\ApiRegistry;
use App\Libraries\Api\AuthFactory;
use App\Libraries\AppUser;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use Config\Services;
use Exception;

class ApiAuthFilter implements FilterInterface
{
    /**
     * How long an API session stays valid without activity, in seconds.
     */
    private const SESSION_LIFETIME_SECONDS = 86400;

    /**
     *
     * @return ResponseInterface|void
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        try {
            // 1. Check and validate authorization headers
            $app = AuthFactory::authenticate($request);

            // 2. IP Address Validation
            $userIp = $request->getIPAddress();
            if (!empty($app['ips'])) {
                $allowedIps = array_map('trim', explode(',', $app['ips']));
                if (!in_array($userIp, $allowedIps)) {
                    throw new Exception('Illegal IP address', 401);
                }
            }

            // 3. API Key Validation
            $sentApiKey = $request->getHeaderLine('x-api-key');
            if ($sentApiKey !== $app['api_key']) {
                throw new Exception('Invalid api key', 401);
            }

            // 4. Success: Store app details in the request
            ApiRegistry::$app = $app;

            // 5. Try to find a user session if a token is provided.
            $token = $request->getHeaderLine('x-token');

            if ($token !== '') {
                $this->attachUserFromToken($token, $app);
            }
        } catch (Exception $e) {
            return Services::response()
                ->setStatusCode(401)
                ->setJSON(['status' => 0, 'error' => $e->getMessage()]);
        }
    }

    /**
     * Resolves a session token to a user and attaches that user to the
     * request-scoped registry + AppUser. Throws on any invalid, expired,
     * or inactive-user case - all caught by before()'s try/catch and
     * turned into a 401.
     *
     * @throws Exception
     */
    private function attachUserFromToken(string $token, array $app): void
    {
        $sessionTable = $app['tables']['session'] ?? null;
        $userTable    = $app['tables']['user'] ?? null;

        if (!$sessionTable || !$userTable) {
            throw new Exception('Web service application is missing table configuration', 401);
        }

        $db = Database::connect();
        $session = $db->table($sessionTable)
            ->where('sid', $token)
            ->get()
            ->getRowArray();

        if (!$session) {
            throw new Exception('Invalid or expired session token', 401);
        }

        $lastActive = strtotime($session['changed'] ?? $session['created'] ?? 'now');
        $isExpired  = $lastActive < (time() - self::SESSION_LIFETIME_SECONDS);

        if ($isExpired) {
            $db->table($sessionTable)->where('sid', $token)->delete();
            throw new Exception('Session expired, please log in again', 401);
        }

        $user = $db->table($userTable)
            ->where('user_id', $session['user_id'])
            ->where('status', 1)
            ->get()
            ->getRowArray();

        if (!$user) {
            throw new Exception('User not found or inactive', 401);
        }

        ApiRegistry::$userData = $user;

        AppUser::setCurrentUserId((int) $user['user_id']);

        $db->table($sessionTable)->where('sid', $token)->update([
            'changedon' => date('Y-m-d H:i:s'),
        ]);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // No action needed after
    }
}