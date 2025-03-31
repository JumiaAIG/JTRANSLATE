<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class IntegrationSettings extends Settings
{
    /**
     * @var bool
     */
    public bool $openai_active;

    /**
     * @var string|null
     */
    public ?string $openai_key;

    /**
     * @return string
     */
    public static function group(): string
    {
        return 'integration';
    }

    /**
     * @return string[]
     */
    public static function encrypted(): array
    {
        return [
            'openai_key'
        ];
    }
}
