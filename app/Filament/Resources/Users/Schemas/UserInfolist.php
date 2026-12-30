<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;

class UserInfolist
{
    public static function configure(Schema $schema): Schema
    {
return $schema
    ->components([
        Section::make('User Details')
            ->description('Personal and account information')
            ->icon('heroicon-o-user')
            ->schema([
                Grid::make(2)
                    ->schema([
                        TextEntry::make('name')
                            ->label('Full Name'),

                        TextEntry::make('email')
                            ->label('Email Address'),



                        TextEntry::make('role')
                            ->label('Role')
                            ->badge(),

                        TextEntry::make('type')
                            ->label('Account Type')
                            ->badge(),

                        TextEntry::make('status')
                            ->label('Account Status')
                            ->badge(),

                        TextEntry::make('created_at')
                            ->label('Registered At')
                            ->dateTime(),

                        TextEntry::make('updated_at')
                            ->label('Last Updated')
                            ->dateTime(),
                    ]),
            ])
            ->columns(1),
    ]);
    }
}
