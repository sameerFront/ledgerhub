<?php

namespace App\Enums;

/**
 * Currencies a company can invoice in (ISO 4217).
 */
enum Currency: string
{
    case AED = 'AED';
    case EUR = 'EUR';
    case GBP = 'GBP';
    case IQD = 'IQD';
    case JOD = 'JOD';
    case KWD = 'KWD';
    case SAR = 'SAR';
    case TRY = 'TRY';
    case USD = 'USD';
}
