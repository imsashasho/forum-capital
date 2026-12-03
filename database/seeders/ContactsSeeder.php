<?php

namespace Database\Seeders;

use App\Modules\Contacts\Models\Contact;
use Illuminate\Database\Seeder;

class ContactsSeeder extends Seeder
{
    public function run(): void
    {
        $mapUrl = 'https://maps.google.com/?q=01015%20%D0%BC.%20%D0%9A%D0%B8%D1%97%D0%B2%2C%20%D0%B2%D1%83%D0%BB.%20%D0%A1%D1%82%D0%B0%D1%80%D0%BE%D0%BD%D0%B0%D0%B2%D0%BE%D0%B4%D0%BD%D0%B8%D1%86%D1%8C%D0%BA%D0%B0%2C%2013-%D0%90';

        $attributes = [
            'phones' => ['+38 067 077 7183'],
            'emails' => ['info@forum-capital.ua'],
            'social_links' => [
                ['name' => 'Facebook', 'url' => 'https://www.facebook.com/forumcapital.ua/'],
                ['name' => 'Instagram', 'url' => 'https://instagram.com/forum_capital'],
                ['name' => 'YouTube', 'url' => 'https://www.youtube.com/channel/UCaiGJFUy-H9UB8g7K21rgOA'],
            ],
            'sales_address' => [
                'uk' => '01015 м. Київ, вул. Старонаводницька, 13-А',
                'en' => '13-A Staronavodnytska St, Kyiv, 01015',
            ],
            'sales_map_url' => [
                'uk' => $mapUrl,
                'en' => $mapUrl,
            ],
            'office_latitude' => 50.427,
            'office_longitude' => 30.546,
            'complex_address' => [
                'uk' => '01015 м. Київ, вул. Старонаводницька, 13-А',
                'en' => '13-A Staronavodnytska St, Kyiv, 01015',
            ],
            'complex_map_url' => [
                'uk' => $mapUrl,
                'en' => $mapUrl,
            ],
            'work_schedule' => [
                'uk' => [
                    ['row_text' => 'Пн - Пт 9:00 - 18:00'],
                    ['row_text' => 'Сб 10:00 - 14:00'],
                    ['row_text' => 'Нд вихідний'],
                ],
                'en' => [
                    ['row_text' => 'Mon - Fri 9:00 AM - 6:00 PM'],
                    ['row_text' => 'Sat 10:00 AM - 2:00 PM'],
                    ['row_text' => 'Sun closed'],
                ],
            ],
        ];

        $contact = Contact::query()->first();

        if ($contact) {
            $contact->update($attributes);

            return;
        }

        Contact::query()->create($attributes);
    }
}
