<?php

namespace App\Libraries\Api;

use CodeIgniter\HTTP\RequestInterface;

class AuthFactory
{
    protected static string $realm = 'ArdenTechnology';

    public static function authenticate(RequestInterface $request)
    {
        // 1. Get method from config (app/Config/Api.php)
        //method = config('App')->AUTH_METHOD ?? 'Basic';
        $method = config('App')->AUTH_METHOD;

        // 2. Resolve the class name
        $className = "\\App\\Libraries\\Auth\\" . ucfirst($method);

        if (!class_exists($className)) {
            throw new \RuntimeException("Auth method [$className] not supported.");
        }

        $authInstance = new $className();

        // 3. Trigger the authentication logic
        // This should return user/server data or throw an exception
        return $authInstance->authenticate(static::$realm, $request);
    }
}