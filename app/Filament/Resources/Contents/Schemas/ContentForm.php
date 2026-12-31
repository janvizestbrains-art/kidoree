<?php

namespace App\Filament\Resources\Contents\Schemas;

use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ContentForm
{
    public static function configure(Schema $schema): Schema
    {
       return $schema
    ->components([
        Section::make('Page Information')
            ->description('Manage CMS page details and content.')
            ->columnSpanFull()
            ->schema([
                TextInput::make('title')
                    ->label('Page Title')
                    ->placeholder('Enter page title')
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function ($state, callable $set) {
                        $set('slug', \Illuminate\Support\Str::slug($state));
                    })
                    ->columnSpanFull(),

                TextInput::make('slug')
                    ->label('Page Slug')
                    ->placeholder('page-slug')
                    ->required()
                    ->readOnly()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255)
                    ->columnSpanFull(),

                RichEditor::make('content')
                    ->label('Page Content')
                    ->placeholder('Write your page content here...')
                    ->required()
                    ->columnSpanFull()
                    ->toolbarButtons([
                        'bold',
                        'italic',
                        'underline',
                        'strike',
                        'h2',
                        'h3',
                        'bulletList',
                        'orderedList',
                        'blockquote',
                        'link',
                        'undo',
                        'redo',
                    ]),
            ]),
    ]);
    }
}
