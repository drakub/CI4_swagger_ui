<?php

namespace App\Libraries\Api;

/**
 * Registry to hold request-scoped data like $app and $userData.
 */
class ApiRegistry
{
    public static array $app = [];
    public static array $userData = [];
}