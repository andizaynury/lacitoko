<?php
declare(strict_types=1);
// Memperbaiki hak akses folder/file unggahan agar foto produk terbaca Nginx. Aman dijalankan berulang kali.
require __DIR__ . '/../src/autoload.php';

$dir = getenv('UPLOAD_DIR') ?: dirname(__DIR__) . '/storage/uploads';
echo 'Hak akses unggahan diperbaiki: ' . LaciToko\Services\UploadService::fixPermissions($dir) . " entri\n";
