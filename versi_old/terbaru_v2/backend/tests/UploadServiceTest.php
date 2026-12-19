<?php
declare(strict_types=1);
use LaciToko\Services\UploadService;
use PHPUnit\Framework\TestCase;
use Slim\Psr7\UploadedFile;

/** Regresi: foto produk harus terbaca Nginx (user lain) walau PHP-FPM berumask ketat; bukti bayar tetap tertutup. */
final class UploadServiceTest extends TestCase
{
    private string $base;
    private int $oldUmask;
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        $this->base = sys_get_temp_dir() . '/laci-up-' . bin2hex(random_bytes(4));
        mkdir($this->base, 0755);
        $this->oldUmask = umask(0077); // meniru lingkungan yang membuat folder/file serba tertutup
    }

    protected function tearDown(): void
    {
        umask($this->oldUmask);
        exec('rm -rf ' . escapeshellarg($this->base));
    }

    private function upload(): UploadedFile
    {
        $tmp = tempnam(sys_get_temp_dir(), 'png');
        file_put_contents($tmp, base64_decode(self::PNG));
        return new UploadedFile($tmp, 'foto.png', 'image/png', filesize($tmp), UPLOAD_ERR_OK);
    }

    private function mode(string $rel): int { clearstatcache(); return fileperms($this->base . '/' . $rel) & 0777; }

    public function testPublicUploadIsReadableByWebServerEvenWithStrictUmask(): void
    {
        $r = (new UploadService($this->base))->saveImage($this->upload(), 'public/products');
        $this->assertSame([0755, 0755, 0644], [$this->mode('public'), $this->mode('public/products'), $this->mode($r['path'])]);
    }

    public function testPrivateProofStaysClosed(): void
    {
        $r = (new UploadService($this->base))->saveImage($this->upload(), 'private/proofs');
        $this->assertSame([0750, 0750, 0640], [$this->mode('private'), $this->mode('private/proofs'), $this->mode($r['path'])]);
    }

    public function testExistingBrokenFolderIsHealedOnNextUpload(): void
    {
        mkdir($this->base . '/public/products', 0750, true);
        chmod($this->base . '/public', 0750);
        (new UploadService($this->base))->saveImage($this->upload(), 'public/products');
        $this->assertSame([0755, 0755], [$this->mode('public'), $this->mode('public/products')]);
    }

    public function testFixPermissionsHealsOldFilesAndIsIdempotent(): void
    {
        mkdir($this->base . '/public/products', 0750, true);
        mkdir($this->base . '/private/proofs', 0755, true);
        file_put_contents($this->base . '/public/products/lama.png', 'x'); chmod($this->base . '/public/products/lama.png', 0600);
        file_put_contents($this->base . '/private/proofs/bukti.png', 'x'); chmod($this->base . '/private/proofs/bukti.png', 0644);
        $n = UploadService::fixPermissions($this->base);
        $this->assertGreaterThanOrEqual(4, $n);
        $this->assertSame([0644, 0755, 0640, 0750], [$this->mode('public/products/lama.png'), $this->mode('public/products'), $this->mode('private/proofs/bukti.png'), $this->mode('private/proofs')]);
        $this->assertSame(0, UploadService::fixPermissions($this->base));
    }
}
