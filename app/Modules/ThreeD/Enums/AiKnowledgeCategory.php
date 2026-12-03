<?php

namespace App\Modules\ThreeD\Enums;

enum AiKnowledgeCategory: string
{
    case Building = 'building';
    case Location = 'location';
    case Pricing = 'pricing';
    case Fees = 'fees';
    case Financing = 'financing';
    case Amenities = 'amenities';
    case Investor = 'investor';
    case UnitSpecs = 'unit_specs';
    case Reservation = 'reservation';

    public static function options(): array
    {
        return [
            self::Building->value => 'Building',
            self::Location->value => 'Location',
            self::Pricing->value => 'Pricing',
            self::Fees->value => 'Fees',
            self::Financing->value => 'Financing',
            self::Amenities->value => 'Amenities',
            self::Investor->value => 'Investor',
            self::UnitSpecs->value => 'Unit specs',
            self::Reservation->value => 'Reservation',
        ];
    }
}
