<?php

namespace App\Filament\Widgets;

use App\Models\TranslationHistory;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentActivityWidget extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Recent Activity';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                TranslationHistory::query()
                    ->with(['keyTranslation.key.project', 'keyTranslation.language.locale', 'user'])
                    ->latest('created_at')
                    ->limit(15)
            )
            ->columns([
                TextColumn::make('created_at')
                    ->label('Time')
                    ->dateTime('M j, H:i')
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('User')
                    ->placeholder('System')
                    ->limit(15),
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
                TextColumn::make('keyTranslation.key.project.name')
                    ->label('Project')
                    ->limit(20),
                TextColumn::make('keyTranslation.key.key')
                    ->label('Key')
                    ->limit(30),
                TextColumn::make('keyTranslation.language.locale.locale')
                    ->label('Language'),
            ])
            ->paginated(false);
    }
}
