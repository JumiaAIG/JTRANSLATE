<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProjectResource\Pages;
use App\Filament\Resources\ProjectResource\RelationManagers;
use App\Models\Locale;
use App\Models\Project;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ProjectResource extends Resource
{
    protected static ?string $model = Project::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(heading: 'General Information')->schema([
                    Forms\Components\TextInput::make(name: 'name')
                        ->helperText(text: 'Project or product name. Can be changed later.')
                        ->unique(ignoreRecord: true)
                        ->minLength(length: 2)
                        ->required(),
                    Forms\Components\TextInput::make(name: 'homepage')
                        ->helperText(text: 'Project website URL.')
                        ->url(),
                    Forms\Components\Textarea::make(name: 'description')
                        ->helperText('Describe your project or give instructions to your translators.'),
                ])->columnSpan(span: 1),

                Forms\Components\Section::make(heading: 'Icon')->schema([
                    Forms\Components\FileUpload::make(name: 'icon')
                        ->helperText(text: 'Set your project apart by adding an icon/logo.')
                        ->label(label: '')
                        ->image()
                        ->downloadable()
                        ->moveFiles()
                        ->maxSize(size: 1024),
                ])->columnSpan(span: 1),

                Forms\Components\Section::make(heading: 'Languages')->schema([
                    Forms\Components\Select::make(name: 'source_language_id')
                        ->required()
                        ->label('Source Language')
                        ->options(Locale::all()->pluck('name', 'id'))
                        ->optionsLimit(1000)
                        ->searchable()
                        ->native(false),
                ])->columnSpan(span: 1),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make(name: 'id')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\ImageColumn::make(name: 'icon')
                    ->defaultImageUrl(asset(path: 'images/default-placeholder.svg')),
                Tables\Columns\TextColumn::make(name: 'name')
                    ->sortable(),
                Tables\Columns\TextColumn::make(name: 'description')
                    ->placeholder(placeholder: 'No description.'),
                Tables\Columns\TextColumn::make(name: 'homepage')
                    ->url(fn (string $state) => $state, shouldOpenInNewTab: true)
                    ->placeholder(placeholder: 'No homepage URL.'),
                Tables\Columns\TextColumn::make(name: 'created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make(name: 'updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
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
            'index' => Pages\ListProjects::route('/'),
            'create' => Pages\CreateProject::route('/create'),
            'edit' => Pages\EditProject::route('/{record}/edit'),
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
