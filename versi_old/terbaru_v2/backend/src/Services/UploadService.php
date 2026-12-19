<?php
declare(strict_types=1);
namespace LaciToko\Services;

use InvalidArgumentException;
use Psr\Http\Message\UploadedFileInterface;

/** Validasi ketat gambar unggahan: ukuran, MIME asli (finfo), isi gambar valid, nama acak. */
final class UploadService
{
    private const MAX_BYTES = 5 * 1024 * 1024;
    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public function __construct(private string $baseDir) {}

    /** @return array{path:string,mime:string} path relatif terhadap baseDir */
    public function saveImage(?UploadedFileInterface $f, string $subdir): array
    {
        if ($f === null || $f->getError() !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('Unggahan gagal atau tidak ada file');
        }
        if ((int)$f->getSize() > self::MAX_BYTES) {
            throw new InvalidArgumentException('Ukuran file maksimal 5 MB');
        }
        $tmp = (string)$f->getStream()->getMetadata('uri');
        $mime = (string)(new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
        if (!isset(self::TYPES[$mime]) || @getimagesize($tmp) === false) {
            throw new InvalidArgumentException('File harus berupa gambar JPG, PNG, atau WebP yang valid');
        }
        [$dirMode, $fileMode] = self::modes($subdir);
        $dir = rtrim($this->baseDir, '/') . '/' . $subdir;
        $path = rtrim($this->baseDir, '/');
        foreach (explode('/', $subdir) as $segment) { // buat & setel hak akses tiap tingkat folder (tidak bergantung umask)
            $path .= '/' . $segment;
            if (!is_dir($path) && !mkdir($path, $dirMode) && !is_dir($path)) {
                throw new \RuntimeException('Folder unggahan tidak dapat dibuat');
            }
            @chmod($path, $dirMode);
        }
        $name = bin2hex(random_bytes(16)) . '.' . self::TYPES[$mime];
        $f->moveTo("$dir/$name");
        @chmod("$dir/$name", $fileMode);
        return ['path' => "$subdir/$name", 'mime' => $mime];
    }

    /**
     * Folder/file publik harus bisa DIBACA Nginx (user berbeda dari PHP-FPM di Docker) → 0755/0644.
     * Folder/file privat (bukti bayar) tertutup untuk selain pemilik/grup → 0750/0640.
     * @return array{0:int,1:int} [mode folder, mode file]
     */
    private static function modes(string $subdir): array
    {
        return ($subdir === 'public' || str_starts_with($subdir, 'public/')) ? [0755, 0644] : [0750, 0640];
    }

    /** Memperbaiki hak akses seluruh unggahan yang sudah ada (mis. foto lama yang terlanjur tidak terbaca Nginx). @return int jumlah entri yang diubah */
    public static function fixPermissions(string $baseDir): int
    {
        $changed = 0;
        foreach (['public' => [0755, 0644], 'private' => [0750, 0640]] as $top => [$dirMode, $fileMode]) {
            $root = rtrim($baseDir, '/') . '/' . $top;
            if (!is_dir($root)) { continue; }
            $targets = [$root => $dirMode];
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::SELF_FIRST);
            foreach ($it as $path => $info) { $targets[(string)$path] = $info->isDir() ? $dirMode : $fileMode; }
            foreach ($targets as $path => $mode) {
                clearstatcache(true, $path);
                if ((fileperms($path) & 0777) !== $mode && @chmod($path, $mode)) { $changed++; }
            }
        }
        return $changed;
    }

    public function absolute(string $relative): string
    {
        $p = realpath(rtrim($this->baseDir, '/') . '/' . $relative);
        $root = realpath($this->baseDir);
        if ($p === false || $root === false || !str_starts_with($p, $root . DIRECTORY_SEPARATOR)) {
            throw new \DomainException('File tidak ditemukan');
        }
        return $p;
    }
}
