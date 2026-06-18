<?php

namespace App\Filament\Resources\Projects\Pages;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\TextInput;
use App\Filament\Resources\Projects\ProjectResource;
use App\Models\Locale;
use App\Models\ProjectLanguages;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Tables;
use Filament\Resources\Pages\Page;
use Filament\Support\Colors\Color;
use Illuminate\Database\Eloquent\Builder;

class ManageProjectLanguages extends Page implements HasTable
{
    use InteractsWithTable;
    use InteractsWithRecord;

    protected static string $resource = ProjectResource::class;

    protected string $view = 'filament.resources.project-resource.pages.manage-project-languages';

    public function mount(int | string $record): void
    {
        $this->record = $this->resolveRecord($record);
    }

    public function getBreadcrumbs(): array
    {
        return [
            ProjectResource::getUrl() => 'Projects', // Root Project link
            $this->record->name, // Name of project
            'Languages', // Current page
        ];
    }

    // Table definition
    protected function getTableQuery()
    {
        return ProjectLanguages::query()
            ->where('project_id', $this->record->id)
            ->with(['locale', 'inheritLocale.locale']);
    }

    protected function getFormModel(): string
    {
        return ProjectLanguages::class;
    }

    protected function isTablePaginationEnabled(): bool
    {
        return false;
    }

    protected function getDefaultTableSortColumn(): ?string
    {
        return 'locale_id';
    }

    protected function getDefaultTableSortDirection(): ?string
    {
        return 'asc';
    }

    protected function getTableColumns(): array
    {
        return [
            TextColumn::make(name: 'id')
                ->label('ID')
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('language_display')
                ->label('Language')
                ->state(function ($record) {
                    if (! $record->locale) {
                        return null;
                    }

                    if ($record->suffix_code != '') {
                        return $record->locale->name . ' (' . $record->suffix_name .  ') - ' . $record->locale->locale . '_' . $record->suffix_code;
                    }

                    return $record->locale->name . ' - ' . $record->locale->locale;
                }),
            TextColumn::make('inherits_from_display')
                ->label('Inherits from')
                ->placeholder(placeholder: 'No inheritance.')
                ->state(function ($record) {
                    if (! $record->inheritLocale || ! $record->inheritLocale->locale) {
                        return null;
                    }

                    $inherited = $record->inheritLocale;
                    if ($inherited->suffix_code != '') {
                        return $inherited->locale->name . ' (' . $inherited->suffix_name .  ') - ' . $inherited->locale->locale . '_' . $inherited->suffix_code;
                    }

                    return $inherited->locale->name . ' - ' . $inherited->locale->locale;
                }),
            TextColumn::make(name: 'created_at')
                ->label('Created At')
                ->dateTime()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make(name: 'updated_at')
                ->label('Updated At')
                ->dateTime()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true)
        ];
    }

    protected function getTableFilters(): array
    {
        return [
            TrashedFilter::make(),
        ];
    }

    protected function getTableActions(): array
    {
        return [
            EditAction::make()
                ->modalHeading('Edit Language')
                ->schema($this->addEditLanguageForm()),
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    protected function getTableBulkActions(): array
    {
        return [
            BulkActionGroup::make([
                DeleteBulkAction::make(),
                ForceDeleteBulkAction::make(),
                RestoreBulkAction::make(),
            ]),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->color(Color::Neutral)
                ->url(ProjectResource::getUrl()),
            Action::make('create')
                ->label('New Language')
                ->modalHeading('New Language')
                ->form($this->addEditLanguageForm())
                ->action(function (array $data): void {
                    ProjectLanguages::create($data);
                }),
        ];
    }

    private function addEditLanguageForm(): array
    {
        // @TODO Implement a validation for unique pair of project_id and locale_id
        // @TODO Add helper text to form fields

        return [
            Hidden::make('project_id')
                ->default($this->record->id),
            Select::make('locale_id')
                ->label('Language')
                ->options(
                    Locale::all()->mapWithKeys(function ($locale) {
                        return [$locale->id => "{$locale->name} - {$locale->locale}"];
                    })->toArray()
                )
                ->native(false)
                ->optionsLimit(1000)
                ->searchable()
                ->required()
                ->columnSpanFull(),
            Select::make(name: 'inherit_locale_id')
                ->label('Inherits from')
                ->options(
                    ProjectLanguages::all()->mapWithKeys(function ($projectLanguages) {
                        if ($projectLanguages->suffix_code != '') {
                            return [$projectLanguages->id => "{$projectLanguages->locale->name} ({$projectLanguages->suffix_name}) - {$projectLanguages->locale->locale}_{$projectLanguages->suffix_code}"];
                        }

                        return [$projectLanguages->id => "{$projectLanguages->locale->name} - {$projectLanguages->locale->locale}"];
                    })->toArray()
                )
                ->native(false),
            Checkbox::make('custom_language')
                ->label('Custom Language?')
                ->reactive()
                // Set checkbox state based on whether extra fields have values in DB
                ->afterStateHydrated(function ($component, $state, $record) {
                    if ($record && ($record->suffix_name || $record->suffix_code)) {
                        $component->state(true); // Check the box if editing and fields are filled
                    }
                }),
            TextInput::make('suffix_name')
                ->label('Suffix Name')
                ->visible(fn ($get) => $get('custom_language'))
                ->required(fn ($get) => $get('custom_language')),
            TextInput::make('suffix_code')
                ->label('Suffix Code')
                ->visible(fn ($get) => $get('custom_language'))
                ->required(fn ($get) => $get('custom_language')),
        ];
    }
}
