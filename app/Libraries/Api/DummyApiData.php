<?php

namespace App\Libraries\Api;

class DummyApiData
{
    public static function getDummyApp(): array
    {
        return [
            'id'       => 1,
            'name'     => 'Test API App',
            'type'     => 'WebserviceStandard',
            'ips'      => '',
            'api_key'  => 'DUMMY_KEY', // The expected value for validation
            'tables'   => []
        ];
    }

    public static function getDummyUserData(): array
    {
        return [
            'id'          => 99,
            'user_name'   => 'TestUser',
            'language'    => 'en_us',
            'type'        => 1,
            'crmid'       => 101,
            'sid'         => 'TEST_TOKEN_12345', // The expected token
            'created'     => date('Y-m-d H:i:s'),
            'changed'     => date('Y-m-d H:i:s'),
        ];
    }
}