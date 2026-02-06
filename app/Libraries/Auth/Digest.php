<?php

namespace App\Libraries\Auth;

use CodeIgniter\HTTP\RequestInterface;
use Config\Database;
use Config\Services;
use Exception;

class Digest extends AbstractAuth
{
    /**
     * @throws Exception
     */
    public function authenticate(string $realm, RequestInterface $request): array
    {
        $digest = $request->getServer('PHP_AUTH_DIGEST') ?? $request->getHeaderLine('Authorization');

        if (empty($digest) || !str_contains($digest, 'Digest')) {
            $this->sendChallenge($realm);
        }

        $data = $this->parseDigest($digest);

        if (!$data || !$this->validateDigest($data, $realm, $request->getMethod())) {
            $this->sendChallenge($realm);
        }

        return $this->currentServer;
    }

    protected function validateDigest(array $data, string $realm, string $method): bool
    {
        $db = Database::connect();
        $row = $db->table('w_servers')
            ->where(['name' => $data['username'], 'status' => 1])
            ->get()
            ->getRowArray();

        if (!$row) return false;

        // Note: Digest requires access to the raw password or a pre-calculated A1 hash
        // Replicating YetiForce decryption logic if needed
        $password = $row['pass'];

        $A1 = md5($data['username'] . ':' . $realm . ':' . $password);
        $A2 = md5($method . ':' . $data['uri']);

        $validResponse = md5($A1 . ':' . $data['nonce'] . ':' . $data['nc'] . ':' . $data['cnonce'] . ':' . $data['qop'] . ':' . $A2);

        if ($data['response'] === $validResponse) {
            $row['id'] = (int) $row['id'];
            $this->currentServer = $row;
            return true;
        }

        return false;
    }

    /**
     * @throws Exception
     */
    private function sendChallenge(string $realm)
    {
        $response = Services::response();
        $nonce = md5(uniqid());
        $opaque = md5($realm);
        $header = "Digest realm=\"$realm\", qop=\"auth\", nonce=\"$nonce\", opaque=\"$opaque\"";

        $response->setHeader('WWW-Authenticate', $header);
        throw new \Exception('Web service: Digest Authentication Required', 401);
    }

    private function parseDigest(string $digest): ?array
    {
        $needed_parts = ['nonce'=>1, 'nc'=>1, 'cnonce'=>1, 'qop'=>1, 'username'=>1, 'uri'=>1, 'response'=>1];
        $data = [];
        preg_match_all('@(\w+)=(?:(?:\'([^\']++)\'|"([^"]++)")|([^\s, signature]++))@', $digest, $matches, PREG_SET_ORDER);

        foreach ($matches as $m) {
            $data[$m[1]] = $m[3] ? $m[3] : $m[4];
            unset($needed_parts[$m[1]]);
        }
        return $needed_parts ? null : $data;
    }
}