<?php
declare(strict_types=1);

namespace UploadSeguro\Tests;

use PHPUnit\Framework\TestCase;
use UploadSeguro\SecureUploader;
use UploadSeguro\UploadedFileData;
use UploadSeguro\UploadRejectedException;

final class SecureUploaderTest extends TestCase
{
    private string $dir;
    private string $storage;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/upload-seguro-' . bin2hex(random_bytes(6));
        $this->storage = $this->dir . '/storage';
        mkdir($this->dir, 0777, true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->storage . '/*') ?: [] as $f) { unlink($f); }
        @rmdir($this->storage);
        foreach (glob($this->dir . '/*') ?: [] as $f) { unlink($f); }
        @rmdir($this->dir);
    }

    private function tempFile(string $contents): string
    {
        $path = $this->dir . '/tmp-' . bin2hex(random_bytes(6));
        file_put_contents($path, $contents);
        return $path;
    }

    private function pngBytes(): string
    {
        // PNG 1x1 válido.
        return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8Xw8AAwMCAO+ip1sAAAAASUVORK5CYII=');
    }

    public function testAcceptsValidPngAndStoresWithRandomName(): void
    {
        $tmp = $this->tempFile($this->pngBytes());
        $stored = (new SecureUploader($this->storage))->store(
            new UploadedFileData($tmp, 'foto-produto.png', filesize($tmp))
        );

        self::assertSame('image/png', $stored->mimeType);
        self::assertMatchesRegularExpression('/^[a-f0-9]{32}\.png$/', $stored->storedName);
        self::assertNotSame('foto-produto.png', $stored->storedName);
        self::assertFileExists($stored->path);
    }

    public function testRejectsDisguisedFileWithFakePngExtension(): void
    {
        $tmp = $this->tempFile("<?php echo 'não é imagem';");
        try {
            (new SecureUploader($this->storage))->store(new UploadedFileData($tmp, 'foto.png', filesize($tmp)));
            self::fail('Deveria rejeitar MIME disfarçado.');
        } catch (UploadRejectedException $e) {
            self::assertSame('mime_not_allowed', $e->reason);
        }
    }

    public function testRejectsFileOverSizeLimit(): void
    {
        $tmp = $this->tempFile($this->pngBytes() . str_repeat("\0", 2048));
        try {
            (new SecureUploader($this->storage, maxBytes: 1024))->store(new UploadedFileData($tmp, 'foto.png', filesize($tmp)));
            self::fail('Deveria rejeitar arquivo acima do limite.');
        } catch (UploadRejectedException $e) {
            self::assertSame('too_large', $e->reason);
        }
    }

    public function testRejectsExtensionThatDoesNotMatchContent(): void
    {
        $tmp = $this->tempFile($this->pngBytes());
        try {
            (new SecureUploader($this->storage))->store(new UploadedFileData($tmp, 'foto.php', filesize($tmp)));
            self::fail('Deveria rejeitar extensão incoerente com o conteúdo.');
        } catch (UploadRejectedException $e) {
            self::assertSame('extension_mismatch', $e->reason);
        }
    }

    public function testRejectsUploadError(): void
    {
        $tmp = $this->tempFile($this->pngBytes());
        try {
            (new SecureUploader($this->storage))->store(new UploadedFileData($tmp, 'foto.png', 0, UPLOAD_ERR_PARTIAL));
            self::fail('Deveria rejeitar upload incompleto.');
        } catch (UploadRejectedException $e) {
            self::assertSame('upload_error', $e->reason);
        }
    }

    public function testGeneratedNamesAreUnique(): void
    {
        $uploader = new SecureUploader($this->storage);
        $names = [];
        for ($i = 0; $i < 5; $i++) {
            $tmp = $this->tempFile($this->pngBytes());
            $names[] = $uploader->store(new UploadedFileData($tmp, 'foto.png', filesize($tmp)))->storedName;
        }
        self::assertCount(5, array_unique($names));
    }
}
