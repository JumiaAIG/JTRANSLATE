<?php

namespace App\Filament\Resources\Projects\Pages;

use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\RichEditor;
use Filament\Forms;
use App\Models\Keys;
use Filament\Tables;
use Filament\Actions;
use App\Models\KeyTranslations;
use App\Models\ProjectLanguages;
use Filament\Resources\Pages\Page;
use Filament\Support\Colors\Color;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use App\Filament\Resources\Projects\ProjectResource;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;

class ManageProjectTranslations extends Page implements HasTable
{
    use InteractsWithTable;
    use InteractsWithRecord;

    protected static string $resource = ProjectResource::class;

    protected string $view = 'filament.resources.project-resource.pages.manage-project-translations';

    public function mount(int | string $record): void
    {
        $this->record = $this->resolveRecord($record);
    }

    public function getBreadcrumbs(): array
    {
        return [
            ProjectResource::getUrl() => 'Projects', // Root Project link
            $this->record->name, // Name of project
            'Translations', // Current page
        ];
    }

    // Table definition
    protected function getTableQuery()
    {
        $defaultProjectLanguageId = $this->tableFilters['key_translations.project_language_id'] ?? $this->record->source_language_id;

        if (!empty($this->tableFilters)) {
            //dd($this->tableFilters);
            //$defaultProjectLanguageId = 7;
        }
//dd($this->tableFilters);
        $query = Keys::query()
            //->leftJoin('key_translations', 'key_translations.key_id', '=', 'keys.id')
            ->leftJoin('key_translations', function ($join) use ($defaultProjectLanguageId) {
                $join->on('key_translations.key_id', '=', 'keys.id')
                    ->where('key_translations.project_language_id', '=', $defaultProjectLanguageId);
            })
            ->where('project_id', $this->record->id)
            ->select('keys.id as id', 'keys.key', DB::raw("COALESCE(`key_translations`.`translation`, '') as translation"));
        //dd($query->get());
        //dd($query->get());

        return $query;
    }

    protected function isTablePaginationEnabled(): bool
    {
        return true;
    }
/*
    protected function getDefaultTableSortColumn(): ?string
    {
        return 'id';
    }

    protected function getDefaultTableSortDirection(): ?string
    {
        return 'asc';
    }
*/
    protected function getTableColumns(): array
    {
        return [
            TextColumn::make(name: 'id')
                ->label('ID')
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('key')
                ->searchable()
                ->sortable(),
            /*
            Tables\Columns\TextColumn::make('translations.translation')
                //->label('Translation')
                ->formatStateUsing(function ($state) {
                    // Use regex to wrap placeholders in a span with a blue color
                    return preg_replace(
                        '/(\{[^}]+\})/',
                        '<span style="color: #06b6d4;">$1</span>',
                        e($state)
                    );
                })
                ->html(),
            */
            TextColumn::make('translation')
                ->formatStateUsing(function ($state) {
                        // Use regex to wrap placeholders in a span with a blue color
                        return preg_replace(
                            '/(\{[^}]+\})/',
                            '<span style="color: #06b6d4;">$1</span>',
                            e($state)
                        );
                    })
                    ->html(),
            TextColumn::make('instructions')
                ->placeholder(placeholder: 'No instructions.'),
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
            SelectFilter::make('key_translations.project_language_id')
                ->native(false)
                ->options(
                    ProjectLanguages::where('project_id', $this->record->id)->get()->mapWithKeys(function ($projectLanguages) {
                        if ($projectLanguages->suffix_code != '') {
                            return [$projectLanguages->id => "{$projectLanguages->locale->name} ({$projectLanguages->suffix_name}) - {$projectLanguages->locale->locale}_{$projectLanguages->suffix_code}"];
                        }

                        return [$projectLanguages->id => "{$projectLanguages->locale->name} - {$projectLanguages->locale->locale}"];
                    })->toArray()
                )
        ];
    }

/*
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
*/
/*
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
*/
    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->color(Color::Neutral)
                ->url(ProjectResource::getUrl()),
            CreateAction::make()
                ->label('New Key')
                ->modalHeading('New Key')
                ->createAnother(false)
                ->schema($this->addEditLanguageForm())
                ->action(function (array $data): void {
                    $newKey = Keys::create($data);
                    $data['key_id'] = $newKey->id;
                    KeyTranslations::create($data);
                }),
        ];
    }

    private function addEditLanguageForm(): array
    {
        // @TODO Implement a validation for unique pair of project_id and key
        // @TODO Add helper text to form fields

        return [
            Tabs::make('Tabs')
                ->tabs([
                    Tab::make('Source')
                        ->schema([
                            Hidden::make('project_id')
                                ->default($this->record->id),
                            TextInput::make('key')
                                ->required(),
                            Hidden::make('project_language_id')
                                ->default($this->record->source_language_id),
                            TextInput::make('translation')
                                ->required(),
                            RichEditor::make('instructions')
                        ]),
                    Tab::make('Other Languages')
                        ->schema(
                            $this->otherLanguageTranslations($this->record->id)
                        ),
                ])
        ];
    }

    private function otherLanguageTranslations($projectId): array
    {
        $otherLangs = [];

         $projectLanguages = ProjectLanguages::where('project_id', $projectId)->get();

         foreach ($projectLanguages as $projectLanguage) {
             $otherLangs[] = TextInput::make($projectLanguage->locale->locale);
         }

         return $otherLangs;
    }
}
