<?php

namespace Database\Seeders;

use App\Modules\Shared\Support\Translations\LangFileManager;
use Illuminate\Database\Seeder;

class TranslationGroupsSeeder extends Seeder
{
    public function run(): void
    {
        $manager = app(LangFileManager::class);

        $manager->ensureGroup('common', [
            'read_more' => 'Read more',
            'back' => 'Back',
        ]);
        $manager->ensureGroup('header', [
            'callback_button' => 'Request callback',
        ]);
        $manager->ensureGroup('footer', [
            'address' => 'Company address',
        ]);
        $manager->ensureGroup('home', [
            'hero_title' => 'Home page',
            'hero_text' => 'Starter skeleton for CMS/admin panel.',
        ]);
    }
}
