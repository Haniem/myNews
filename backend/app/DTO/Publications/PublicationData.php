<?php

namespace App\DTO\Publications;

use Illuminate\Http\UploadedFile;

final readonly class PublicationData
{
    /** @param array<string, mixed> $attributes @param list<UploadedFile> $attachments */
    public function __construct(
        public array $attributes,
        public ?UploadedFile $cover,
        public array $attachments,
    ) {}

    public static function fromRequest(array $validated, ?UploadedFile $cover, array $attachments): self
    {
        return new self($validated, $cover, $attachments);
    }
}
