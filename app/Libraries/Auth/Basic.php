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
        // CI4 provides a helper to extract Basic Auth credentials from the header
        $user = $request->getServer('PHP_AUTH_USER');
        $pass = $request->getServer('PHP_AUTH_PW');

        if (empty($user)) {
            $this->setAuthHeader($realm);
            throw new Exception('Web service - Applications: Unauthorized', 401);
        }

        if (!$this->validatePass($user, $pass)) {
            $this->setAuthHeader($realm);
            throw new Exception('Web service - Applications: Wrong Credentials', 401);
        }

        return $this->currentServer;
    }

    /**
     * Validate credentials against the database
     */
    public function validatePass(string $userName, string $password): bool
    {
        // --- START DUMMY DATA LOGIC ---
        $DUMMY_USER = 'testapiuser';
        $DUMMY_PASS = 'password123';

        if ($userName === $DUMMY_USER && $password === $DUMMY_PASS) {
            $this->currentServer = [
                'id'       => 1,
                'name'     => 'Test API App (Dummy Basic Auth)',
                'type'     => 'WebserviceStandard',
                'ips'      => '',
                'api_key'  => 'DUMMY_KEY',
                'status'   => 1
            ];
            return true;
        }
        // --- END DUMMY DATA LOGIC ---

//        $db = Database::connect();

        // CI4 Query Builder (w_#__servers maps to your actual table name)
//        $row = $db->table('w_servers')
//            ->where(['name' => $userName, 'status' => 1])
//            ->get()
//            ->getRowArray();

//        if ($row) {
//            // Replicating YetiForce logic: Use your decryption service here
//            // In CI4, you'd typically use the [Encryption Service](https://codeigniter.com)
//            $encrypter = Services::encrypter();
//            try {
//                $decryptedPass = $encrypter->decrypt(base64_decode($row['pass']));
//                $status = ($password === $decryptedPass);
//            } catch (Exception $e) {
//                // If using simple string comparison
//                $status = ($password === $row['pass']);
//            }
//
//            if ($status) {
//                $row['id'] = (int)$row['id'];
//                $this->currentServer = $row;
//            }
//            return $status;
//        }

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