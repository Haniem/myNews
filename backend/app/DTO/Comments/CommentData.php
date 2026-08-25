<?php

namespace App\DTO\Comments;

use Illuminate\Http\UploadedFile;

final readonly class CommentData
{
    /** @param list<UploadedFile> $images */
    public function __construct(public string $body, public array $images = []) {}

    public static function fromRequest(array $validated, array $images = []): self
    {
        return new self($validated['body'], $images);
    }
}
