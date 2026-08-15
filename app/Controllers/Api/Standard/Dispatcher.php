<?php
/**
 * Routes {container}/{module}/{action} URLs to the matching handler class, with generic BaseModule/BaseAction fallbacks for modules without a dedicated action.
 *
 * @package   MFAS
 * @copyright Copyright (c) 2026 Draku Job. All rights reserved.
 * @license   Proprietary - not licensed for redistribution
 * @author    Job Draku <jobdraku497@gmail.com>
 */

namespace App\Controllers\Api\Standard;

use App\Controllers\Api\ApiBaseController;
use App\Libraries\Api\ApiRegistry;
use App\Libraries\AppUser;


class Dispatcher extends ApiBaseController
{
    /**
     * The main entry point for all API requests
     * Example URL: /api/webservice/Accounts/GetModules
     */
    public function index($container = '', $module = '', $action = '')
    {
        if (empty($container) || empty($action)) {
            return $this->fail('Invalid API request structure', 404);
        }

        try {
            // 1. Resolve Class Name
            $handlerClass = $this->resolveHandler($container, $module, $action);

            // 2. Instantiate the Action class
            $handler = new $handlerClass();

            // 3. Inject current context (Use null coalescing to avoid errors if filter didn't run)
            $handler->request    = $this->request;
            $handler->app        = ApiRegistry::$app ?? [];
            $handler->userData   = ApiRegistry::$userData ?? [];
            $handler->moduleName = $module; // lets generic BaseModule/BaseAction handlers know which module was requested
            if (!empty($handler->userData['id'])) {
                AppUser::setCurrentUserId($handler->userData['user_id']);
            }
            $handler->setAllUserData(ApiRegistry::$userData ?? []);

            // 4. Run Pre-Process and Action. SKIP preProcess if we are it is a login request
            // TODO: Do not run preProcess for login request
            $handler->preProcess();

            // Call the method matching the HTTP Verb (get, post, etc.)
            $method = strtolower($this->request->getMethod());
            if (!method_exists($handler, $method)) {
                return $this->fail("Method {$method} not supported for this action", 405);
            }

            $result = $handler->$method();

            // 5. Unified Response
            return $this->respond([
                'status' => 1,
                'result' => $result
            ]);

        } catch (\Exception $e) {
            return $this->fail($e->getMessage(), $e->getCode() ?: 400);
        }
    }

    /**
     * Maps to: Api\{Container}\{Module|BaseModule|BaseAction}\{Action}
     * @throws \Exception
     */
    private function resolveHandler($container, $module, $action): string
    {
        $type = ucfirst($container);

        $classes = [
            "\\App\\Controllers\\Api\\{$type}\\{$module}\\{$action}",
            "\\App\\Controllers\\Api\\{$type}\\BaseModule\\{$action}",
            "\\App\\Controllers\\Api\\{$type}\\BaseAction\\{$action}"
        ];

        foreach ($classes as $className) {
            if (class_exists($className)) {
                return $className;
            }
        }

        throw new \Exception("Action [{$action}] not found", 404);
    }
}