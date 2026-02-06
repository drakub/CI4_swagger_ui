<?php

namespace App\Libraries\Auth;

use CodeIgniter\HTTP\RequestInterface;

abstract class AbstractAuth
{
    /** @var array Current server details */
    protected array $currentServer = [];

    /**
     * Authenticate function.
     *
     * @param string $realm
     * @param RequestInterface $request
     * @return array The authenticated server/user data
     */
    abstract public function authenticate(string $realm, RequestInterface $request): array;

    /**
     * Get current server details.
     *
     * @return array
     */
    public function getCurrentServer(): array
    {
        return $this->currentServer;
    }
}