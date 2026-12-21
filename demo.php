<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use UploadSeguro\SecureUploader;
use UploadSeguro\UploadedFileData;
use UploadSeguro\UploadRejectedException;

$uploader = new SecureUploader(__DIR__ . '/storage');
$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8Xw8AAwMCAO+ip1sAAAAASUVORK5CYII=');

$tmp = tempnam(sys_get_temp_dir(), 'upload-');
file_put_contents($tmp, $png);
$stored = $uploader->store(new UploadedFileData($tmp, 'foto-produto.png', filesize($tmp)));
echo "=== Arquivo válido (PNG de verdade) ===\n";
echo json_encode([
    'nome_original' => $stored->originalName,
    'nome_gravado' => $stored->storedName,
    'mime_real' => $stored->mimeType,
    'tamanho_bytes' => $stored->size,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n\n";

$tmp = tempnam(sys_get_temp_dir(), 'upload-');
file_put_contents($tmp, "<?php echo 'disfarçado';");
echo "=== Arquivo disfarçado (PHP com nome .png) ===\n";
try {
    $uploader->store(new UploadedFileData($tmp, 'foto.png', filesize($tmp)));
    echo "ACEITO (não deveria)\n";
} catch (UploadRejectedException $e) {
    echo 'Rejeitado [' . $e->reason . ']: ' . $e->getMessage() . "\n";
    unlink($tmp);
}
