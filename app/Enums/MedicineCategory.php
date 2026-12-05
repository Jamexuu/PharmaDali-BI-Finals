<?php

namespace App\Enums;

use App\Traits\HasEnumValues;

enum MedicineCategory: string
{
    use HasEnumValues;

    case PainRelief = 'Pain Relief';
    case ColdAndFlu = 'Cold & Flu';
    case Antibiotics = 'Antibiotics';
    case Vitamins = 'Vitamins';
    case Maintenance = 'Maintenance';
    case FirstAid = 'First Aid';
}
