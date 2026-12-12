<?php

declare(strict_types=1);

namespace App\Enums;

enum EquipmentType: string
{
    case DryVan = 'dry_van';
    case Reefer = 'reefer';
    case Flatbed = 'flatbed';
    case StepDeck = 'step_deck';
    case PowerOnly = 'power_only';
    case BoxTruck = 'box_truck';
    case Hotshot = 'hotshot';

    public function label(): string
    {
        return match ($this) {
            self::DryVan => 'Dry Van',
            self::Reefer => 'Reefer',
            self::Flatbed => 'Flatbed',
            self::StepDeck => 'Step Deck',
            self::PowerOnly => 'Power Only',
            self::BoxTruck => 'Box Truck',
            self::Hotshot => 'Hotshot',
        };
    }
}
