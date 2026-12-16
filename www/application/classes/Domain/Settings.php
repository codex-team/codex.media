<?php
declare(strict_types=1);

/**
 * Domain entity for site settings.
 *
 * Pure data object with no dependencies on DAO, Model, or Controller.
 */
class Domain_Settings
{
    /**
     * The `settings` table has no id column; `name` is the primary key.
     */
    public string $name = '';
    public string $value = '';
    public ?string $label = null;

    public function __construct(array $data = [])
    {
        foreach ($data as $key => $value) {
            if (property_exists($this, $key)) {
                $this->$key = $value;
            }
        }
    }
}