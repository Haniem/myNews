<?php

namespace App\Enums;

enum OrganizationType: string
{
    case Business = 'business';
    case NonProfit = 'non_profit';
    case Government = 'government';
}
