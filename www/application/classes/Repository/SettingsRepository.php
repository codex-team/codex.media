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
    public function findByName(string $name): ?Domain_Settings
    {
        $row = Dao_Settings::select()
            ->where('name', '=', $name)
            ->limit(1)
            ->execute();

        if (empty($row)) {
            return null;
        }

        return $this->hydrate($row);
    }

    /**
     * @return array<string, string>
     */
    public function findAllAsMap(): array
    {
        $rows = Dao_Settings::select()
            ->cached(Date::MINUTE * 30, 'settings')
            ->execute();

        $result = [];
        foreach ($rows ?: [] as $row) {
            $result[$row['name']] = (string)($row['value'] ?? '');
        }

        return $result;
    }

    /**
     * Inserts or updates a setting (upsert by `name`).
     */
    public function save(Domain_Settings $setting): void
    {
        $exists = $this->findByName($setting->name) !== null;

        if ($exists) {
            Dao_Settings::update()
                ->where('name', '=', $setting->name)
                ->set('value', $setting->value)
                ->set('label', $setting->label)
                ->clearcache('settings')
                ->execute();
        } else {
            Dao_Settings::insert()
                ->set('name', $setting->name)
                ->set('value', $setting->value)
                ->set('label', $setting->label)
                ->clearcache('settings')
                ->execute();
        }
    }

    public function delete(string $name): void
    {
        Dao_Settings::delete()
            ->where('name', '=', $name)
            ->clearcache('settings')
            ->execute();
    }

    private function hydrate(array $row): Domain_Settings
    {
        return new Domain_Settings([
            'name' => (string)$row['name'],
            'value' => (string)($row['value'] ?? ''),
            'label' => $row['label'] ?? null,
        ]);
    }
}