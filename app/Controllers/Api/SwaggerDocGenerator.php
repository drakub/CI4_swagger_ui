<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use OpenApi\Generator;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: "1.0.0",
    description: "API documentation for my CodeIgniter 4 project",
    title: "My CI4 API"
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