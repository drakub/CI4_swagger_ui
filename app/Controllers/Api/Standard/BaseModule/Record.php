<?php

namespace App\Controllers\Api\Standard\BaseModule;

use App\Controllers\Api\ApiBaseController;
use CodeIgniter\API\ResponseTrait;

use OpenApi\Attributes as OA;

class Record extends ApiBaseController
{
    use ResponseTrait;

    protected $modelName = 'App\Models\RecordModel';
    protected $format    = 'json';

    /** These are injected by the Dispatcher */
    public $request;
    public array $userData;
    public array $app;

    /**
     * Optional: Logic to run before the main method
     */
    public function preProcess(): void
    {
        // Example: Logging the access
        log_message('debug', 'Processing GetRecord for user: ' . ($this->userData['user_name'] ?? 'Unknown'));
    }

    /**
     * Handles GET requests
     */
    #[OA\Get(
        path: 'api/public/index.php/ws/Standard/{moduleName}/Record',
        operationId: 'getRecord',
        description: "Gets the details of a record",
        summary: 'Data for the record',
        tags: ['BaseModule'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Gets data for the record'
            ),
            new OA\Response(response: 401, description: 'Invalid credentials'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 404, description: 'User not found'),
            new OA\Response(response: 405, description: 'User not found'),
            new OA\Response(response: 500, description: 'Internal server error')
        ]
    )]
    public function get(): array
    {
        // Mock data to verify the mapping works
        return [
            'id' => 123,
            'name' => 'John Doe',
            'module' => 'Contacts',
            'server_name' => $this->app['name'] ?? 'N/A',
            'authenticated_user' => $this->userData['user_name'] ?? 'N/A',
            'message' => 'YetiForce mapping successful in CI4!'
        ];
    }

    /**
     * Handles POST requests
     */
    #[OA\Post(
        path: 'api/public/index.php/ws/Standard/{moduleName}/Record',
        operationId: 'Create record',
        description: "Gets data to save record",
        summary: 'Create record',
        requestBody: new OA\RequestBody(
            description: 'Contents of the request contains an associative array with the data record.',
            required: true
        ),
        tags: ['BaseModule'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Create record'
            ),
            new OA\Response(response: 401, description: 'Invalid credentials'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 404, description: 'User not found'),
            new OA\Response(response: 405, description: 'User not found'),
            new OA\Response(response: 500, description: 'Internal server error')
        ]
    )]
    public function post(): array
    {
        $input = $this->request->getJSON(true);
        return [
            'message' => 'Data received via POST',
            'received' => $input
        ];
    }
}