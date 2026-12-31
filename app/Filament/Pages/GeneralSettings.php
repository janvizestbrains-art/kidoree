<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Illuminate\Support\Facades\DB;

class GeneralSettings extends Page
{
      use InteractsWithSchemas;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationLabel = 'General Settings';

    protected static ?string $title = 'General Settings';



    protected string $view = 'filament.pages.general-settings';

    public ?array $data = [];

    public function mount(): void
    {
        $settings = DB::table('general_settings')
            ->pluck('value', 'unique_name')
            ->toArray();

        $this->form->fill($settings);
    }

    public function form(Schema $schema): Schema
    {
        $settings = DB::table('general_settings')
            ->get()
            ->keyBy('unique_name');

        $field = fn (string $name) =>
            isset($settings[$name])
                ? $this->makeSettingField($settings[$name])
                : null;

        return $schema
            ->components([

                // General Information
                Section::make('General Information')
                    ->description('Manage your website name and branding.')
                    ->icon('heroicon-o-globe-alt')
                    ->schema(array_filter([
                        $field('SITE_NAME'),
                        $field('SITE_LOGO'),
                        $field('SMALL_SITE_LOGO'),
                        $field('FAVICON'),
                    ]))
                    ->columns(2),

                // Contact Information
                Section::make('Contact Information')
                    ->description('Manage support contact details.')
                    ->icon('heroicon-o-phone')
                    ->schema(array_filter([
                        $field('SUPPORT_EMAIL'),
                        $field('SUPPORT_MOBILE'),
                    ]))
                    ->columns(2),

                // Social Media and App Links
                Section::make('Social Media & App Links')
                    ->description('Manage social media profiles and application links.')
                    ->icon('heroicon-o-link')
                    ->schema(array_filter([
                        $field('INSTAGRAM_LINK'),
                        $field('FACEBOOK_LINK'),
                        $field('ANDROID_LINK'),
                        $field('IOS_LINK'),
                    ]))
                    ->columns(2),

                // App Version Settings
                Section::make('App Version Settings')
                    ->description('Manage application versions and force update settings.')
                    ->icon('heroicon-o-device-phone-mobile')
                    ->schema(array_filter([
                        $field('ANDROID_VERSION'),
                        $field('ANDROID_FORCE_UPDATE'),
                        $field('IOS_VERSION'),
                        $field('IOS_FORCE_UPDATE'),
                    ]))
                    ->columns(2),

            ])
            ->statePath('data');
    }

    protected function makeSettingField(object $setting)
    {
        $name = $setting->unique_name;

        $extra = json_decode($setting->extra ?? '{}', true) ?: [];

        if ($setting->input_type === 'file') {
            return FileUpload::make($name)
                ->label($setting->label)
                ->image()
                ->disk('public')
                ->directory('settings')
                ->visibility('public')
                ->helperText($setting->hint)
                ->columnSpanFull();
        }

        if ($setting->input_type === 'select') {
            $options = collect(json_decode($setting->options ?? '[]', true))
                ->mapWithKeys(fn ($option) => [
                    $option['value'] => $option['name'],
                ])
                ->toArray();

            return Select::make($name)
                ->label($setting->label)
                ->options($options)
                ->helperText($setting->hint)
                ->required();
        }

        $input = TextInput::make($name)
            ->label($setting->label)
            ->placeholder($setting->hint)
            ->helperText($setting->hint)
            ->maxLength($extra['maxlength'] ?? 255);

        if ($setting->input_type === 'email') {
            $input->email();
        }

        if (isset($extra['required'])) {
            $input->required();
        }

        if ($setting->unique_name === 'INSTAGRAM_LINK'
            || $setting->unique_name === 'FACEBOOK_LINK'
            || $setting->unique_name === 'ANDROID_LINK'
            || $setting->unique_name === 'IOS_LINK') {
            $input->url();
        }

        return $input;
    }

    public function save(): void
    {
        $data = $this->form->getState();

        foreach ($data as $uniqueName => $value) {
            DB::table('general_settings')
                ->where('unique_name', $uniqueName)
                ->update([
                    'value' => $value ?? '',
                    'updated_at' => now(),
                ]);
        }

        Notification::make()
            ->title('Settings updated successfully.')
            ->success()
            ->send();
    }
}
