<?php
declare(strict_types=1);

/**
 * Repository for Domain_Settings persistence.
 *
 * Handles all database operations for settings.
 * No business logic, no cross-entity dependencies.
 */
class Repository_SettingsRepository
{
    private Dao_Settings $dao;

    public function __construct()
    {
        $this->dao = new Dao_Settings();
    }

    public function findById(int $id): ?Domain_Settings
    {
        $row = $this->dao->find($id);
        if ($row === null) {
            return null;
        }
        return $this->hydrate($row);
    }

    public function findByKey(string $key): ?Domain_Settings
    {
        $rows = $this->dao->builder()
            ->where('key', '=', $key)
            ->limit(1)
            ->find_all();
        if (empty($rows)) {
            return null;
        }
        return $this->hydrate($rows[0]);
    }

    /**
     * @return array<string, string>
     */
    public function findAllAsMap(): array
    {
        $rows = $this->dao->builder()->find_all();
        $result = [];
        foreach ($rows as $row) {
            $result[$row['key']] = (string)$row['value'];
        }
        return $result;
    }

    public function save(Domain_Settings $setting): void
    {
        $data = [
            'key' => $setting->key,
            'value' => $setting->value,
        ];

        if ($setting->id === null) {
            $this->dao->insert($data);
            $setting->id = (int)$this->dao->lastInsertId();
        } else {
            $this->dao->builder()->where('id', '=', $setting->id)->update($data);
        }
    }

    public function delete(int $id): void
    {
        $this->dao->builder()->where('id', '=', $id)->delete();
    }

    /**
     * @return array<string, mixed>
     */
    private function hydrate(array $row): Domain_Settings
    {
        return new Domain_Settings([
            'id' => (int)$row['id'],
            'key' => (string)$row['key'],
            'value' => (string)$row['value'],
        ]);
    }
}