<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Filament\Resources\Projects\ProjectResource;
use App\Models\KeyLabel;
use App\Models\Keys;
use App\Models\KeyTranslations;
use App\Models\ProjectLanguages;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Colors\Color;
use Filament\Tables\Actions\Action as TableAction;
use Filament\Tables\Actions\ActionGroup;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;

class ManageProjectTranslations extends Page implements HasTable
{
    use InteractsWithTable;
    use InteractsWithRecord;

    protected static string $resource = ProjectResource::class;

    protected string $view = 'filament.resources.project-resource.pages.manage-project-translations';

    public ?int $selectedLanguageId = null;

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->selectedLanguageId = $this->record->source_language_id;
    }

    public function getBreadcrumbs(): array
    {
        return [
            ProjectResource::getUrl() => 'Projects',
            $this->record->name,
            'Translations',
        ];
    }

    protected function getTableQuery()
    {
        // Get the selected language ID from filters or use source language
        $languageId = $this->tableFilters['language']['value'] ?? $this->selectedLanguageId ?? $this->record->source_language_id;

        return Keys::query()
            ->where('keys.project_id', $this->record->id)
            ->leftJoin('key_translations', function ($join) use ($languageId) {
                $join->on('key_translations.key_id', '=', 'keys.id')
                    ->where('key_translations.project_language_id', '=', $languageId)
                    ->whereNull('key_translations.deleted_at');
            })
            ->select([
                'keys.id',
                'keys.key',
                'keys.instructions',
                'keys.status as key_status',
                'keys.created_at',
                'keys.updated_at',
                'key_translations.id as translation_id',
                'key_translations.translation',
                'key_translations.status as translation_status',
                'key_translations.is_machine_translated',
            ]);
    }

    protected function getFormModel(): string
    {
        return Keys::class;
    }

    protected function isTablePaginationEnabled(): bool
    {
        return true;
    }

    protected function getTableColumns(): array
    {
        // Check if selected language is RTL
        $selectedLanguage = ProjectLanguages::find($this->selectedLanguageId ?? $this->record->source_language_id);
        $isRtl = $selectedLanguage?->isRtl() ?? false;

        return [
            TextColumn::make('id')
                ->label('ID')
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('key')
                ->label('Key')
                ->searchable()
                ->sortable()
                ->copyable()
                ->copyMessage('Key copied'),
            TextColumn::make('translation')
                ->label('Translation')
                ->formatStateUsing(function ($state) {
                    if (empty($state)) {
                        return new HtmlString('<span class="text-gray-400 italic">No translation</span>');
                    }
                    // Highlight placeholders in cyan
                    return new HtmlString(preg_replace(
                        '/(\{[^}]+\})/',
                        '<span style="color: #06b6d4;">$1</span>',
                        e($state)
                    ));
                })
                ->html()
                ->extraAttributes($isRtl ? ['dir' => 'rtl', 'class' => 'text-right'] : [])
                ->wrap(),
            TextColumn::make('translation_status')
                ->label('Status')
                ->badge()
                ->color(fn (?string $state): string => match ($state) {
                    'draft' => 'gray',
                    'translated' => 'info',
                    'reviewed' => 'warning',
                    'published' => 'success',
                    default => 'gray',
                })
                ->formatStateUsing(fn (?string $state): string => $state ? ucfirst($state) : 'None'),
            TextColumn::make('is_machine_translated')
                ->label('MT')
                ->badge()
                ->formatStateUsing(fn ($state): string => $state ? 'AI' : '')
                ->color('warning')
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('instructions')
                ->label('Instructions')
                ->placeholder('No instructions.')
                ->limit(50)
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('key_status')
                ->label('Key Status')
                ->badge()
                ->color(fn (string $state): string => match ($state) {
                    'active' => 'success',
                    'deprecated' => 'warning',
                    'archived' => 'gray',
                    default => 'gray',
                })
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('created_at')
                ->label('Created')
                ->dateTime()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
        ];
    }

    protected function getTableFilters(): array
    {
        $languages = ProjectLanguages::where('project_id', $this->record->id)
            ->with('locale')
            ->get()
            ->mapWithKeys(fn ($lang) => [$lang->id => $lang->display_name])
            ->toArray();

        $labels = KeyLabel::where('project_id', $this->record->id)
            ->pluck('name', 'id')
            ->toArray();

        return [
            SelectFilter::make('language')
                ->label('Language')
                ->options($languages)
                ->default($this->record->source_language_id)
                ->selectablePlaceholder(false)
                ->query(fn (Builder $query) => $query), // Query is handled in getTableQuery

            SelectFilter::make('translation_status')
                ->label('Translation Status')
                ->options(KeyTranslations::STATUSES)
                ->query(function (Builder $query, array $data): Builder {
                    if (! empty($data['value'])) {
                        return $query->where('key_translations.status', $data['value']);
                    }

                    return $query;
                }),

            SelectFilter::make('key_status')
                ->label('Key Status')
                ->options(Keys::STATUSES)
                ->query(function (Builder $query, array $data): Builder {
                    if (! empty($data['value'])) {
                        return $query->where('keys.status', $data['value']);
                    }

                    return $query;
                }),

            SelectFilter::make('labels')
                ->label('Labels')
                ->options($labels)
                ->visible(fn () => count($labels) > 0)
                ->query(function (Builder $query, array $data): Builder {
                    if (! empty($data['value'])) {
                        return $query->whereHas('labels', function ($q) use ($data) {
                            $q->where('key_labels.id', $data['value']);
                        });
                    }

                    return $query;
                }),

            TernaryFilter::make('has_translation')
                ->label('Has Translation')
                ->queries(
                    true: fn (Builder $query): Builder => $query->whereNotNull('key_translations.translation')
                        ->where('key_translations.translation', '!=', ''),
                    false: fn (Builder $query): Builder => $query->where(function ($q) {
                        $q->whereNull('key_translations.translation')
                            ->orWhere('key_translations.translation', '=', '');
                    }),
                ),
        ];
    }

    protected function getTableActions(): array
    {
        return [
            ActionGroup::make([
                TableAction::make('edit')
                    ->icon('heroicon-o-pencil')
                    ->modalHeading('Edit Translation')
                    ->slideOver()
                    ->modalWidth('lg')
                    ->form(fn ($record) => $this->getEditTranslationForm($record))
                    ->action(function (array $data, $record): void {
                        $this->saveTranslation($data, $record);
                    }),
                TableAction::make('edit_key')
                    ->label('Edit Key')
                    ->icon('heroicon-o-key')
                    ->modalHeading('Edit Key')
                    ->form(fn ($record) => $this->getEditKeyForm($record))
                    ->action(function (array $data, $record): void {
                        $key = Keys::find($record->id);
                        $key->update([
                            'key' => $data['key'],
                            'instructions' => $data['instructions'],
                            'status' => $data['key_status'],
                        ]);

                        if (isset($data['labels'])) {
                            $key->labels()->sync($data['labels']);
                        }

                        Notification::make()
                            ->title('Key updated')
                            ->success()
                            ->send();
                    }),
                DeleteAction::make()
                    ->label('Delete Key')
                    ->modalHeading('Delete Translation Key')
                    ->modalDescription('Are you sure you want to delete this key? All translations for this key will also be deleted.'),
            ])
                ->icon('heroicon-m-ellipsis-horizontal'),
        ];
    }

    protected function getTableBulkActions(): array
    {
        return [
            BulkActionGroup::make([
                BulkAction::make('bulk_status')
                    ->label('Change Status')
                    ->icon('heroicon-o-flag')
                    ->form([
                        Select::make('status')
                            ->label('New Status')
                            ->options(KeyTranslations::STATUSES)
                            ->required(),
                    ])
                    ->action(function (Collection $records, array $data): void {
                        $languageId = $this->tableFilters['language']['value'] ?? $this->selectedLanguageId ?? $this->record->source_language_id;

                        foreach ($records as $record) {
                            KeyTranslations::where('key_id', $record->id)
                                ->where('project_language_id', $languageId)
                                ->update([
                                    'status' => $data['status'],
                                    'last_modified_by_id' => Auth::id(),
                                ]);
                        }

                        Notification::make()
                            ->title('Status updated for ' . $records->count() . ' translations')
                            ->success()
                            ->send();
                    }),
                BulkAction::make('bulk_labels')
                    ->label('Assign Labels')
                    ->icon('heroicon-o-tag')
                    ->form([
                        CheckboxList::make('labels')
                            ->label('Labels')
                            ->options(KeyLabel::where('project_id', $this->record->id)->pluck('name', 'id'))
                            ->columns(2),
                    ])
                    ->action(function (Collection $records, array $data): void {
                        foreach ($records as $record) {
                            $key = Keys::find($record->id);
                            $key?->labels()->sync($data['labels'] ?? []);
                        }

                        Notification::make()
                            ->title('Labels updated for ' . $records->count() . ' keys')
                            ->success()
                            ->send();
                    }),
                DeleteBulkAction::make()
                    ->label('Delete Keys'),
            ]),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->color(Color::Neutral)
                ->url(ProjectResource::getUrl()),
            CreateAction::make()
                ->label('New Key')
                ->modalHeading('New Translation Key')
                ->createAnother(false)
                ->slideOver()
                ->modalWidth('lg')
                ->form($this->getNewKeyForm())
                ->action(function (array $data): void {
                    $key = Keys::create([
                        'project_id' => $this->record->id,
                        'key' => $data['key'],
                        'instructions' => $data['instructions'] ?? null,
                        'status' => 'active',
                        'created_by_id' => Auth::id(),
                    ]);

                    if (! empty($data['labels'])) {
                        $key->labels()->sync($data['labels']);
                    }

                    if (! empty($data['translation'])) {
                        KeyTranslations::create([
                            'key_id' => $key->id,
                            'project_language_id' => $this->record->source_language_id,
                            'translation' => $data['translation'],
                            'status' => 'draft',
                            'last_modified_by_id' => Auth::id(),
                        ]);
                    }

                    Notification::make()
                        ->title('Key created')
                        ->success()
                        ->send();
                }),
        ];
    }

    private function getNewKeyForm(): array
    {
        $labels = KeyLabel::where('project_id', $this->record->id)
            ->pluck('name', 'id')
            ->toArray();

        $sourceLanguage = ProjectLanguages::find($this->record->source_language_id);

        return [
            Section::make('Key Information')
                ->schema([
                    TextInput::make('key')
                        ->label('Translation Key')
                        ->helperText('A unique identifier for this translation (e.g., "common.buttons.save")')
                        ->required()
                        ->maxLength(255)
                        ->unique('keys', 'key', ignoreRecord: true, modifyRuleUsing: function ($rule) {
                            return $rule->where('project_id', $this->record->id);
                        }),
                    RichEditor::make('instructions')
                        ->label('Instructions for Translators')
                        ->helperText('Optional context or instructions to help translators'),
                ]),

            Section::make('Source Translation')
                ->description($sourceLanguage ? "Translation in {$sourceLanguage->display_name}" : 'Source translation')
                ->schema([
                    Textarea::make('translation')
                        ->label('Translation')
                        ->rows(3)
                        ->extraAttributes($sourceLanguage?->isRtl() ? ['dir' => 'rtl'] : []),
                ]),

            Section::make('Organization')
                ->schema([
                    CheckboxList::make('labels')
                        ->label('Labels')
                        ->options($labels)
                        ->columns(3),
                ])
                ->visible(fn () => count($labels) > 0),
        ];
    }

    private function getEditTranslationForm($record): array
    {
        $languageId = $this->tableFilters['language']['value'] ?? $this->selectedLanguageId ?? $this->record->source_language_id;
        $language = ProjectLanguages::find($languageId);
        $isRtl = $language?->isRtl() ?? false;

        // Get source translation for reference
        $sourceTranslation = null;
        if ($this->record->source_language_id && $languageId != $this->record->source_language_id) {
            $sourceTranslation = KeyTranslations::where('key_id', $record->id)
                ->where('project_language_id', $this->record->source_language_id)
                ->first();
        }

        $form = [
            Section::make('Key Information')
                ->schema([
                    Placeholder::make('key_display')
                        ->label('Key')
                        ->content($record->key),
                    Placeholder::make('instructions_display')
                        ->label('Instructions')
                        ->content(fn () => $record->instructions ? new HtmlString($record->instructions) : 'No instructions provided.')
                        ->visible(fn () => ! empty($record->instructions)),
                ]),
        ];

        if ($sourceTranslation) {
            $form[] = Section::make('Source Reference')
                ->description('Original text to translate from')
                ->schema([
                    Placeholder::make('source_translation')
                        ->label('')
                        ->content(new HtmlString(
                            preg_replace(
                                '/(\{[^}]+\})/',
                                '<span style="color: #06b6d4;">$1</span>',
                                e($sourceTranslation->translation ?? '')
                            )
                        )),
                ]);
        }

        $form[] = Section::make('Translation')
            ->description($language ? "Editing: {$language->display_name}" : '')
            ->schema([
                Hidden::make('key_id')
                    ->default($record->id),
                Hidden::make('project_language_id')
                    ->default($languageId),
                Textarea::make('translation')
                    ->label('')
                    ->default($record->translation)
                    ->rows(4)
                    ->extraAttributes($isRtl ? ['dir' => 'rtl', 'class' => 'text-right'] : []),
                Select::make('status')
                    ->label('Status')
                    ->options(KeyTranslations::STATUSES)
                    ->default($record->translation_status ?? 'draft')
                    ->native(false),
                Toggle::make('is_machine_translated')
                    ->label('Machine Translated')
                    ->helperText('Mark if this translation was generated by AI/MT')
                    ->default($record->is_machine_translated ?? false),
            ]);

        return $form;
    }

    private function getEditKeyForm($record): array
    {
        $key = Keys::with('labels')->find($record->id);
        $labels = KeyLabel::where('project_id', $this->record->id)
            ->pluck('name', 'id')
            ->toArray();

        return [
            TextInput::make('key')
                ->label('Translation Key')
                ->default($key->key)
                ->required()
                ->maxLength(255),
            RichEditor::make('instructions')
                ->label('Instructions')
                ->default($key->instructions),
            Select::make('key_status')
                ->label('Key Status')
                ->options(Keys::STATUSES)
                ->default($key->status)
                ->native(false),
            CheckboxList::make('labels')
                ->label('Labels')
                ->options($labels)
                ->default($key->labels->pluck('id')->toArray())
                ->columns(3)
                ->visible(fn () => count($labels) > 0),
        ];
    }

    private function saveTranslation(array $data, $record): void
    {
        $languageId = $data['project_language_id'] ?? $this->tableFilters['language']['value'] ?? $this->selectedLanguageId ?? $this->record->source_language_id;

        $translation = KeyTranslations::updateOrCreate(
            [
                'key_id' => $record->id,
                'project_language_id' => $languageId,
            ],
            [
                'translation' => $data['translation'],
                'status' => $data['status'],
                'is_machine_translated' => $data['is_machine_translated'] ?? false,
                'last_modified_by_id' => Auth::id(),
            ]
        );

        Notification::make()
            ->title('Translation saved')
            ->success()
            ->send();
    }
}
