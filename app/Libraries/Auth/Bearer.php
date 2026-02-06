<?php

namespace App\Libraries\Auth;

use CodeIgniter\HTTP\RequestInterface;
use Config\Database;
use Exception;

class Bearer extends AbstractAuth
{
    /**
     * Authenticate via Bearer Token
     * @throws Exception
     */
    public function authenticate(string $realm, RequestInterface $request): array
    {
        $authHeader = $request->getHeaderLine('Authorization');

        if (empty($authHeader) || !preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
            throw new Exception('Missing or Invalid Bearer Token');
        }

        $token = $matches[1];

        if (!$this->validateToken($token)) {
            throw new Exception('Web service: Wrong Credentials', 401);
        }

        return $this->currentServer;
    }

    /**
     * Validate token against the database
     */
    protected function validateToken(string $token): bool
    {
        $db = Database::connect();
        $row = $db->table('w_servers')
            ->where(['api_key' => $token, 'status' => 1])
            ->get()
            ->getRowArray();

        if ($row) {
            $row['id'] = (int) $row['id'];
            $this->currentServer = $row;
            return true;
        }

        return false;
    }
}