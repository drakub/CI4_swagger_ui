<?php

namespace App\Controllers\Api;

use App\Libraries\Api\ApiRegistry;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\RESTful\ResourceController;
use Exception;
use Psr\Log\LoggerInterface;

abstract class ApiBaseController extends ResourceController
{
    protected $helpers = ['auth', 'language'];

    /** @var array Holds user data retrieved by the Filter */
    protected array $userData = [];

    /** @var array Holds Current server details retrieved by the Filter */
    protected array $app;

    /**
     * initController runs automatically when a controller is loaded.
     * @throws Exception
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        parent::initController($request, $response, $logger);

        if ($request->getMethod() !== 'get' && $request->getHeaderLine('encrypted') === '1') {
            $rawInput = $request->getBody();

            $privateKeyPath = ROOTPATH . config('Api')->PRIVATE_KEY;
            $privateKey = openssl_pkey_get_private('file://' . $privateKeyPath);

            if (openssl_private_decrypt($rawInput, $decrypted, $privateKey, OPENSSL_PKCS1_OAEP_PADDING)) {
                // Overwrite the request body with decrypted data
                $request->setBody($decrypted);
            } else {
                throw new Exception('Decryption failed', 400);
            }
        }

        // Fetch data from our static Registry
        $this->app      = ApiRegistry::$app;
        $this->userData = ApiRegistry::$userData;

        // Log request if enabled (Replaces debugRequest)
        if (config('App')->apiLogAllRequests) {
            $this->logApiRequest();
        }

        // Run pre-processing like setting the language
        $this->preProcess();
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

    private function getAuthenticatedUserData(): array
    {
        // If you used the CI4 'auth' service or a custom registry:
        // return service('auth')->user();

        // OR if you want to keep it simple, check a static property
        // you set in your Filter:
        return array();
    }

    /**
     * Handles localization and environment setup.
     */
    protected function preProcess(): void
    {
        $lang = $this->getLanguage();
        service('language')->setLocale($lang); // Set CI4 locale
    }

    /**
     * Determines user language based on session or browser headers.
     */
    public function getLanguage(): string
    {
        if (!empty($this->userData['language'])) {
            return $this->userData['language'];
        }

        // Use CI4 built-in detection for 'Accept-Language' header
        return $this->request->getLocale();
    }

    /**
     * Updates the last activity time and IP in the session table.
     */
    public function updateSession(): void
    {
        if (empty($this->userData['sid'])) {
            return;
        }

        $db = \Config\Database::connect('webservice');
        $db->table('w_sessions')->where('id', $this->userData['sid'])->update([
            'changed'     => date('Y-m-d H:i:s'),
            'ip'          => $this->request->getIPAddress(),
            'last_method' => $this->request->getUri()->getPath(), // Current URL path
            'agent'       => substr($this->request->getUserAgent()->getAgentString(), 0, 100)
        ]);
    }

    /**
     * Handles encryption and logging before sending
     */
    protected function render(array $data, int $status = 200): ResponseInterface
    {
        // 1. Debug Logging (Replaces Response::debugResponse)
        if (config('App')->apiLogAllRequests ?? false) {
            $this->logRequest($data);
        }

        // 2. Encryption (Replaces Response::encryptData)
        if (config('Api')->ENCRYPT_DATA_TRANSFER && $status === 200) {
            $jsonData = json_encode($data);
            $publicKey = file_get_contents(ROOTPATH . config('Api')->PUBLIC_KEY);
            openssl_public_encrypt($jsonData, $encrypted, $publicKey, OPENSSL_PKCS1_OAEP_PADDING);

            return $this->response->setStatusCode($status)
                ->setHeader('Encrypted', '1')
                ->setBody(base64_encode($encrypted));
        }

        // 3. Standard JSON Response
        return $this->respond($data, $status);
    }

    private function logRequest($data): void
    {
        $log = "ID: " . service('request')->getIPAddress() . " | Data: " . json_encode($data);
        log_message('debug', $log);
    }
}