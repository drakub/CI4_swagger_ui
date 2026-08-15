<?php
/**
 * Shared base controller for every API action - request/response wiring, permission preflight,
 * and common response helpers.
 *
 * @package   MFAS
 * @copyright Copyright (c) 2026 Draku Job. All rights reserved.
 * @license   Proprietary - not licensed for redistribution
 * @author    Job Draku <jobdraku497@gmail.com>
 */

namespace App\Controllers\Api;

use App\Libraries\Api\ApiRegistry;
use App\Libraries\Api\Privilege;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\RESTful\ResourceController;
use Config\Database;
use Config\Services;
use Exception;
use Psr\Log\LoggerInterface;

abstract class ApiBaseController extends ResourceController
{
    protected $helpers = ['auth', 'language'];

    /** @var array Holds user data retrieved by the Filter */
    protected array $userData = [];

    /** @var array Holds Current server details retrieved by the Filter */
    protected array $app;

    /** @var string The {moduleName} URL segment, set by Dispatcher before preProcess()/the action method runs */
    public string $moduleName = '';

    /** @const string Date format for database consistency */
    public const DATE_TIME_FORMAT = 'Y-m-d H:i:s';

    /**
     * initController runs automatically when a controller is loaded.
     * @throws Exception
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        parent::initController($request, $response, $logger);

        $this->app      = ApiRegistry::$app;
        $this->userData = ApiRegistry::$userData;

        if (config('App')->apiLogAllRequests) {
            $this->logApiRequest();
        }

        $this->preProcess();
    }

    /**
     * Set a specific key in the internal user data state
     */
    public function setUserData(string $key, $value): void
    {
        $this->userData[$key] = $value;
    }

    /**
     * Set the entire user data array (used after checkAccess)
     */
    public function setAllUserData(array $data): void
    {
        $this->userData = $data;
    }

    /**
     * Get a specific key from user data
     */
    public function getUserData(string $key)
    {
        return $this->userData[$key] ?? null;
    }

    /**
     * Handles localization and environment setup.
     * @throws Exception
     */
    protected function preProcess(): void
    {
        $module = $this->request->getUri()->getSegment(3);
        $action = $this->getActionMapping($this->request->getMethod());

        if (!Privilege::isPermitted($module, $action)) {
            throw new \Exception("LBL_PERMISSION_DENIED", 403);
        }
    }

    /**
     * Determines user language based on session or browser headers.
     */
    public function getLanguage(): string
    {
        if (!empty($this->userData['language'])) {
            return $this->userData['language'];
        }
        return $this->request->getLocale();
    }

    /**
     * Handles encryption and logging before sending
     */
    protected function render(array $data, int $status = 200): ResponseInterface
    {
        if (config('App')->apiLogAllRequests ?? false) {
            $this->logRequest($data);
        }

        if (config('Api')->ENCRYPT_DATA_TRANSFER && $status === 200) {
            $jsonData = json_encode($data);
            $publicKey = file_get_contents(ROOTPATH . config('Api')->PUBLIC_KEY);
            openssl_public_encrypt($jsonData, $encrypted, $publicKey, OPENSSL_PKCS1_OAEP_PADDING);

            return $this->response->setStatusCode($status)
                ->setHeader('Encrypted', '1')
                ->setBody(base64_encode($encrypted));
        }

        return $this->respond($data, $status);
    }

    private function logRequest($data): void
    {
        $log = "ID: " . service('request')->getIPAddress() . " | Data: " . json_encode($data);
        log_message('debug', $log);
    }

    /**
     * Update user data in the webservice user table.
     *
     * @param array $data New data to update
     * @return void
     */
    public function updateUser(array $data = []): void
    {
        // 1. Prepare existing custom_params (decode if string)
        $currentParams = $this->userData['custom_params'] ?? [];
        if (is_string($currentParams)) {
            $currentParams = json_decode($currentParams, true) ?? [];
        }

        // 2. Always update/truncate User Agent
        $currentParams['agent'] = substr($this->request->getUserAgent()->getAgentString() ?: '-', 0, 100);

        // 3. Merge custom_params if provided in $data
        if (isset($data['custom_params']) && is_array($data['custom_params'])) {
            $currentParams = array_merge($currentParams, $data['custom_params']);
        }
        $data['custom_params'] = json_encode($currentParams);


        // 4. Handle Preferences Merge
        if (isset($data['preferences'])) {
            $currentPrefs = $this->userData['preferences'] ?? [];
            if (is_string($currentPrefs)) {
                $currentPrefs = json_decode($currentPrefs, true) ?? [];
            }
            $data['preferences'] = json_encode(array_merge($currentPrefs, $data['preferences']));
        }

        // 5. Handle Auth (Encryption)
        if (isset($data['auth'])) {
            $currentAuth = $this->getUserData('auth') ?? [];
            if (is_string($currentAuth)) {
                $currentAuth = json_decode($currentAuth, true) ?? [];
            }
            $mergedAuth = json_encode(array_merge($currentAuth, $data['auth']));
            $encrypter = Services::encrypter();
            $data['auth'] = base64_encode($encrypter->encrypt($mergedAuth));
        }

        // 6. Execute Update via CI4 Query Builder
        $db = Database::connect();
        $tableName = $this->app['tables']['user'];
        $db->table($tableName)
            ->where(['id' => $this->userData['id']])
            ->update($data);
    }

    /**
     * Update the current web service session.
     *
     * @param array $data Additional data to update in the session table
     * @return void
     */
    public function updateSession(array $data = []): void
    {
        if (empty($this->userData['sid'])) {
            return;
        }

        $data['changedon'] = date(self::DATE_TIME_FORMAT);
        $data['client_ip'] = $this->request->getIPAddress();

        $parentIdHeader = $this->request->getHeader('x-parent-id');
        $data['parent_id'] = $parentIdHeader ? $parentIdHeader->getValue() : 0;

        $data['last_method'] = $this->request->getServer('REQUEST_URI');
        $data['client_agent'] = substr($this->request->getUserAgent()->getAgentString() ?: '-', 0, 100);

        Database::connect()
            ->table($this->app['tables']['session'])
            ->where(['sid' => $this->userData['sid']])
            ->update($data);
    }


    private function logApiRequest(): void
    {
        $data = [
            'method' => $this->request->getMethod(),
            'uri'    => (string)$this->request->getUri(),
            'ip'     => $this->request->getIPAddress(),
            'headers'=> $this->request->getHeaders(),
            'body'   => $this->request->getJSON() ?: $this->request->getVar()
        ];
        log_message('debug', "API Request: " . json_encode($data));
    }

    private function getActionMapping(string $method): string
    {
        return match (strtolower($method)) {
            'post'   => 'CreateView',
            'put'    => 'EditView',
            'delete' => 'Delete',
            default  => 'DetailView',
        };
    }
}