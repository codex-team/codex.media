<?php
declare(strict_types=1);

/**
 * Domain entity for site settings.
 *
 * Pure data object with no dependencies on DAO, Model, or Controller.
 */
class Domain_Settings
{
    public ?int $id = null;
    public string $key = '';
    public string $value = '';

    public function __construct(array $data = [])
    {
        foreach ($data as $key => $value) {
            if (property_exists($this, $key)) {
                $this->$key = $value;
            }
        }
    }
}