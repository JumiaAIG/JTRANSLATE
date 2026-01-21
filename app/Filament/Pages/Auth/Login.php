<?php

namespace App\Filament\Pages\Auth;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Actions;
use Filament\Actions\Action;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Alignment;

class Login extends \Filament\Auth\Pages\Login
{
    public function hasLogo(): bool
    {
        return true;
    }

    public function getFormActions(): array
    {
        // Remove the default Sign in action
        return [];
    }

    public function getHeading(): string
    {
        return env('APP_NAME');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Actions::make([
                    Action::make('sign_in')
                        ->label('Sign in with Jumia')
                        ->url("/login/acl")
                        ->icon('images/jumia-icon-small.svg')
                        ->color(Color::Gray)
                ])->alignment(Alignment::Center)
            ]);
    }
}
