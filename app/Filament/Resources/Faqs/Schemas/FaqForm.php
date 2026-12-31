<?php

namespace App\Filament\Resources\Faqs\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class FaqForm
{
    public static function configure(Schema $schema): Schema
    {
         return $schema
            ->components([
                Section::make('FAQ Information')
                    ->description('Add and manage frequently asked questions.')
                    ->icon('heroicon-o-question-mark-circle')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Select::make('type')
                                    ->label('FAQ Type')
                                    ->options([
                                        'Hosting' => 'Hosting',
                                        'Attending' => 'Attending',
                                        'General' => 'General',
                                    ])
                                    ->native(false)
                                    ->placeholder('Select FAQ type')
                                    ->required(),



                        Textarea::make('question')
                            ->label('Question')
                            ->placeholder('Enter your question here...')
                            ->rows(3)
                            ->required()
                            ->columnSpanFull(),

                        Textarea::make('answer')
                            ->label('Answer')
                            ->placeholder('Enter the answer here...')
                            ->rows(5)
                            ->required()
                            ->columnSpanFull(),
                    ]),
                      Toggle::make('status')
                                    ->label('Active Status')
                                    ->default(true)
                                    ->onColor('success')
                                    ->offColor('danger')
                                    ->onIcon('heroicon-m-check')
                                    ->offIcon('heroicon-m-x-mark')
                                    ->inline(false),
                    ])
                    ->columns(1)
                    ->columnSpanFull(),
            ]);
    }
}
