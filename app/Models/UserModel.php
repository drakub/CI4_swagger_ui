<?php
/**
 * CI4 model backing the mfas_users table.
 *
 * @package   MFAS
 * @copyright Copyright (c) 2026 Draku Job. All rights reserved.
 * @license   Proprietary - not licensed for redistribution
 * @author    Job Draku <jobdraku497@gmail.com>
 */

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table            = 'mfas_users';
    protected $primaryKey       = 'user_id';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = false;
}