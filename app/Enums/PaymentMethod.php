<?php

namespace App\Enums;

use App\Traits\HasEnumValues;

enum PaymentMethod: string
{
    use HasEnumValues;

    case Cash = 'cash';
    case Gcash = 'gcash';
    case Card = 'card';
}
