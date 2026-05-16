<?php

namespace App\Enums;

enum ResourceType: string
{
    case VIDEO = 'video';
    case PDF = 'pdf';
    case EXTERNAL_LINK = 'external_link';

    public function fileValidationRules(): array
    {
        return match ($this) {
            self::VIDEO => ['mimetypes:video/mp4,video/mpeg,video/x-matroska', 'max:1048576'], // 1GB limit
            self::PDF => ['mimetypes:application/pdf', 'max:51200'], // 50MB limit
            self::EXTERNAL_LINK => [],
        };
    }

    public function fileStoragePath(): string
    {
        return match ($this) {
            self::VIDEO => 'videos',
            self::PDF => 'pdfs',
            self::EXTERNAL_LINK => '',
        };
    }
}
