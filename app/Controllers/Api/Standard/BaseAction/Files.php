<?php

namespace App\Controllers\Api\Standard\BaseAction;

use App\Controllers\Api\ApiBaseController;
use App\Libraries\Api\ApiFileHandlerLibrary;
use Exception;

class Files extends ApiBaseController
{
    protected array $allowedMethods = ['PUT', 'GET'];
    protected ApiFileHandlerLibrary $fileHandlerLibrary;

    public function __construct()
    {
        $this->fileHandlerLibrary = new ApiFileHandlerLibrary();
    }

    /**
     * @throws Exception
     */
    public function put()
    {
        $moduleName = $this->request->getVar('moduleName');
        $actionName = $this->request->getVar('actionName'); // e.g., 'Upload'

        if (!$moduleName || !$actionName) {
            throw new Exception('Invalid API parameters', 405);
        }

        // Use the generic library method instead of dynamic class resolution
        $result = $this->fileHandlerLibrary->handleUpload($this->request, $moduleName, $actionName);

        return $this->respond([
            'status' => 1,
            'result' => $result
        ]);
    }
}