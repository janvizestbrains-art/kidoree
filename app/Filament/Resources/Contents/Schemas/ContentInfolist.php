<?php

namespace App\Filament\Resources\Contents\Schemas;


use Filament\Infolists\Components\TextEntry;

use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ContentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
    ->components([
        Section::make('Page Information')
            ->description('View CMS page details and content.')
            ->schema([
                TextEntry::make('title')
                    ->label('Page Title')
                    ->weight('bold')
                    ->placeholder('-'),

                TextEntry::make('slug')
                    ->label('Page Slug')
                    ->badge()
                    ->color('info')
                    ->placeholder('-'),

                TextEntry::make('content')
                    ->label('Page Content')
                    ->html()
                    ->columnSpanFull()
                    ->placeholder('No content available.'),
            ])
            ->columns(2),

        Section::make('Record Information')
            ->schema([
                TextEntry::make('created_at')
                    ->label('Created At')
                    ->dateTime('d M Y, h:i A')
                    ->placeholder('-'),

                TextEntry::make('updated_at')
                    ->label('Last Updated')
                    ->dateTime('d M Y, h:i A')
                    ->placeholder('-'),
            ])
            ->columns(2),
    ]);
    }
}
