<?php

namespace App\Models\Traits;

use App\Libraries\AppUser;

trait HasAccessTrait
{
    /**
    * Replicates the QueryGenerator logic within the Model lifecycle
    */
    public function secure(): self
    {
        print_r("Has Access Trait");
        $user = AppUser::getCurrentUserModel();

        // 1. Join with crmentity (assuming standard CRM table structure)
        $this->join('vtiger_crmentity', "vtiger_crmentity.crmid = {$this->table}.{$this->primaryKey}");
        $this->where('vtiger_crmentity.deleted', 0);

        // 2. Apply Security if not Admin
        if (!$user->isAdmin()) {
            $members = $user->getMemberStructure();
            // Map 'Users:1' -> 1
            $allowedIds = array_map(fn($m) => explode(':', $m)[1], $members);

            $this->whereIn('vtiger_crmentity.smownerid', $allowedIds);
        }
        return $this;
    }
}