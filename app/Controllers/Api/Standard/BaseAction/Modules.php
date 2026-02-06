<?php

namespace App\Controllers\Api\Standard\BaseAction;

use App\Controllers\Api\ApiBaseController;

class Modules extends ApiBaseController
{
    /**
     * The Dispatcher calls preProcess() before the main HTTP verb method.
     */
    public function preProcess(): void
    {
        parent::preProcess();
    }

    /**
     * Handles the HTTP GET request.
     * Called automatically by your Dispatcher's $handler->$method() call.
     */
    public function get(): array
    {
        // In a real application, you would check the authenticated user (ApiRegistry::$userData)
        // and return only the modules they have access to.

        // Example data structure
        $availableModules = [
            'Contacts' => [
                'name' => 'Contacts',
                'label' => 'Contacts',
                'actions' => ['List', 'Detail', 'Edit']
            ],
            'Accounts' => [
                'name' => 'Accounts',
                'label' => 'Accounts',
                'actions' => ['List', 'Detail']
            ],
        ];

        return $availableModules;
    }
}