<?php
/**
 * Generic single/list record fetch - the fallback Dispatcher uses for any module without its own dedicated Record action.
 *
 * @package   MFAS
 * @copyright Copyright (c) 2026 Draku Job. All rights reserved.
 * @license   Proprietary - not licensed for redistribution
 * @author    Job Draku <jobdraku497@gmail.com>
 */

namespace App\Controllers\Api\Standard\BaseModule;

use App\Controllers\Api\ApiBaseController;
use App\Models\UserModel;
use CodeIgniter\API\ResponseTrait;
use Exception;

use OpenApi\Attributes as OA;

class Record extends ApiBaseController
{
    use ResponseTrait;

    protected $modelName = 'App\Models\RecordModel';
    protected $format    = 'json';

    /**
     * Which model backs each module this generic handler supports.
     * Add an entry here as you wire up each new module (Loans,
     * Accounting, etc.) - anything not listed returns a 404 rather
     * than silently falling through to mock data.
     */
    protected array $moduleModels = [
        'Users' => UserModel::class,
    ];

    /**
     * Explicit column allowlist per module - deliberately opt-in rather
     * than SELECT *, so a module like Users (whose table has a password
     * column) can never accidentally leak sensitive fields just because
     * someone forgot to exclude them. Add other modules here as needed;
     * a module with no entry falls back to every column the model
     * returns, so give sensitive modules an explicit list.
     */
    protected array $moduleSafeFields = [
        'Users' => ['id', 'user_name'],
    ];

    /** These are injected by the Dispatcher */
    public $request;
    public array $userData;
    public array $app;

    /**
     * Optional: Logic to run before the main method
     */
    public function preProcess(): void
    {
        log_message('debug', 'Processing GetRecord for user: ' . ($this->userData['user_name'] ?? 'Unknown'));
    }

    /**
     * Handles GET requests
     */
    #[OA\Get(
        path: '/api/public/index.php/ws/Standard/{moduleName}/Record',
        operationId: 'getRecord',
        description: "Lists records for a module, or fetches one record when ?id= is given. Supported modules: Users (extend \$moduleModels in Record.php to add more).",
        summary: 'Data for the record',
        security: [
            [
                'BasicAuth' => [],
                'ApiKeyAuth' => [],
                'TokenAuth' => [],
            ],
        ],
        tags: ['BaseModule'],
        parameters: [
            new OA\Parameter(
                name: 'moduleName',
                description: 'Module to query, e.g. Users',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'string'),
                example: 'Users'
            ),
            new OA\Parameter(
                name: 'id',
                description: 'Fetch a single record by id instead of listing',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Gets data for the record'
            ),
            new OA\Response(response: 401, description: 'Invalid credentials'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 404, description: 'Module or record not found'),
            new OA\Response(response: 405, description: 'Method not supported'),
            new OA\Response(response: 500, description: 'Internal server error')
        ]
    )]
    public function get(): array
    {
        $module = $this->moduleName;

        if (!isset($this->moduleModels[$module])) {
            throw new Exception("Module [{$module}] is not supported by this endpoint yet", 404);
        }

        $modelClass = $this->moduleModels[$module];
        $model = new $modelClass();

        if (!empty($this->moduleSafeFields[$module])) {
            $model->select(implode(',', $this->moduleSafeFields[$module]));
        }

        $id = $this->request->getGet('id');

        if ($id !== null) {
            $record = $model->find((int) $id);
            if (!$record) {
                throw new Exception('Record not found', 404);
            }
            return $record;
        }

        // Simple capped list for now - add real pagination (limit/offset
        // or cursor-based) once this needs to handle more than a
        // dev-scale row count.
        return $model->findAll(50);
    }

    /**
     * Handles POST requests
     */
    #[OA\Post(
        path: '/api/public/index.php/ws/Standard/{moduleName}/Record',
        operationId: 'Create record',
        description: "Gets data to save record",
        summary: 'Create record',
        security: [
            [
                'BasicAuth' => [],
                'ApiKeyAuth' => [],
                'TokenAuth' => [],
            ],
        ],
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