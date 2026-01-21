<?php

namespace App\Filament\Resources\Projects;

use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Filament\Resources\Projects\Pages\ManageProjectApiKeys;
use App\Filament\Resources\Projects\Pages\ManageProjectConfiguration;
use App\Filament\Resources\Projects\Pages\ManageProjectLabels;
use App\Filament\Resources\Projects\Pages\ManageProjectLanguages;
use App\Filament\Resources\Projects\Pages\ManageProjectTranslations;
use App\Filament\Resources\Projects\Pages\ExportTranslations;
use App\Filament\Resources\Projects\Pages\TranslationHistory;
use App\Models\Project;
use App\Models\ProjectLanguages;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\HtmlString;

class ProjectResource extends Resource
{
    protected static ?string $model = Project::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(heading: 'General Information')->schema([
                    TextInput::make(name: 'name')
                        ->helperText(text: 'Project or product name. Can be changed later.')
                        ->unique(ignoreRecord: true)
                        ->minLength(length: 2)
                        ->required(),
                    TextInput::make(name: 'homepage')
                        ->helperText(text: 'Project website URL.')
                        ->url(),
                    Textarea::make(name: 'description')
                        ->helperText('Describe your project or give instructions to your translators.'),
                ])->columnSpan(span: 1),

                Section::make(heading: 'Icon')->schema([
                    FileUpload::make(name: 'icon')
                        ->helperText(text: 'Set your project apart by adding an icon/logo.')
                        ->hiddenLabel()
                        ->image()
                        ->downloadable()
                        ->moveFiles()
                        ->maxSize(size: 1024),
                ])->columnSpan(span: 1),

                Section::make(heading: 'Languages')->schema([
                    Placeholder::make('info_create_project')
                        ->label('')
                        ->content(new HtmlString(view('filament.forms.components.info-banner', ['message' => 'Create the project first to be able to manage languages.'])->render()))
                        ->visible(fn (?Project $record): bool => $record === null),
                    Placeholder::make('info_no_languages')
                        ->label('')
                        ->content(new HtmlString(view('filament.forms.components.info-banner', ['message' => 'Add new languages to project to be able to choose a source one.'])->render()))
                        ->visible(fn (?Project $record): bool => $record !== null && ! $record->projectLanguages()->count()),
                    Select::make(name: 'source_language_id')
                        ->visible(fn (?Project $record): bool => $record !== null && $record->projectLanguages()->count())
                        ->label('Source Language')
                        ->options(
                            ProjectLanguages::all()->mapWithKeys(function ($projectLanguages) {
                                if ($projectLanguages->suffix_code != '') {
                                    return [$projectLanguages->id => "{$projectLanguages->locale->name} ({$projectLanguages->suffix_name}) - {$projectLanguages->locale->locale}_{$projectLanguages->suffix_code}"];
                                }

                                return [$projectLanguages->id => "{$projectLanguages->locale->name} - {$projectLanguages->locale->locale}"];
                            })->toArray()
                        )
                        ->native(false)
                        ->required(),
                ])->columnSpan(span: 1),

                Section::make(heading: 'Options')->schema([
                    //
                ])->columnSpan(span: 1),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make(name: 'id')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                ImageColumn::make(name: 'icon')
                    ->defaultImageUrl(asset(path: 'images/default-placeholder.svg')),
                TextColumn::make(name: 'name')
                    ->sortable(),
                TextColumn::make(name: 'description')
                    ->placeholder(placeholder: 'No description.'),
                TextColumn::make(name: 'homepage')
                    ->url(fn (string|null $state) => $state, shouldOpenInNewTab: true)
                    ->placeholder(placeholder: 'No homepage URL.'),
                TextColumn::make(name: 'created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make(name: 'updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    Action::make('languages')
                        ->icon('heroicon-o-globe-alt')
                        ->color('info')
                        ->url(fn (Project $record, ProjectResource $resource): string => $resource::getUrl('languages', ['record' => $record])),
                    Action::make('translations')
                        ->icon('heroicon-o-language')
                        ->color('warning')
                        ->url(fn (Project $record, ProjectResource $resource): string => $resource::getUrl('translations', ['record' => $record])),
                    Action::make('labels')
                        ->icon('heroicon-o-tag')
                        ->color('success')
                        ->url(fn (Project $record, ProjectResource $resource): string => $resource::getUrl('labels', ['record' => $record])),
                    Action::make('api-keys')
                        ->label('API Keys')
                        ->icon('heroicon-o-key')
                        ->color('gray')
                        ->url(fn (Project $record, ProjectResource $resource): string => $resource::getUrl('api-keys', ['record' => $record])),
                    Action::make('export')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->color('gray')
                        ->url(fn (Project $record, ProjectResource $resource): string => $resource::getUrl('export', ['record' => $record])),
                    Action::make('history')
                        ->icon('heroicon-o-clock')
                        ->color('gray')
                        ->url(fn (Project $record, ProjectResource $resource): string => $resource::getUrl('history', ['record' => $record])),
                    Action::make('configuration')
                        ->icon('heroicon-o-cog-6-tooth')
                        ->color('gray')
                        ->url(fn (Project $record, ProjectResource $resource): string => $resource::getUrl('configuration', ['record' => $record])),
                    DeleteAction::make(),
                    ForceDeleteAction::make(),
                    RestoreAction::make(),
                ])
                    ->icon('heroicon-m-ellipsis-horizontal'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProjects::route('/'),
            'create' => CreateProject::route('/create'),
            'edit' => EditProject::route('/{record}/edit'),
            'languages' => ManageProjectLanguages::route('/{record}/languages'),
            'translations' => ManageProjectTranslations::route('/{record}/translations'),
            'labels' => ManageProjectLabels::route('/{record}/labels'),
            'api-keys' => ManageProjectApiKeys::route('/{record}/api-keys'),
            'configuration' => ManageProjectConfiguration::route('/{record}/configuration'),
            'export' => ExportTranslations::route('/{record}/export'),
            'history' => TranslationHistory::route('/{record}/history'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
