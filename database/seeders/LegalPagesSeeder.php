<?php

namespace Database\Seeders;

use App\Modules\Pages\Enums\PageRenderMode;
use App\Modules\Pages\Models\Page;
use App\Modules\Pages\Models\PageBlock;
use App\Modules\Pages\Models\PageBlockTranslation;
use App\Modules\Pages\Support\PageBlocks\PageBlockTypes;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class LegalPagesSeeder extends Seeder
{
    public function run(): void
    {
        $page = Page::query()->updateOrCreate(
            ['key' => 'privacy-policy'],
            [
                'slug' => 'privacy-policy',
                'title' => ['uk' => 'Політика конфіденційності', 'en' => 'Privacy Policy'],
                'render_mode' => PageRenderMode::Builder->value,
                'is_active' => true,
                'is_deletable' => true,
                'position' => 100,
            ]
        );

        if ($page->blocks()->exists()) {
            return;
        }

        $contentUk = <<<'HTML'
            <p>Ця Політика конфіденційності визначає порядок збору, використання та захисту персональних даних відвідувачів сайту Forum Capital відповідно до Закону України «Про захист персональних даних».</p>
            <h3>Які дані ми збираємо</h3>
            <p>При заповненні форм зворотного зв'язку на сайті ми можемо збирати: ім'я, номер телефону, електронну адресу та текст повідомлення, яке Ви залишаєте.</p>
            <h3>Мета обробки даних</h3>
            <p>Надані дані використовуються виключно для зворотного зв'язку з Вами щодо проєктів компанії, консультацій та обробки Вашого звернення. Ми не передаємо Ваші дані третім особам, окрім випадків, передбачених законодавством України.</p>
            <h3>Ваші права</h3>
            <p>Ви маєте право у будь-який момент відкликати згоду на обробку персональних даних, а також вимагати їх виправлення або видалення, звернувшись за контактами, вказаними в розділі «Контакти» цього сайту.</p>
            HTML;

        $contentEn = <<<'HTML'
            <p>This Privacy Policy describes how Forum Capital collects, uses and protects the personal data of website visitors, in accordance with the Law of Ukraine "On Personal Data Protection".</p>
            <h3>What data we collect</h3>
            <p>When you fill in a contact form on this site, we may collect your name, phone number, email address and the message you leave.</p>
            <h3>Purpose of processing</h3>
            <p>The data provided is used solely to get in touch with you regarding the company's projects, consultations and handling your enquiry. We do not share your data with third parties except as required by Ukrainian law.</p>
            <h3>Your rights</h3>
            <p>You may withdraw your consent to the processing of your personal data at any time, and request its correction or deletion, by using the contact details listed in the "Contacts" section of this site.</p>
            HTML;

        $block = PageBlock::create([
            'page_id' => $page->id,
            'type' => PageBlockTypes::RICH_TEXT,
            'key' => 'privacy_policy_content',
            'label' => 'Текст політики конфіденційності',
            'position' => 1,
            'is_active' => true,
        ]);

        PageBlockTranslation::create([
            'page_block_id' => $block->id,
            'locale' => 'uk',
            'data' => [
                'title' => '',
                'content_html' => $contentUk,
            ],
        ]);

        PageBlockTranslation::create([
            'page_block_id' => $block->id,
            'locale' => 'en',
            'data' => [
                'title' => '',
                'content_html' => $contentEn,
            ],
        ]);

        Cache::flush();
    }
}
