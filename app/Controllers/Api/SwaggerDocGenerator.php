<?php
/**
 * Generates and serves the OpenAPI specification and the Swagger UI documentation page.
 *
 * @package   MFAS
 * @copyright Copyright (c) 2026 Draku Job. All rights reserved.
 * @license   Proprietary - not licensed for redistribution
 * @author    Job Draku <jobdraku497@gmail.com>
 */

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use OpenApi\Generator;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: "1.0.0",
    description: "Microfinance Management ERP",
    title: "MFAS v2"
)]
#[OA\Server(
    url: 'http://localhost/',
    description: 'Local development server'
)]
#[OA\SecurityScheme(
    securityScheme: 'BasicAuth',
    type: 'http',
    description: 'App-level credentials, checked by AuthFactory/Basic.php against the servers table.',
    scheme: 'basic'
)]
#[OA\SecurityScheme(
    securityScheme: 'ApiKeyAuth',
    type: 'apiKey',
    description: 'App-level API key, checked by ApiAuthFilter against the same servers row as BasicAuth.',
    name: 'x-api-key',
    in: 'header'
)]
#[OA\SecurityScheme(
    securityScheme: 'TokenAuth',
    type: 'apiKey',
    description: 'User session token returned by Login. Not required on Login itself - required on every endpoint after that.',
    name: 'x-token',
    in: 'header'
)]

class SwaggerDocGenerator extends BaseController
{
    /**
     * Generate OpenAPI documentation for the API ...
     */
    public function generate()
    {
        $openapi = Generator::scan([APPPATH . 'Controllers/Api']);
        return $this->response->setJSON($openapi->toJson());
    }

    #[OA\Get(path: '/test-api', summary: 'Check if API works')]
    #[OA\Response(response: '200', description: 'Success')]
    public function index()
    {
        return view('swagger_docs/index');
    }

    #[OA\Post(path: '/api/users', summary: 'Add a new user')]
    #[OA\Response(response: '201', description: 'User created')]
    public function create()
    {
        // Your logic here
    }
}