<?php

namespace App\Filters\Api;

use App\Libraries\Api\ApiRegistry;
use App\Libraries\Api\AuthFactory;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;
use Exception;

class ApiAuthFilter implements FilterInterface
{
    /**
     *
     * @return ResponseInterface|void
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        try {
            // 1. Initialize Auth and get Server Details
            // Check and validate authorization headers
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

        } catch (Exception $e) {
            return Services::response()
                ->setStatusCode(401)
                ->setJSON(['status' => 0, 'error' => $e->getMessage()]);
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // No action needed after
    }
}