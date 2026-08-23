<?php

namespace App\Enums;

enum PublicationStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Published = 'published';
    case Rejected = 'rejected';
    case Hidden = 'hidden';
    case Archived = 'archived';
}
