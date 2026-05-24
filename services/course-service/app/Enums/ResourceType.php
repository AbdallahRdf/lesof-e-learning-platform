<?php

namespace App\Enums;

enum ResourceType: string
{
    case VIDEO = 'video';
    case PDF = 'pdf';
    case EXTERNAL_LINK = 'external_link';
}
