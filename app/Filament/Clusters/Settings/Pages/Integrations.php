<?php

namespace App\Filament\Clusters\Settings\Pages;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\TextInput;
use App\Filament\Clusters\Settings\SettingsCluster;
use App\Settings\IntegrationSettings;
use Filament\Forms;
use Filament\Pages\SettingsPage;

class Integrations extends SettingsPage
{
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string $settings = IntegrationSettings::class;

    protected static ?string $cluster = SettingsCluster::class;

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('OpenAI')
                    ->schema([
                        Toggle::make(name: 'openai_active')
                            ->label(label: 'Active')
                            ->inline(condition: false)
                            ->offColor(color: 'danger'),
                        TextInput::make(name: 'openai_key')
                            ->label(label: 'Key')
                            ->password()
                            ->revealable()
                    ])
            ]);
    }
}
