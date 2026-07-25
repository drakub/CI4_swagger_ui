<?php

namespace App\Models;

use App\Mfas\Entities\RecordEntity;
use App\Models\Traits\HasAccessTrait;
use CodeIgniter\Model;

class RecordModel extends Model
{
    use HasAccessTrait; // Inject the generator logic

    protected $table      = 'vtiger_crmentity'; // Default base table
    protected $primaryKey = 'crmid';
    protected $returnType = RecordEntity::class;
    protected $useTimestamps = true;
    protected $createdField  = 'createdtime';
    protected $updatedField  = 'modifiedtime';

    /**
     * CI4 equivalent of Vtiger_Record_Model::getInstanceById
     */
    public function getInstanceById(int $id, string $moduleName)
    {
        // 1. Determine the table for the module (e.g., vtiger_contactdetails)
        $table = $this->getModuleTable($moduleName);

        // 2. Build the join query
        return $this->db->table($this->table)
            ->join($table, "$table.$this->primaryKey = $this->table.crmid")
            ->where('crmid', $id)
            ->where('setype', $moduleName)
            ->get()
            ->getCustomRowObject(0, RecordEntity::class);
    }

    /**
     * CI4 version of check permissions (using a library)
     */
    public function isViewable(int $id): bool
    {
        $authorize = \Config\Services::authorization(); // If using Shield/Custom Auth
        return $authorize->hasPermission('record.view', $id);
    }

    public function changeState(int $id, string $state = 'Trash')
    {
        $deleted = ($state === 'Trash') ? 1 : 0;
        return $this->update($id, ['deleted' => $deleted]);
    }

    private function getModuleTable(string $moduleName)
    {
        // Logic to map 'Accounts' -> 'vtiger_account' etc.
        return 'vtiger_' . strtolower($moduleName);
    }
}