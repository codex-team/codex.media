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

    public function get(string $name): ?string
    {
        $setting = $this->settingsRepository->findByName($name);
        return $setting?->value;
    }

    public function set(string $name, string $value, ?string $label = null): void
    {
        $setting = $this->settingsRepository->findByName($name);
        if ($setting === null) {
            $setting = new Domain_Settings(['name' => $name, 'value' => $value, 'label' => $label]);
        } else {
            $setting->value = $value;
            if ($label !== null) {
                $setting->label = $label;
            }
        }
        $this->settingsRepository->save($setting);
    }
}