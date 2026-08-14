<?php

namespace App\Controllers\Api\Standard\Users;

use App\Controllers\Api\ApiBaseController;
use App\Libraries\AppUser;
use App\Models\UserModel;
use CodeIgniter\API\ResponseTrait;
use Exception;
use OpenApi\Attributes as OA;

class Record extends ApiBaseController
{
    use ResponseTrait;

    public array $allowedMethod = ['GET'];
    public array $allowedHeaders = ['x-fields', 'x-raw-data'];

    protected array $selectableFields = [
        'first_name', 'last_name', 'email1',
        'roleid', 'status', 'is_admin', 'user_name',
    ];

    protected array $defaultAdminFields = ['first_name', 'last_name', 'roleid', 'email1', 'status'];

    protected bool $isAdmin = false;

    /**
     * @throws Exception
     */
    #[OA\Get(
        path: '/api/public/index.php/ws/Standard/Users/Record',
        operationId: 'getUsersRecord',
        description: 'Fetches a single user record by id',
        summary: 'Get a single user record',
        security: [
            [
                'BasicAuth' => [],
                'ApiKeyAuth' => [],
                'TokenAuth' => [],
            ],
        ],
        tags: ['Users'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                description: 'The user id to fetch',
                in: 'query',
                required: true,
                schema: new OA\Schema(type: 'integer'),
                example: 1
            ),
            new OA\Parameter(
                name: 'x-fields',
                description: 'JSON array of field names (admin only)',
                in: 'header',
                required: false,
                schema: new OA\Schema(type: 'string')
            ),
            new OA\Parameter(
                name: 'x-raw-data',
                description: 'Set to 1 to include the raw row (admin only)',
                in: 'header',
                required: false,
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'The user record'
            ),
            new OA\Response(
                response: 400,
                description: 'Missing/invalid id, or malformed x-fields JSON',
                content: new OA\JsonContent(ref: '#/components/schemas/Exception')
            ),
            new OA\Response(
                response: 401,
                description: 'No sent token, invalid token, or token has expired',
                content: new OA\JsonContent(ref: '#/components/schemas/Exception')
            ),
            new OA\Response(
                response: 403,
                description: 'No permissions for module',
                content: new OA\JsonContent(ref: '#/components/schemas/Exception')
            ),
            new OA\Response(
                response: 404,
                description: 'Record not found',
                content: new OA\JsonContent(ref: '#/components/schemas/Exception')
            ),
            new OA\Response(
                response: 405,
                description: 'Invalid method',
                content: new OA\JsonContent(ref: '#/components/schemas/Exception')
            ),
            new OA\Response(
                response: 500,
                description: 'Internal server error',
                content: new OA\JsonContent(ref: '#/components/schemas/Exception')
            ),
        ]
    )]
    public function get(): array
    {
        $currentUser = AppUser::getCurrentUserModel();
        $this->isAdmin = $currentUser && $currentUser->isAdmin();

        $id = $this->request->getGet('id');
        if (empty($id) || !ctype_digit((string) $id)) {
            throw new Exception('A valid ?id= is required', 400);
        }

        $model = (new UserModel())
            ->select('vtiger_users.id, vtiger_users.first_name, vtiger_users.last_name, vtiger_users.user_name')
            ->join('vtiger_user2role', 'vtiger_user2role.userid = vtiger_users.id', 'left');


        $fields = [];
        if ($this->isAdmin) {
            $fields = $this->resolveRequestedFields();
            foreach ($fields as $field) {
                $model->select($this->qualifyColumn($field));
            }
        }

        $row = $model->where('vtiger_users.id', (int) $id)->first();

        if (!$row) {
            throw new Exception('Record not found', 404);
        }

        $record = $this->buildRecord($row, $fields);

        if ($this->isAdmin && $this->headerInt('x-raw-data', 0) === 1) {
            $record['rawData'] = $row;
        }

        return $record;
    }

    protected function headerInt(string $header, int $default = 0): int
    {
        $value = $this->request->getHeaderLine($header);
        return $value === '' ? $default : (int) $value;
    }

    /** @throws Exception */
    protected function resolveRequestedFields(): array
    {
        $header = $this->request->getHeaderLine('x-fields');
        if ($header === '') {
            return $this->defaultAdminFields;
        }

        $decoded = json_decode($header, true);
        if (!is_array($decoded)) {
            throw new Exception('Incorrect json syntax: x-fields', 400);
        }

        return array_values(array_intersect($decoded, $this->selectableFields));
    }

    protected function qualifyColumn(string $field): string
    {
        return $field === 'roleid' ? 'vtiger_user2role.roleid' : "vtiger_users.{$field}";
    }

    protected function buildRecord(array $row, array $fields): array
    {
        $record = [
            'id'          => $row['id'],
            'recordLabel' => $this->userLabel($row),
        ];

        if ($this->isAdmin) {
            foreach ($fields as $field) {
                if (array_key_exists($field, $row)) {
                    $record[$field] = $row[$field];
                }
            }
        }

        return $record;
    }

    protected function userLabel(array $row): string
    {
        $name = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
        return $name !== '' ? $name : ($row['user_name'] ?? ('User #' . $row['id']));
    }
}