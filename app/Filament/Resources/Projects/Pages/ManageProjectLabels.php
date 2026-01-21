<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Filament\Resources\Projects\ProjectResource;
use App\Models\KeyLabel;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Colors\Color;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;

class ManageProjectLabels extends Page implements HasTable
{
    use InteractsWithTable;
    use InteractsWithRecord;

    protected static string $resource = ProjectResource::class;

    protected string $view = 'filament.resources.project-resource.pages.manage-project-labels';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
    }

    public function getBreadcrumbs(): array
    {
        return [
            ProjectResource::getUrl() => 'Projects',
            $this->record->name,
            'Labels',
        ];
    }

    protected function getTableQuery()
    {
        return KeyLabel::query()
            ->where('project_id', $this->record->id);
    }

    protected function getFormModel(): string
    {
        return KeyLabel::class;
    }

    protected function isTablePaginationEnabled(): bool
    {
        return false;
    }

    protected function getDefaultTableSortColumn(): ?string
    {
        return 'name';
    }

    protected function getDefaultTableSortDirection(): ?string
    {
        return 'asc';
    }

    protected function getTableColumns(): array
    {
        return [
            TextColumn::make('id')
                ->label('ID')
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
            ColorColumn::make('color')
                ->label('Color'),
            TextColumn::make('name')
                ->label('Name')
                ->searchable()
                ->sortable(),
            TextColumn::make('description')
                ->label('Description')
                ->placeholder('No description.')
                ->limit(50),
            TextColumn::make('keys_count')
                ->label('Keys')
                ->counts('keys')
                ->sortable(),
            TextColumn::make('created_at')
                ->label('Created At')
                ->dateTime()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
        ];
    }

    protected function getTableFilters(): array
    {
        return [];
    }

    protected function getTableActions(): array
    {
        return [
            EditAction::make()
                ->modalHeading('Edit Label')
                ->schema($this->getLabelFormSchema()),
            DeleteAction::make(),
        ];
    }

    protected function getTableBulkActions(): array
    {
        return [
            BulkActionGroup::make([
                DeleteBulkAction::make(),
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
                ->label('New Label')
                ->modalHeading('New Label')
                ->createAnother(false)
                ->schema($this->getLabelFormSchema())
                ->action(function (array $data): void {
                    KeyLabel::create($data);
                }),
        ];
    }

    private function getLabelFormSchema(): array
    {
        return [
            Hidden::make('project_id')
                ->default($this->record->id),
            TextInput::make('name')
                ->label('Label Name')
                ->helperText('A short name for the label (e.g., "Mobile", "Email Templates")')
                ->required()
                ->maxLength(255),
            ColorPicker::make('color')
                ->label('Color')
                ->helperText('Choose a color to identify this label')
                ->default('#6b7280')
                ->required(),
            Textarea::make('description')
                ->label('Description')
                ->helperText('Optional description of what this label is used for')
                ->rows(3)
                ->maxLength(1000),
        ];
    }
}
