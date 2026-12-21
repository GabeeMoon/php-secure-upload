<?php
declare(strict_types=1);

namespace UploadSeguro;

/** Dados de um arquivo recebido, no formato do $_FILES, mas testável. */
final readonly class UploadedFileData
{
    public function __construct(
        public string $tmpPath,
        public string $originalName,
        public int $size,
        public int $error = UPLOAD_ERR_OK,
    ) {}

    /** @param array{tmp_name:string,name:string,size:int,error:int} $file */
    public static function fromFilesArray(array $file): self
    {
        return new self($file['tmp_name'], $file['name'], (int) $file['size'], (int) $file['error']);
    }
}
