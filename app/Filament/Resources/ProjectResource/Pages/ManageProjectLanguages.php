<?php

namespace App\Filament\Resources\ProjectResource\Pages;

use App\Filament\Resources\ProjectResource;
use App\Models\Locale;
use App\Models\ProjectLanguages;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Tables;
use Filament\Resources\Pages\Page;
use Filament\Support\Colors\Color;
use Illuminate\Database\Eloquent\Builder;

class ManageProjectLanguages extends Page implements Tables\Contracts\HasTable
{
    use Tables\Concerns\InteractsWithTable;
    use InteractsWithRecord;

    protected static string $resource = ProjectResource::class;

    protected static string $view = 'filament.resources.project-resource.pages.manage-project-languages';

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
            ->leftJoin('locales', 'locales.id', '=', 'project_languages.locale_id')
            ->select('project_languages.*');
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
            Tables\Columns\TextColumn::make(name: 'id')
                ->label('ID')
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
            Tables\Columns\TextColumn::make('locale')
                ->label('Language')
                ->sortable()
                ->formatStateUsing(function ($state, $record) {
                    if ($record->suffix_code != '') {
                        return $state->name . ' (' . $record->suffix_name .  ') - ' . $state->locale . '_' . $record->suffix_code;
                    }

                    return $state->name . ' - ' . $state->locale;
                }),
            Tables\Columns\TextColumn::make('inheritLocale')
                ->label('Inherits from')
                ->placeholder(placeholder: 'No inheritance.')
                ->formatStateUsing(function ($state) {
                    if ($state->suffix_code != '') {
                        return $state->locale->name . ' (' . $state->suffix_name .  ') - ' . $state->locale->locale . '_' . $state->suffix_code;
                    }

                    return $state->locale->name . ' - ' . $state->locale->locale;
                }),
            Tables\Columns\TextColumn::make(name: 'created_at')
                ->label('Created At')
                ->dateTime()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
            Tables\Columns\TextColumn::make(name: 'updated_at')
                ->label('Updated At')
                ->dateTime()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true)
        ];
    }

    protected function getTableFilters(): array
    {
        return [
            Tables\Filters\TrashedFilter::make(),
        ];
    }

    protected function getTableActions(): array
    {
        return [
            Tables\Actions\EditAction::make()
                ->modalHeading('Edit Language')
                ->form($this->addEditLanguageForm()),
            Tables\Actions\DeleteAction::make(),
            Tables\Actions\ForceDeleteAction::make(),
            Tables\Actions\RestoreAction::make(),
        ];
    }

    protected function getTableBulkActions(): array
    {
        return [
            Tables\Actions\BulkActionGroup::make([
                Tables\Actions\DeleteBulkAction::make(),
                Tables\Actions\ForceDeleteBulkAction::make(),
                Tables\Actions\RestoreBulkAction::make(),
            ]),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('back')
                ->color(Color::Neutral)
                ->url(ProjectResource::getUrl()),
            Actions\CreateAction::make()
                ->label('New Language')
                ->modalHeading('New Language')
                ->createAnother(false)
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
            Forms\Components\Hidden::make('project_id')
                ->default($this->record->id),
            Forms\Components\Select::make('locale_id')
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
            Forms\Components\Select::make(name: 'inherit_locale_id')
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
            Forms\Components\Checkbox::make('custom_language')
                ->label('Custom Language?')
                ->reactive()
                // Set checkbox state based on whether extra fields have values in DB
                ->afterStateHydrated(function ($component, $state, $record) {
                    if ($record && ($record->suffix_name || $record->suffix_code)) {
                        $component->state(true); // Check the box if editing and fields are filled
                    }
                }),
            Forms\Components\TextInput::make('suffix_name')
                ->label('Suffix Name')
                ->visible(fn ($get) => $get('custom_language'))
                ->required(fn ($get) => $get('custom_language')),
            Forms\Components\TextInput::make('suffix_code')
                ->label('Suffix Code')
                ->visible(fn ($get) => $get('custom_language'))
                ->required(fn ($get) => $get('custom_language')),
        ];
    }
}
