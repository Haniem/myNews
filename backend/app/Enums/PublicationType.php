<?php

namespace App\Enums;

enum PublicationType: string
{
    case News = 'news';
    case Announcement = 'announcement';
    case Event = 'event';
    case Official = 'official';
    case Alert = 'alert';
}
