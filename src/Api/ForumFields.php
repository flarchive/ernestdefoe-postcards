<?php

namespace ErnestDefoe\Postcards\Api;

use ErnestDefoe\Postcards\Cover\CoverStore;
use ErnestDefoe\Postcards\Settings;
use Flarum\Api\Schema;
use Flarum\Settings\SettingsRepositoryInterface;

/**
 * `postcards` on the forum: every setting the cards need, typed, plus the
 * default cover's URL. One attribute instead of sixteen.
 */
class ForumFields
{
    public function __construct(
        private SettingsRepositoryInterface $settings,
        private CoverStore $covers,
    ) {
    }

    public function __invoke(): array
    {
        return [
            Schema\Arr::make('postcards')->get(fn () => $this->config()),
        ];
    }

    /** @return array<string, mixed> */
    private function config(): array
    {
        $config = [];

        foreach (Settings::KEYS as $key => $type) {
            $value = (string) $this->settings->get(Settings::PREFIX.$key);

            $config[$key] = match ($type) {
                'int' => (int) $value,
                'bool' => $value === '1',
                default => $value,
            };
        }

        $config['defaultCover'] = $this->covers->url((string) $this->settings->get(CoverStore::DEFAULT_KEY) ?: null);

        return $config;
    }
}
