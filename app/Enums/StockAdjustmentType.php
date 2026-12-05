<?php

namespace App\Enums;

use App\Traits\HasEnumValues;

enum StockAdjustmentType: string
{
    use HasEnumValues;

    case In = 'in';
    case Out = 'out';
}
