<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Filament\Resources\Projects\ProjectResource;
use App\Models\ProjectApiKey;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Colors\Color;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Support\Facades\Auth;

class ManageProjectApiKeys extends Page implements HasTable
{
    use InteractsWithTable;
    use InteractsWithRecord;

    protected static string $resource = ProjectResource::class;

    protected string $view = 'filament.resources.project-resource.pages.manage-project-api-keys';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
    }

    public function getBreadcrumbs(): array
    {
        return [
            ProjectResource::getUrl() => 'Projects',
            $this->record->name,
            'API Keys',
        ];
    }

    protected function getTableQuery()
    {
        return ProjectApiKey::query()
            ->where('project_id', $this->record->id);
    }

    protected function getFormModel(): string
    {
        return ProjectApiKey::class;
    }

    protected function isTablePaginationEnabled(): bool
    {
        return false;
    }

    protected function getDefaultTableSortColumn(): ?string
    {
        return 'created_at';
    }

    protected function getDefaultTableSortDirection(): ?string
    {
        return 'desc';
    }

    protected function getTableColumns(): array
    {
        return [
            TextColumn::make('id')
                ->label('ID')
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('name')
                ->label('Name')
                ->searchable()
                ->sortable(),
            TextColumn::make('key_prefix')
                ->label('Key')
                ->formatStateUsing(fn ($state) => $state . '...')
                ->copyable()
                ->copyMessage('Key prefix copied'),
            TextColumn::make('scopes')
                ->label('Scopes')
                ->badge()
                ->formatStateUsing(fn ($state) => implode(', ', $state)),
            TextColumn::make('last_used_at')
                ->label('Last Used')
                ->dateTime()
                ->placeholder('Never')
                ->sortable(),
            TextColumn::make('expires_at')
                ->label('Expires')
                ->dateTime()
                ->placeholder('Never')
                ->sortable(),
            TextColumn::make('created_at')
                ->label('Created')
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
            DeleteAction::make()
                ->label('Revoke')
                ->modalHeading('Revoke API Key')
                ->modalDescription('Are you sure you want to revoke this API key? This action cannot be undone and any applications using this key will lose access.'),
        ];
    }

    protected function getTableBulkActions(): array
    {
        return [
            BulkActionGroup::make([
                DeleteBulkAction::make()
                    ->label('Revoke Selected'),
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
                ->label('Generate API Key')
                ->modalHeading('Generate API Key')
                ->createAnother(false)
                ->schema($this->getApiKeyFormSchema())
                ->action(function (array $data): void {
                    $keyData = ProjectApiKey::generateKey();

                    ProjectApiKey::create([
                        'project_id' => $this->record->id,
                        'name' => $data['name'],
                        'key_hash' => $keyData['hash'],
                        'key_prefix' => $keyData['prefix'],
                        'scopes' => $data['scopes'],
                        'created_by_id' => Auth::id(),
                        'expires_at' => $data['expires_at'] ?? null,
                    ]);

                    // Show the full key to the user (only time it will be visible)
                    Notification::make()
                        ->title('API Key Generated')
                        ->body("Your new API key is: **{$keyData['key']}**\n\nPlease copy this key now. You won't be able to see it again!")
                        ->success()
                        ->persistent()
                        ->send();
                }),
        ];
    }

    private function getApiKeyFormSchema(): array
    {
        return [
            Hidden::make('project_id')
                ->default($this->record->id),
            TextInput::make('name')
                ->label('Key Name')
                ->helperText('A descriptive name for this API key (e.g., "CI/CD Pipeline", "Mobile App")')
                ->required()
                ->maxLength(255),
            CheckboxList::make('scopes')
                ->label('Permissions')
                ->helperText('Select which operations this key can perform')
                ->options([
                    'read' => 'Read - View project info, languages, keys, and translations',
                    'write' => 'Write - Create and update keys and translations',
                    'export' => 'Export - Export translations in various formats',
                ])
                ->required()
                ->columns(1),
            DateTimePicker::make('expires_at')
                ->label('Expiration Date')
                ->helperText('Optional. Leave empty for a key that never expires.')
                ->native(false)
                ->minDate(now()->addDay()),
        ];
    }
}
