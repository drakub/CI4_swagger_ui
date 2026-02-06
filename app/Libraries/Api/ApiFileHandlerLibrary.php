<?php

namespace App\Libraries\Api;

use CodeIgniter\HTTP\RequestInterface;
use Exception;

class ApiFileHandlerLibrary
{
    /**
     * Handles a generic file upload operation for any module.
     *
     * @param RequestInterface $request
     * @param string $moduleName
     * @param string $actionName (e.g., 'Upload', 'Download', 'Attach')
     * @return array Response data
     * @throws Exception
     */
    public function handleUpload(RequestInterface $request, string $moduleName, string $actionName): array
    {
        // 1. Centralized Permission Check (Generic)
        // We reuse the ApiModulesLibrary to confirm module access
        helper('auth');
        if (!ApiModulesLibrary::checkModuleAccess($moduleName)) {
            throw new Exception("No access to module {$moduleName}", 403);
        }

        // 2. Validate the file input
        $file = $request->getFile('file');
        if (!$file || !$file->isValid() || $file->hasMoved()) {
            throw new Exception("Invalid file or upload error", 400);
        }

        // 3. Define a generic storage location
        // We use the module name to organize files
        $uploadPath = WRITEPATH . 'uploads/' . strtolower($moduleName);

        // Ensure directory exists
        if (!is_dir($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }

        // 4. Move the file
        $newName = $file->getRandomName();
        if ($file->move($uploadPath, $newName)) {
            // Log this event to the database using a model (recommended)
            return [
                'status' => 'success',
                'module' => $moduleName,
                'action' => $actionName,
                'file_id' => $newName,
                'original_name' => $file->getClientName()
            ];
        }

        throw new Exception("Failed to move uploaded file.", 500);
    }
}