<?php

namespace App\Libraries\Auth;

use CodeIgniter\HTTP\RequestInterface;
use Config\Database;
use Config\Services;
use Exception;

class Basic extends AbstractAuth
{
    /** @var array Current server data */
    protected array $currentServer = [];

    /**
     * Authenticate via Basic Auth
     *
     * @param string $realm
     * @param RequestInterface $request
     * @return array
     * @throws Exception
     */

    /**
     * @throws Exception
     */
    public function authenticate(string $realm, RequestInterface $request): array
    {
        $user = $request->getServer('PHP_AUTH_USER');
        $pass = $request->getServer('PHP_AUTH_PW');

        if (empty($user)) {
            $this->setAuthHeader($realm);
            throw new Exception('Web service - Applications: Unauthorized', 401);
        }

        if (!$this->isValidPassword($user, $pass)) {
            $this->setAuthHeader($realm);
            throw new Exception('Web service - Applications: Wrong Credentials', 401);
        }

        $this->currentServer['tables'] = [
            'user'          => 'mfas_api_user',
            'session'       => 'mfas_api_session',
            'login_history' => 'mfas_api_login_history'
        ];

        return $this->currentServer;
    }

    /**
     * Validate credentials against the database
     */
    public function isValidPassword(string $userName, string $password): bool
    {
        $db = Database::connect();

        $row = $db->table('mfas_api_servers')
            ->where(['name' => $userName, 'status' => 1])
            ->get()
            ->getRowArray();

        if ($row) {
            $status = ($password === $row['pass']);
            if ($status) {
                $row['id'] = (int)$row['id'];
                $this->currentServer = $row;
            }
            return $status;
        }

        return false;
    }

    /**
     * Sets the WWW-Authenticate header
     */
    private function setAuthHeader(string $realm): void
    {
        $response = Services::response();
        $response->setHeader('WWW-Authenticate', 'Basic realm="' . $realm . '"');
    }
}