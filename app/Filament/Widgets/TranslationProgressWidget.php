<?php

namespace App\Filament\Widgets;

use App\Models\KeyTranslations;
use App\Models\Keys;
use App\Models\Project;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class TranslationProgressWidget extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Translation Progress by Project';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Project::query()
                    ->withoutTrashed()
                    ->withCount([
                        'keys' => fn (Builder $query) => $query->withoutTrashed(),
                        'keys as translated_keys_count' => fn (Builder $query) => $query->withoutTrashed()
                            ->whereHas('translations', fn ($q) => $q->whereIn('status', ['translated', 'reviewed', 'published'])),
                        'keys as published_keys_count' => fn (Builder $query) => $query->withoutTrashed()
                            ->whereHas('translations', fn ($q) => $q->where('status', 'published')),
                    ])
                    ->latest('updated_at')
                    ->limit(10)
            )
            ->columns([
                TextColumn::make('name')
                    ->label('Project')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('projectLanguages')
                    ->label('Languages')
                    ->formatStateUsing(fn ($state) => $state->count())
                    ->sortable(query: fn (Builder $query, string $direction) => $query->withCount('projectLanguages')->orderBy('project_languages_count', $direction)),
                TextColumn::make('keys_count')
                    ->label('Keys')
                    ->sortable(),
                TextColumn::make('translated_keys_count')
                    ->label('Translated')
                    ->formatStateUsing(function ($state, $record) {
                        if ($record->keys_count === 0) {
                            return '-';
                        }
                        $percentage = round(($state / $record->keys_count) * 100, 1);

                        return "{$state} ({$percentage}%)";
                    }),
                TextColumn::make('progress')
                    ->label('Progress')
                    ->state(fn ($record) => $record->keys_count > 0
                        ? round(($record->translated_keys_count / $record->keys_count) * 100)
                        : 0
                    )
                    ->formatStateUsing(function ($state) {
                        $color = match (true) {
                            $state >= 90 => 'bg-green-500',
                            $state >= 70 => 'bg-yellow-500',
                            $state >= 50 => 'bg-orange-500',
                            default => 'bg-red-500',
                        };

                        return new HtmlString(
                            "<div class='w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2.5'>
                                <div class='{$color} h-2.5 rounded-full' style='width: {$state}%'></div>
                            </div>"
                        );
                    }),
                TextColumn::make('updated_at')
                    ->label('Last Updated')
                    ->dateTime()
                    ->sortable(),
            ])
            ->paginated(false);
    }
}
