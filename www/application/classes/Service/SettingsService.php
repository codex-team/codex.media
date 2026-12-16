<?php
declare(strict_types=1);

/**
 * Service for settings business logic.
 *
 * Orchestrates Domain_Settings and Repository_SettingsRepository.
 * No direct DAO access, no cross-model dependencies.
 */
class Service_SettingsService
{
    private Repository_SettingsRepository $settingsRepository;

    public function __construct()
    {
        $this->settingsRepository = new Repository_SettingsRepository();
    }

    /**
     * @return array<string, string>
     */
    public function getAll(): array
    {
        return $this->settingsRepository->findAllAsMap();
    }

    public function get(string $key): ?string
    {
        $setting = $this->settingsRepository->findByKey($key);
        return $setting?->value;
    }

    public function set(string $key, string $value): void
    {
        $setting = $this->settingsRepository->findByKey($key);
        if ($setting === null) {
            $setting = new Domain_Settings(['key' => $key, 'value' => $value]);
        } else {
            $setting->value = $value;
        }
        $this->settingsRepository->save($setting);
    }
}