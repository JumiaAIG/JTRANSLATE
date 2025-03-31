<?php

namespace App\Filament\Clusters\Settings\Pages;

use App\Filament\Clusters\Settings;
use App\Settings\IntegrationSettings;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Pages\SettingsPage;

class Integrations extends SettingsPage
{
    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string $settings = IntegrationSettings::class;

    protected static ?string $cluster = Settings::class;

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('OpenAI')
                    ->schema([
                        Forms\Components\Toggle::make(name: 'openai_active')
                            ->label(label: 'Active')
                            ->inline(condition: false)
                            ->offColor(color: 'danger'),
                        Forms\Components\TextInput::make(name: 'openai_key')
                            ->label(label: 'Key')
                            ->password()
                            ->revealable()
                    ])
            ]);
    }
}
