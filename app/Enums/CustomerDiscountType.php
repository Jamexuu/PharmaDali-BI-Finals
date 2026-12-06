<?php

namespace App\Enums;

use App\Traits\HasEnumValues;

enum CustomerDiscountType: string
{
    use HasEnumValues;

    case Regular = 'regular';
    case SeniorPwd = 'senior_pwd';
}
