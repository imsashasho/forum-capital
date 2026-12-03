<?php

namespace App\Modules\Pages\Support\PageBlocks;

class PageBlockTypes
{
    public const HERO = 'hero';
    public const RICH_TEXT = 'rich_text';
    public const ADVANTAGES_CARDS = 'advantages_cards';
    public const METRICS_LIST = 'metrics_list';
    public const LOCATION_MAP = 'location_map';
    public const GALLERY = 'gallery';
    public const DOCUMENTS_LIST = 'documents_list';
    public const DEVELOPER_INFO = 'developer_info';
    public const CONTACT_CTA = 'contact_cta';
    public const HERO_REPEATER = 'hero_repeater';
    public const HOUSES_TYPE = 'houses_type';
    public const FAQ = 'faq';
    
    // Нові блоки для головної сторінки
    public const HOME_HERO = 'home_hero';
    public const HOME_PROJECTS = 'home_projects';
    public const HOME_ABOUT = 'home_about';
    public const HOME_PARTNERS = 'home_partners';
    public const HOME_NEWS = 'home_news';

    // Нові блоки для сторінки Про нас
    public const ABOUT_HERO = 'about_hero';
    public const ABOUT_GRID = 'about_grid';
    public const ABOUT_PRIORITIES = 'about_priorities';
    public const ABOUT_EVOLUTION = 'about_evolution';
    public const ABOUT_TODAY = 'about_today';

    public static function options(): array
    {
        return [
            self::HERO => __('admin.page_blocks.hero'),
            self::HERO_REPEATER => __('admin.page_blocks.repeater'),
            self::RICH_TEXT => __('admin.page_blocks.rich_text'),
            self::ADVANTAGES_CARDS => __('admin.page_blocks.advantages_cards'),
            self::METRICS_LIST => __('admin.page_blocks.metrics_list'),
            self::LOCATION_MAP => __('admin.page_blocks.location_map'),
            self::GALLERY => __('admin.page_blocks.gallery'),
            self::DOCUMENTS_LIST => __('admin.page_blocks.documents_list'),
            self::DEVELOPER_INFO => __('admin.page_blocks.developer_info'),
            self::CONTACT_CTA => __('admin.page_blocks.contact_cta'),
            self::HOUSES_TYPE => __('admin.page_blocks.houses_type'),
            self::FAQ => __('admin.page_blocks.faq'),

            self::HOME_HERO => __('Головий екран (Головна)'),
            self::HOME_PROJECTS => __('Проєкти (Головна)'),
            self::HOME_ABOUT => __('Про забудовника (Головна)'),
            self::HOME_PARTNERS => __('Партнери (Головна)'),
            self::HOME_NEWS => __('Новини (Головна)'),

            self::ABOUT_HERO => __('Головний екран (Про нас)'),
            self::ABOUT_GRID => __('Про компанію та мозаїка об\'єктів (Про нас)'),
            self::ABOUT_PRIORITIES => __('Фундаментальні пріоритети (Про нас)'),
            self::ABOUT_EVOLUTION => __('Еволюція досвіду (Про нас)'),
            self::ABOUT_TODAY => __('Сьогодні та перспективні проєкти (Про нас)'),
        ];
    }

    public static function values(): array
    {
        return array_keys(self::options());
    }
}
