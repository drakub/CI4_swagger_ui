<?php

namespace App\Mfas\Entities;

use CodeIgniter\Entity\Entity;

class RecordEntity extends Entity
{
    protected $module;
    protected $isNew = true;
    protected $changes = [];

    // Maps database columns to human-readable names if needed
    protected $datamap = [];
    protected $dates   = ['createdtime', 'modifiedtime'];
    protected $casts   = ['id' => 'integer'];

    /**
     * Replaces Vtiger_Record_Model::set()
     * CI4 Entities automatically track changes in the $hasChanged property.
     */
    public function set(string $key, $value = null)
    {
        if (!$this->isNew && $this->attributes[$key] !== $value) {
            $this->changes[$key] = $this->attributes[$key];
        }
        return parent::set($key, $value);
    }

    public function getName(): string
    {
        return $this->attributes['label'] ?? $this->getDisplayName();
    }

    protected function getDisplayName(): string
    {
        // Implement logic to concatenate name fields based on module
        return $this->attributes['name'] ?? 'Record: ' . $this->id;
    }
}