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
            self::VIDEO => ['mimetypes:video/mp4,video/mpeg,video/x-matroska', 'max:102400'], // 100MB limit
            self::PDF => ['mimetypes:application/pdf', 'max:10240'], // 10MB limit
            self::EXTERNAL_LINK => [],
        };
    }

    public function fileStoragePath(): string
    {
        return match ($this) {
            self::VIDEO => 'lessons/videos',
            self::PDF => 'lessons/pdfs',
            self::EXTERNAL_LINK => '',
        };
    }
}
