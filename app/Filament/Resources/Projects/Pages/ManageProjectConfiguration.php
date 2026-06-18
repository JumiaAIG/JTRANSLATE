<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Filament\Resources\Projects\ProjectResource;
use App\Models\ExportConfiguration;
use App\Models\Project;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Colors\Color;

class ManageProjectConfiguration extends Page implements HasSchemas
{
    use InteractsWithSchemas;
    use InteractsWithRecord;

    protected static string $resource = ProjectResource::class;

    protected string $view = 'filament.resources.project-resource.pages.manage-project-configuration';

    public ?array $data = [];

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);

        $this->form->fill([
            'fallback_behavior' => $this->record->fallback_behavior ?? 'inherit',
            'missing_translation_behavior' => $this->record->missing_translation_behavior ?? 'show_key',
            'default_export_format' => $this->record->default_export_format ?? 'json',
        ]);
    }

    public function getBreadcrumbs(): array
    {
        return [
            ProjectResource::getUrl() => 'Projects',
            $this->record->name,
            'Configuration',
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Translation Fallback Settings')
                    ->description('Configure how missing translations should be handled.')
                    ->schema([
                        Select::make('fallback_behavior')
                            ->label('Fallback Behavior')
                            ->helperText('When a translation is missing, what should be used instead?')
                            ->options(Project::FALLBACK_BEHAVIORS)
                            ->native(false)
                            ->required(),
                        Select::make('missing_translation_behavior')
                            ->label('Missing Translation Display')
                            ->helperText('If no translation or fallback is found, what should be displayed?')
                            ->options(Project::MISSING_TRANSLATION_BEHAVIORS)
                            ->native(false)
                            ->required(),
                    ])
                    ->columns(2),

                Section::make('Export Settings')
                    ->description('Configure default export behavior.')
                    ->schema([
                        Select::make('default_export_format')
                            ->label('Default Export Format')
                            ->helperText('The default format when exporting translations.')
                            ->options(ExportConfiguration::FORMATS)
                            ->native(false)
                            ->required(),
                    ])
                    ->columns(1),
            ])
            ->statePath('data');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->color(Color::Neutral)
                ->url(ProjectResource::getUrl()),
        ];
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label('Save Configuration')
                ->submit('save'),
        ];
    }

    public function save(): void
    {
        $data = $this->form->getState();

        $this->record->update([
            'fallback_behavior' => $data['fallback_behavior'],
            'missing_translation_behavior' => $data['missing_translation_behavior'],
            'default_export_format' => $data['default_export_format'],
        ]);

        Notification::make()
            ->title('Configuration saved')
            ->success()
            ->send();
    }
}
