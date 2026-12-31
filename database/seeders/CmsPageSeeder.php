<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CmsPageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $pages = [
            [
                'title' => 'About Us',
                'slug' => 'about-us',
                'content' => 'Learn more about Kidoree, our mission, vision, and how we connect hosts and attendees through meaningful activities and experiences.',
            ],
            [
                'title' => 'Terms & Conditions',
                'slug' => 'terms-and-conditions',
                'content' => 'Read the terms and conditions governing the use of the Kidoree platform, including user responsibilities, hosting activities, bookings, and platform usage.',
            ],
            [
                'title' => 'Privacy Policy',
                'slug' => 'privacy-policy',
                'content' => 'Understand how Kidoree collects, uses, stores, and protects your personal information and data when you use our platform.',
            ],
            [
                'title' => 'Help & Support',
                'slug' => 'help-and-support',
                'content' => 'Find answers to common questions and get assistance with your account, hosting activities, bookings, and other platform-related issues.',
            ],
        ];

        foreach ($pages as $page) {
            DB::table('contents')->updateOrInsert(
                [
                    'slug' => $page['slug'],
                ],
                [
                    'title' => $page['title'],
                    'content' => $page['content'],
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }
}
