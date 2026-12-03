<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Вміст сайту живе РІВНО В ОДНОМУ місці — database/seeders/data/cms-content.json.
 *
 * Робочий цикл:
 *   1. наповнюємо/правимо в адмінці
 *   2. php artisan cms:export          — знімає дамп у cms-content.json
 *   3. комітимо JSON                   — історія змін контенту в git
 *   4. php artisan db:seed             — розгортає той самий вміст будь-де
 *
 * Нижче лишився тільки каркас, якого в дампі немає: ролі, адмін-користувач,
 * дефолти модулів і мовні файли. Усе, що стосується контенту (проєкти, хід
 * будівництва, новини, сторінки, контакти), тягне CmsContentSeeder.
 *
 * Старі контент-сідери (ConstructionSeeder, ConstructionProgressSeeder,
 * RealProjectDataSeeder, RealProjectProgressSeeder, ProjectPhotosSeeder,
 * NewsSeeder, ContactsSeeder, SystemPagesSeeder, HomepageBlocksSeeder,
 * AboutPageBlocksSeeder, LegalPagesSeeder) СВІДОМО тут не викликаються: вони
 * дублювали б те саме з іншими значеннями, а RealProjectDataSeeder ще й робив
 * clearMediaCollection() — тобто зносив медіа, які потім доводилось чіпляти
 * наново. Файли лишились у теці як історія; якщо колись знадобиться підняти
 * демо-дані з нуля — їх можна викликати руками через db:seed --class=...
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            // --- каркас: те, чого немає (і не має бути) у дампі контенту ---
            RoleSeeder::class,
            AdminUserSeeder::class,
            // створює рядок settings з дефолтами, зокрема для полів, які
            // cms:export навмисно не вивантажує (токени CRM, ключі, скрипти)
            SettingsSeeder::class,
            \App\Modules\ThreeD\Database\Seeders\ThreeDSettingsSeeder::class,
            // пише мовні файли (lang/*), а не базу
            TranslationGroupsSeeder::class,
            ThreeDAiAgentKnowledgeSeeder::class,

            // --- увесь контент, знятий з адмінки ---
            CmsContentSeeder::class,
        ]);
    }
}
