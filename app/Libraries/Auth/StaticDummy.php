<?php

namespace App\Libraries\Auth;

use CodeIgniter\HTTP\RequestInterface;

class StaticDummy extends AbstractAuth
{
    /**
     * Returns hardcoded server data, bypassing database lookup.
     */
    public function authenticate(string $realm, RequestInterface $request): array
    {
        // We simulate that the credentials check passed instantly
        $this->currentServer = [
            'id'       => 1,
            'name'     => 'Test API App (Static)',
            'type'     => 'WebserviceStandard',
            'ips'      => '',
            'api_key'  => 'HBZjk4QxvYckX880SxHrjAUsQ3VvqpcT',
            'tables'   => []
        ];

        // Return the server details to the AuthFactory
        return $this->currentServer;
    }
}