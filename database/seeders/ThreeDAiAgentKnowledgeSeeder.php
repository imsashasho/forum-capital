<?php

namespace Database\Seeders;

use App\Modules\ThreeD\Models\ThreeDAiAgentKnowledgeEntry;
use Illuminate\Database\Seeder;

/**
 * Seeds the topic taxonomy from ai-chat-upgrade-plan/07-knowledge-base-draft.md
 * as empty-answer entries — this operationalizes the content brief into the
 * actual Filament-editable structure (ThreeDAiAgentKnowledgeResource). Every
 * `answer` here is deliberately null: this seeder is scaffolding, not content
 * — see ai-chat-upgrade-plan/04-project-data-requirements.md for why answers
 * must never be invented. A content owner fills them in via /admin.
 */
class ThreeDAiAgentKnowledgeSeeder extends Seeder
{
    public function run(): void
    {
        $sortOrder = 0;

        foreach ($this->entries() as $entry) {
            $sortOrder += 10;

            $record = ThreeDAiAgentKnowledgeEntry::query()->updateOrCreate(
                ['topic' => $entry['topic']],
                [
                    'category' => $entry['category'],
                    'always_escalate' => $entry['always_escalate'] ?? false,
                    'is_active' => true,
                    'sort_order' => $sortOrder,
                ]
            );

            $drafts = $this->escalationDrafts()[$entry['topic']] ?? [];

            foreach ($entry['question_examples'] as $locale => $questionExample) {
                $translation = $record->translations()->firstOrNew(['locale' => $locale]);
                $translation->question_examples = $questionExample;

                // Only ever fills a blank. The previous `updateOrCreate(...,
                // ['answer' => null])` reset the answer on every run, and this
                // seeder is registered in DatabaseSeeder — so the second
                // `php artisan db:seed` silently wiped everything the content
                // team had written in /admin.
                if (trim((string) $translation->answer) === '') {
                    $translation->answer = $drafts[$locale] ?? null;
                }

                $translation->save();
            }
        }
    }


    /**
     * Answers for the ten `always_escalate` topics.
     *
     * These are the only answers this seeder ships, and deliberately so: each
     * states a **policy** ("this is decided individually, our team will walk you
     * through it"), never a fact. Nothing in them depends on which project this
     * install is — no figure, no date, no name — so they are safe to seed,
     * unlike the rest of the taxonomy, which needs the client
     * (see ai-chat-upgrade-plan/07-knowledge-base-draft.md).
     *
     * Why seed them at all, given §12 of the system prompt already handles an
     * unknown topic honestly: without an answer the entry is dropped from the
     * LLM context entirely (ThreeDAiAgentContextBuilder), so the visitor hears
     * "I don't have that on hand" where "that is handled case by case, let me
     * connect you" is equally honest and a far better answer to an investor
     * question. With an answer present the entry matches properly,
     * `always_escalate` fires by its own rule rather than by the fallback, and
     * `entities.topic` comes back so the question can be attributed.
     *
     * A client is free to replace any of these in /admin; the loop above never
     * overwrites what is already there.
     *
     * @return array<string, array<string, string>>
     */
    protected function escalationDrafts(): array
    {
        return [
            'hoa_governance' => [
                'uk' => 'Структуру управління спільнотою та правила HOA ми розбираємо індивідуально — вони прописані в пакеті документів до договору. Передам вас менеджеру: він надішле актуальні документи й відповість на конкретні питання.',
                'en' => 'How the community is governed and what the HOA rules cover is something we go through individually — it is set out in the document pack that comes with the purchase agreement. Let me put you in touch with our sales team, who can send you the current documents and answer the specifics.',
            ],
            'pricing_policy' => [
                'uk' => 'Умови по конкретному юніту обговорюються персонально — вони залежать від планування, строків і поточної пропозиції. Зʼєднаю вас із менеджером, щоб він назвав актуальні умови саме для того варіанта, який вас цікавить.',
                'en' => 'Terms on a specific residence are discussed personally — they depend on the layout, the timing and what is currently available. Let me connect you with our sales team so they can give you the current terms for the home you have in mind.',
            ],
            'rental_potential' => [
                'uk' => 'Оцінки орендної дохідності я в чаті не даю — це прогноз, який залежить від конкретного юніту, ринку й ваших планів. Менеджер може обговорити це з вами предметно й показати наявні дані.',
                'en' => 'I don\'t give rental-yield estimates here — that is a projection that depends on the specific residence, the market and your own plans. Our sales team can go through it with you properly and share the figures they have.',
            ],
            'str_policy' => [
                'uk' => 'Правила щодо короткострокової оренди прописані в документах спільноти й можуть відрізнятись для різних юнітів. Не хочу вводити вас в оману — передам вас менеджеру, він дасть точну відповідь і документ, де це зафіксовано.',
                'en' => 'Short-term rental rules are set out in the community documents and can differ between residences. I don\'t want to give you the wrong answer — our sales team can confirm the exact position and send you the document it is written in.',
            ],
            'contract_assignment' => [
                'uk' => 'Можливість переуступки контракту до завершення угоди регулюється самим договором і вирішується індивідуально. Це питання до менеджера — зʼєднаю вас, щоб ви отримали точну відповідь під вашу ситуацію.',
                'en' => 'Whether a contract can be assigned before closing is governed by the agreement itself and is handled case by case. That is one for our sales team — let me connect you so you get an answer that fits your situation.',
            ],
            'owner_occupied_pct' => [
                'uk' => 'Точну частку власників, які живуть у своїх резиденціях, я назвати не можу — ця цифра змінюється. Менеджер має актуальні дані й поділиться ними.',
                'en' => 'I can\'t give you an exact owner-occupancy figure — that number moves. Our sales team has the current data and can share it with you.',
            ],
            'rental_mgmt' => [
                'uk' => 'Щодо програми керування орендою — умови й партнери можуть змінюватись, тому краще почути це від менеджера, ніж від мене. Зʼєднаю вас.',
                'en' => 'On a rental management programme — the terms and the partners can change, so this is better heard from our sales team than from me. Let me connect you.',
            ],
            'delay_policy' => [
                'uk' => 'Що відбувається у разі зсуву строків, прописано у вашому договорі — і формулювання там конкретні. Передам вас менеджеру, щоб ви побачили точний текст, а не мій переказ.',
                'en' => 'What happens if the schedule moves is written into your agreement, and the wording there is specific. Let me hand you over to our sales team so you see the exact text rather than my paraphrase.',
            ],
            'escrow_info' => [
                'uk' => 'Де саме зберігається завдаток і на яких умовах — це частина договору, і я не братимусь переказувати її своїми словами. Менеджер надасть точні умови й підтвердні документи.',
                'en' => 'Where a deposit is held and on what terms is part of the agreement, and I won\'t paraphrase that. Our sales team can give you the exact terms and the supporting documents.',
            ],
            'permit_status' => [
                'uk' => 'Статус дозволів я підтверджувати не буду — це та інформація, яку варто отримати офіційно, а не з чату. Менеджер надасть актуальний статус і документи.',
                'en' => 'I won\'t confirm permit status from here — that is information you should have officially rather than from a chat. Our sales team can give you the current status and the paperwork.',
            ],
        ];
    }

    /**
     * @return array<int, array{topic: string, category: string, always_escalate?: bool, question_examples: array<string, string>}>
     */
    protected function entries(): array
    {
        return [
            // building
            ['topic' => 'developer', 'category' => 'building', 'question_examples' => ['uk' => 'Хто забудовник?', 'en' => 'Who is the developer?']],
            ['topic' => 'developer_portfolio', 'category' => 'building', 'question_examples' => ['uk' => 'Які ще проєкти вони будували?', 'en' => 'What other projects have they built?']],
            ['topic' => 'delivery_date', 'category' => 'building', 'question_examples' => ['uk' => 'Коли орієнтовний строк здачі?', 'en' => 'When is the estimated delivery date?']],
            ['topic' => 'construction_status', 'category' => 'building', 'question_examples' => ['uk' => 'Будівництво вже почалось?', 'en' => 'Has construction started yet?']],
            ['topic' => 'total_units', 'category' => 'building', 'question_examples' => ['uk' => 'Скільки всього юнітів/квартир?', 'en' => 'How many total units / homes are there?']],
            ['topic' => 'architect', 'category' => 'building', 'question_examples' => ['uk' => 'Хто архітектор?', 'en' => 'Who is the architect?']],
            ['topic' => 'interior_designer', 'category' => 'building', 'question_examples' => ['uk' => 'Хто робив дизайн інтер\'єрів?', 'en' => 'Who designed the interiors?']],
            ['topic' => 'pet_policy', 'category' => 'building', 'question_examples' => ['uk' => 'Чи можна з тваринами?', 'en' => 'Is the building pet-friendly?']],
            ['topic' => 'hoa_governance', 'category' => 'building', 'always_escalate' => true, 'question_examples' => ['uk' => 'Як влаштоване управління (HOA)?', 'en' => 'What is the HOA / community governance?']],
            ['topic' => 'gated_status', 'category' => 'building', 'question_examples' => ['uk' => 'Це закрита територія?', 'en' => 'Is this a gated community?']],
            ['topic' => 'security', 'category' => 'building', 'question_examples' => ['uk' => 'Яка охорона на території?', 'en' => 'What security does the community have?']],
            ['topic' => 'total_homes', 'category' => 'building', 'question_examples' => ['uk' => 'Скільки будинків у спільноті?', 'en' => 'How many homes are in the community?']],
            ['topic' => 'mgmt_company', 'category' => 'building', 'question_examples' => ['uk' => 'Яка керуюча компанія?', 'en' => 'What\'s the community management company?']],

            // location
            ['topic' => 'nearby_pois', 'category' => 'location', 'question_examples' => ['uk' => 'Що поруч?', 'en' => 'What\'s nearby?']],
            ['topic' => 'airport_distance', 'category' => 'location', 'question_examples' => ['uk' => 'Як далеко до аеропорту?', 'en' => 'How far is it from the airport?']],
            ['topic' => 'schools', 'category' => 'location', 'question_examples' => ['uk' => 'Які школи поруч?', 'en' => 'What are the schools nearby?']],
            ['topic' => 'walkability', 'category' => 'location', 'question_examples' => ['uk' => 'Який walkability score?', 'en' => 'What\'s the walkability score?']],
            ['topic' => 'waterfront_access', 'category' => 'location', 'question_examples' => ['uk' => 'Чи є доступ до пляжу/води?', 'en' => 'Is there beach / waterfront access?']],

            // pricing
            ['topic' => 'price_per_sqft', 'category' => 'pricing', 'question_examples' => ['uk' => 'Яка ціна за м²/sq ft?', 'en' => 'What\'s the price per square foot?']],
            ['topic' => 'pricing_policy', 'category' => 'pricing', 'always_escalate' => true, 'question_examples' => ['uk' => 'Ціни можна торгувати?', 'en' => 'Are prices negotiable?']],

            // fees
            ['topic' => 'hoa_fees', 'category' => 'fees', 'question_examples' => ['uk' => 'Які HOA-платежі?', 'en' => 'What are the HOA fees?']],
            ['topic' => 'hoa_coverage', 'category' => 'fees', 'question_examples' => ['uk' => 'Що входить у HOA?', 'en' => 'What does the HOA cover?']],
            ['topic' => 'cdd_fees', 'category' => 'fees', 'question_examples' => ['uk' => 'Чи є CDD fees?', 'en' => 'Are there CDD fees?']],
            ['topic' => 'closing_costs', 'category' => 'fees', 'question_examples' => ['uk' => 'Які витрати на закриття угоди?', 'en' => 'What are the closing costs?']],
            ['topic' => 'property_tax', 'category' => 'fees', 'question_examples' => ['uk' => 'Який орієнтовний податок на нерухомість?', 'en' => 'Is there a property tax estimate?']],

            // financing
            ['topic' => 'preferred_lenders', 'category' => 'financing', 'question_examples' => ['uk' => 'Чи працюєте з банками-партнерами?', 'en' => 'Do you work with preferred lenders?']],
            ['topic' => 'deposit_structure', 'category' => 'financing', 'question_examples' => ['uk' => 'Яка структура депозиту?', 'en' => 'What is the deposit structure?']],

            // amenities
            ['topic' => 'amenities_list', 'category' => 'amenities', 'question_examples' => ['uk' => 'Які зручнення включені?', 'en' => 'What amenities are included?']],
            ['topic' => 'concierge', 'category' => 'amenities', 'question_examples' => ['uk' => 'Чи є консьєрж?', 'en' => 'Is there a concierge?']],
            ['topic' => 'pool_heated', 'category' => 'amenities', 'question_examples' => ['uk' => 'Басейн підігрівається?', 'en' => 'Is the pool heated?']],
            ['topic' => 'courts', 'category' => 'amenities', 'question_examples' => ['uk' => 'Є тенісні/пікбол корти?', 'en' => 'Are there tennis / pickleball courts?']],
            ['topic' => 'golf', 'category' => 'amenities', 'question_examples' => ['uk' => 'Є поле для гольфу?', 'en' => 'Is there a golf course?']],
            ['topic' => 'amenity_access', 'category' => 'amenities', 'question_examples' => ['uk' => 'Зручнення доступні всім мешканцям?', 'en' => 'Are amenities open to all residents?']],
            ['topic' => 'marina', 'category' => 'amenities', 'question_examples' => ['uk' => 'Є причал/марина?', 'en' => 'Is there a boat dock or marina?']],

            // investor — legally sensitive, always_escalate by default (see file 04 §4.3)
            ['topic' => 'rental_potential', 'category' => 'investor', 'always_escalate' => true, 'question_examples' => ['uk' => 'Який орендний потенціал?', 'en' => 'What\'s the rental potential?']],
            ['topic' => 'str_policy', 'category' => 'investor', 'always_escalate' => true, 'question_examples' => ['uk' => 'Чи дозволена короткострокова оренда (Airbnb)?', 'en' => 'Is short-term rental allowed?']],
            ['topic' => 'contract_assignment', 'category' => 'investor', 'always_escalate' => true, 'question_examples' => ['uk' => 'Чи можна переуступити контракт до завершення угоди?', 'en' => 'Can I assign the contract before closing?']],
            ['topic' => 'owner_occupied_pct', 'category' => 'investor', 'always_escalate' => true, 'question_examples' => ['uk' => 'Який % власників проживає в юнітах?', 'en' => 'What percentage are owner-occupied?']],
            ['topic' => 'rental_mgmt', 'category' => 'investor', 'always_escalate' => true, 'question_examples' => ['uk' => 'Чи є програма керування орендою?', 'en' => 'Is there a rental management program?']],
            ['topic' => 'delay_policy', 'category' => 'investor', 'always_escalate' => true, 'question_examples' => ['uk' => 'Що якщо проєкт затримається?', 'en' => 'What happens if the project is delayed?']],
            ['topic' => 'escrow_info', 'category' => 'investor', 'always_escalate' => true, 'question_examples' => ['uk' => 'Де зберігається мій депозит?', 'en' => 'Where is my deposit held?']],
            ['topic' => 'permit_status', 'category' => 'investor', 'always_escalate' => true, 'question_examples' => ['uk' => 'Чи повністю отримані дозволи на будівництво?', 'en' => 'Is the project fully permitted?']],

            // unit_specs
            ['topic' => 'ceiling_height', 'category' => 'unit_specs', 'question_examples' => ['uk' => 'Яка висота стель?', 'en' => 'What are the ceiling heights?']],
            ['topic' => 'appliances', 'category' => 'unit_specs', 'question_examples' => ['uk' => 'Яка техніка входить у комплектацію?', 'en' => 'What appliances are included?']],
            ['topic' => 'standard_finishes', 'category' => 'unit_specs', 'question_examples' => ['uk' => 'Які стандартні оздоблення?', 'en' => 'What finishes come standard?']],
            ['topic' => 'customization', 'category' => 'unit_specs', 'question_examples' => ['uk' => 'Чи можна кастомізувати інтер\'єр?', 'en' => 'Can I customize the interior?']],
            ['topic' => 'parking', 'category' => 'unit_specs', 'question_examples' => ['uk' => 'Скільки паркомісць виділяється?', 'en' => 'How many parking spaces come with this?']],
            ['topic' => 'private_elevator', 'category' => 'unit_specs', 'question_examples' => ['uk' => 'Чи є приватний ліфт?', 'en' => 'Is there a private elevator?']],
            ['topic' => 'smart_home', 'category' => 'unit_specs', 'question_examples' => ['uk' => 'Які smart-home функції є?', 'en' => 'What smart home features are included?']],
            ['topic' => 'energy_certification', 'category' => 'unit_specs', 'question_examples' => ['uk' => 'Чи енергоефективний будинок / є сертифікація?', 'en' => 'Is the home energy efficient / LEED?']],
            ['topic' => 'yard', 'category' => 'unit_specs', 'question_examples' => ['uk' => 'Чи є приватний двір?', 'en' => 'Does the home have a private yard?']],
            ['topic' => 'garage', 'category' => 'unit_specs', 'question_examples' => ['uk' => 'Чи включений приватний гараж?', 'en' => 'Does it include a private garage?']],

            // reservation — informational only, no reservation UI flow (see plan file 06)
            ['topic' => 'deposit_amount', 'category' => 'reservation', 'question_examples' => ['uk' => 'Яка сума депозиту для резервації?', 'en' => 'What is the reservation deposit?']],
            ['topic' => 'deposit_refund_policy', 'category' => 'reservation', 'question_examples' => ['uk' => 'Депозит повертається?', 'en' => 'Is my deposit refundable?']],
            ['topic' => 'hold_duration', 'category' => 'reservation', 'question_examples' => ['uk' => 'На скільки тримається резерв?', 'en' => 'How long does the reservation hold?']],
            ['topic' => 'agent_required', 'category' => 'reservation', 'question_examples' => ['uk' => 'Можна зарезервувати без агента?', 'en' => 'Can I reserve without an agent?']],
            ['topic' => 'post_reservation_process', 'category' => 'reservation', 'question_examples' => ['uk' => 'Що відбувається після резервації?', 'en' => 'What happens after I reserve?']],
            ['topic' => 'purchase_agreement_timeline', 'category' => 'reservation', 'question_examples' => ['uk' => 'Коли підписується договір купівлі?', 'en' => 'When do I sign the purchase agreement?']],
            ['topic' => 'design_selection_process', 'category' => 'reservation', 'question_examples' => ['uk' => 'Чи можна вибрати оздоблення після резервації?', 'en' => 'Can I make design selections after?']],
        ];
    }
}
