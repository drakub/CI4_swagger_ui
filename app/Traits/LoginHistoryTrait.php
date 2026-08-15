<?php

namespace App\Traits;

use Config\Database;

trait LoginHistoryTrait
{
    /**
     * Save login history to the database.
     *
     * @param array $params ['status' => 'LBL_SIGNED_IN', ...]
     * @return void
     */
    protected function saveLoginHistory(array $params): void
    {
        $db = Database::connect();

        // table name from your app config/registry
        $tableName = $this->app['tables']['login_history'] ?? 'mfas_api_login_history';

        $db->table($tableName)->insert([
            'user_name' => $this->request->getJSONVar('username') ?? 'unknown',
            'login_time' => date('Y-m-d H:i:s'),
            'client_ip' => $this->request->getIPAddress(),
            'status' => $params['status'],
            'client_agent' => substr($this->request->getUserAgent()->getAgentString() ?: '-', 0, 255),
            'user_id' => $this->getUserData('id') ?? 0,
        ]);
    }
}