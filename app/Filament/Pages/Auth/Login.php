<?php

namespace App\Filament\Pages\Auth;

use Filament\Forms\Components\Actions;
use Filament\Forms\Form;
use Filament\Pages\Auth\Login as BaseLogin;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Alignment;

class Login extends BaseLogin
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

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Actions::make([
                    Actions\Action::make('sign_in')
                        ->label('Sign in with Jumia')
                        ->url("/login/acl")
                        ->icon('images/jumia-icon-small.svg')
                        ->color(Color::Gray)
                ])->alignment(Alignment::Center)
            ]);
    }
}
