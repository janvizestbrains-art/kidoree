<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GeneralSettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
             $settings = [
            [
                'label' => 'Site Name',
                'unique_name' => 'SITE_NAME',
                'input_type' => 'text',
                'value' => 'Kidoree',
                'options' => null,
                'class' => 'form-control',
                'extra' => json_encode(['required' => 'required']),
                'hint' => 'Please enter site name',
                'type' => 'general',
            ],
            [
                'label' => 'Site Logo',
                'unique_name' => 'SITE_LOGO',
                'input_type' => 'file',
                'value' => '',
                'options' => null,
                'class' => 'form-control',
                'extra' => json_encode(['accept' => 'image/*']),
                'hint' => 'Please upload site logo',
                'type' => 'general',
            ],
            [
                'label' => 'Small Site Logo',
                'unique_name' => 'SMALL_SITE_LOGO',
                'input_type' => 'file',
                'value' => '',
                'options' => null,
                'class' => 'form-control',
                'extra' => json_encode(['accept' => 'image/*']),
                'hint' => 'Please upload small site logo',
                'type' => 'general',
            ],
            [
                'label' => 'Fav Icon',
                'unique_name' => 'FAVICON',
                'input_type' => 'file',
                'value' => '',
                'options' => null,
                'class' => 'form-control',
                'extra' => json_encode(['accept' => 'image/*']),
                'hint' => 'Please upload favicon',
                'type' => 'general',
            ],
            [
                'label' => 'Support Email',
                'unique_name' => 'SUPPORT_EMAIL',
                'input_type' => 'email',
                'value' => 'admin@gmail.com',
                'options' => null,
                'class' => 'form-control',
                'extra' => json_encode([
                    'maxlength' => '255',
                    'required' => 'required',
                ]),
                'hint' => 'Please enter support email address',
                'type' => 'general',
            ],
            [
                'label' => 'Support Mobile',
                'unique_name' => 'SUPPORT_MOBILE',
                'input_type' => 'text',
                'value' => '+91 1000998877',
                'options' => null,
                'class' => 'form-control',
                'extra' => json_encode([
                    'maxlength' => '20',
                    'required' => 'required',
                ]),
                'hint' => 'Please enter support mobile number',
                'type' => 'general',
            ],
            [
                'label' => 'Android Link',
                'unique_name' => 'ANDROID_LINK',
                'input_type' => 'text',
                'value' => '',
                'options' => null,
                'class' => 'form-control',
                'extra' => null,
                'hint' => 'Please enter Android app link',
                'type' => 'general',
            ],
            [
                'label' => 'iOS Link',
                'unique_name' => 'IOS_LINK',
                'input_type' => 'text',
                'value' => '',
                'options' => null,
                'class' => 'form-control',
                'extra' => null,
                'hint' => 'Please enter iOS app link',
                'type' => 'general',
            ],
            [
                'label' => 'Instagram Link',
                'unique_name' => 'INSTAGRAM_LINK',
                'input_type' => 'text',
                'value' => '',
                'options' => null,
                'class' => 'form-control',
                'extra' => json_encode(['maxlength' => '255']),
                'hint' => 'Please enter Instagram profile URL',
                'type' => 'general',
            ],
            [
                'label' => 'Facebook Link',
                'unique_name' => 'FACEBOOK_LINK',
                'input_type' => 'text',
                'value' => '',
                'options' => null,
                'class' => 'form-control',
                'extra' => json_encode(['maxlength' => '255']),
                'hint' => 'Please enter Facebook page URL',
                'type' => 'general',
            ],
            [
                'label' => 'Android Version',
                'unique_name' => 'ANDROID_VERSION',
                'input_type' => 'text',
                'value' => '1',
                'options' => null,
                'class' => 'form-control',
                'extra' => json_encode(['required' => 'required']),
                'hint' => 'Please enter current Android version',
                'type' => 'version',
            ],
            [
                'label' => 'Android Force Update',
                'unique_name' => 'ANDROID_FORCE_UPDATE',
                'input_type' => 'select',
                'value' => 'No',
                'options' => json_encode([
                    ['name' => 'Yes', 'value' => 'Yes'],
                    ['name' => 'No', 'value' => 'No'],
                ]),
                'class' => 'form-select',
                'extra' => null,
                'hint' => 'Should Android update be forced?',
                'type' => 'version',
            ],
            [
                'label' => 'iOS Version',
                'unique_name' => 'IOS_VERSION',
                'input_type' => 'text',
                'value' => '1',
                'options' => null,
                'class' => 'form-control',
                'extra' => json_encode(['required' => 'required']),
                'hint' => 'Please enter current iOS version',
                'type' => 'version',
            ],
            [
                'label' => 'iOS Force Update',
                'unique_name' => 'IOS_FORCE_UPDATE',
                'input_type' => 'select',
                'value' => 'No',
                'options' => json_encode([
                    ['name' => 'Yes', 'value' => 'Yes'],
                    ['name' => 'No', 'value' => 'No'],
                ]),
                'class' => 'form-select',
                'extra' => null,
                'hint' => 'Should iOS update be forced?',
                'type' => 'version',
            ],
        ];

        foreach ($settings as &$setting) {
            $setting['created_at'] = now();
            $setting['updated_at'] = now();
        }

        unset($setting);

        // Clear existing settings before seeding
        DB::table('general_settings')->truncate();

        // Insert settings
        DB::table('general_settings')->insert($settings);

    }
}
