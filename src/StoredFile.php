<?php
declare(strict_types=1);

namespace UploadSeguro;

final readonly class StoredFile
{
    public function __construct(
        public string $storedName,
        public string $path,
        public string $mimeType,
        public int $size,
        public string $originalName,
    ) {}
}
