<?php
declare(strict_types=1);

namespace UploadSeguro;

/**
 * Recebe um arquivo enviado e só grava se ele passar em todas as checagens:
 * erro de upload, tamanho, MIME real (finfo) dentro da allowlist e extensão
 * coerente com o conteúdo. O nome gravado é aleatório, gerado no servidor,
 * e o destino fica fora da raiz pública.
 */
final class SecureUploader
{
    /** MIME real permitido => extensão gravada no servidor. */
    private const ALLOWED = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'application/pdf' => 'pdf',
    ];

    public function __construct(
        private readonly string $storageDir,
        private readonly int $maxBytes = 2 * 1024 * 1024,
    ) {}

    public function store(UploadedFileData $file): StoredFile
    {
        if ($file->error !== UPLOAD_ERR_OK) {
            throw new UploadRejectedException('upload_error', 'Falha no envio do arquivo (código ' . $file->error . ').');
        }
        if (!is_file($file->tmpPath)) {
            throw new UploadRejectedException('missing_file', 'Arquivo temporário não encontrado.');
        }

        $size = filesize($file->tmpPath);
        if ($size === false || $size === 0) {
            throw new UploadRejectedException('empty_file', 'Arquivo vazio.');
        }
        if ($size > $this->maxBytes) {
            throw new UploadRejectedException('too_large', sprintf('Arquivo com %d bytes excede o limite de %d bytes.', $size, $this->maxBytes));
        }

        // MIME real do conteúdo. Extensão e $_FILES['type'] são controlados
        // por quem envia, então não servem como validação.
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->tmpPath);
        if ($mime === false || !isset(self::ALLOWED[$mime])) {
            throw new UploadRejectedException('mime_not_allowed', 'Tipo de arquivo não permitido: ' . ($mime ?: 'desconhecido') . '.');
        }

        $expectedExt = self::ALLOWED[$mime];
        $givenExt = strtolower(pathinfo($file->originalName, PATHINFO_EXTENSION));
        $givenExt = $givenExt === 'jpeg' ? 'jpg' : $givenExt;
        if ($givenExt !== $expectedExt) {
            throw new UploadRejectedException('extension_mismatch', sprintf('Extensão .%s não corresponde ao conteúdo (%s).', $givenExt, $mime));
        }

        if (!is_dir($this->storageDir) && !mkdir($this->storageDir, 0750, true) && !is_dir($this->storageDir)) {
            throw new UploadRejectedException('storage_error', 'Não foi possível preparar o diretório de destino.');
        }

        $storedName = bin2hex(random_bytes(16)) . '.' . $expectedExt;
        $destination = rtrim($this->storageDir, '/') . '/' . $storedName;

        $moved = is_uploaded_file($file->tmpPath)
            ? move_uploaded_file($file->tmpPath, $destination)
            : rename($file->tmpPath, $destination);
        if (!$moved) {
            throw new UploadRejectedException('storage_error', 'Não foi possível gravar o arquivo.');
        }

        return new StoredFile($storedName, $destination, $mime, $size, $file->originalName);
    }
}
