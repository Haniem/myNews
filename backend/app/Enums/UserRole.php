<?php

namespace App\Enums;

enum UserRole: string
{
    case Resident = 'resident';
    case Moderator = 'moderator';
    case Administrator = 'administrator';
}
