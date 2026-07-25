<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database;

class ApiSessionGC extends BaseCommand
{
    protected $group       = 'ArdenTechnology';
    protected $name        = 'api:gc';
    protected $description = 'Deletes expired API sessions from the database.';

    public function run(array $params)
    {
        CLI::write('Starting API Session Garbage Collection...', 'yellow');

        $db = Database::connect('webservice');

        // 1. Define Expiry Threshold (e.g., 24 hours for hard delete)
        $lifetime = 86400;
        $expiredDate = date('Y-m-d H:i:s', time() - $lifetime);

        // 2. Execute Delete
        // Adjust table name based on your Registry/Config
        $builder = $db->table('w_tokens_session');
        $builder->where('changed <', $expiredDate);
        $builder->delete();

        $rowsAffected = $db->affectedRows();

        if ($rowsAffected > 0) {
            CLI::write("Success: Removed $rowsAffected expired sessions.", 'green');
        } else {
            CLI::write("No expired sessions found.", 'white');
        }
    }
}