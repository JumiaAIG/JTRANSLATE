<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Filament\Resources\Projects\ProjectResource;
use App\Models\ProjectLanguages;
use App\Models\TranslationHistory as TranslationHistoryModel;
use Filament\Actions\Action;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Colors\Color;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;

class TranslationHistory extends Page implements HasTable
{
    use InteractsWithTable;
    use InteractsWithRecord;

    protected static string $resource = ProjectResource::class;

    protected string $view = 'filament.resources.project-resource.pages.translation-history';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
    }

    public function getBreadcrumbs(): array
    {
        return [
            ProjectResource::getUrl() => 'Projects',
            $this->record->name,
            'History',
        ];
    }

    protected function getTableQuery(): Builder
    {
        return TranslationHistoryModel::query()
            ->whereHas('keyTranslation.key', function ($query) {
                $query->where('project_id', $this->record->id);
            })
            ->with(['keyTranslation.key', 'keyTranslation.language.locale', 'user'])
            ->latest('created_at');
    }

    protected function getFormModel(): string
    {
        return TranslationHistoryModel::class;
    }

    protected function getTableColumns(): array
    {
        return [
            TextColumn::make('id')
                ->label('ID')
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('created_at')
                ->label('Date')
                ->dateTime()
                ->sortable(),
            TextColumn::make('user.name')
                ->label('User')
                ->placeholder('System')
                ->sortable(),
            TextColumn::make('keyTranslation.key.key')
                ->label('Key')
                ->searchable()
                ->limit(30),
            TextColumn::make('keyTranslation.language.locale.locale')
                ->label('Language')
                ->formatStateUsing(function ($state, $record) {
                    $language = $record->keyTranslation?->language;
                    if (! $language) {
                        return $state;
                    }

                    return $language->display_name ?? $state;
                }),
            TextColumn::make('action')
                ->label('Action')
                ->badge()
                ->color(fn (string $state): string => match ($state) {
                    'created' => 'success',
                    'updated' => 'info',
                    'deleted' => 'danger',
                    'restored' => 'warning',
                    'status_changed' => 'gray',
                    default => 'gray',
                }),
            TextColumn::make('old_value')
                ->label('Old Value')
                ->limit(30)
                ->placeholder('-')
                ->toggleable(),
            TextColumn::make('new_value')
                ->label('New Value')
                ->limit(30)
                ->placeholder('-')
                ->toggleable(),
            TextColumn::make('old_status')
                ->label('Old Status')
                ->badge()
                ->placeholder('-')
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('new_status')
                ->label('New Status')
                ->badge()
                ->placeholder('-')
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

        return [
            SelectFilter::make('action')
                ->options([
                    'created' => 'Created',
                    'updated' => 'Updated',
                    'deleted' => 'Deleted',
                    'restored' => 'Restored',
                    'status_changed' => 'Status Changed',
                ]),
            SelectFilter::make('language')
                ->options($languages)
                ->query(function (Builder $query, array $data): Builder {
                    if (! empty($data['value'])) {
                        return $query->whereHas('keyTranslation', function ($q) use ($data) {
                            $q->where('project_language_id', $data['value']);
                        });
                    }

                    return $query;
                }),
            Filter::make('date_range')
                ->form([
                    \Filament\Forms\Components\DatePicker::make('from')
                        ->label('From'),
                    \Filament\Forms\Components\DatePicker::make('until')
                        ->label('Until'),
                ])
                ->query(function (Builder $query, array $data): Builder {
                    return $query
                        ->when(
                            $data['from'],
                            fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                        )
                        ->when(
                            $data['until'],
                            fn (Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                        );
                }),
        ];
    }

    protected function getTableActions(): array
    {
        return [
            Action::make('view_diff')
                ->label('View Changes')
                ->icon('heroicon-o-eye')
                ->modalHeading('Translation Change Details')
                ->modalContent(function ($record) {
                    return view('filament.resources.project-resource.pages.partials.history-diff', [
                        'record' => $record,
                    ]);
                })
                ->modalWidth('3xl')
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close'),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->color(Color::Neutral)
                ->url(ProjectResource::getUrl()),
        ];
    }
}
