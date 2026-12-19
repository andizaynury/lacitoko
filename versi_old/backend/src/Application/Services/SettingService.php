<?php
declare(strict_types=1);
namespace App\Application\Services;

use PDO;

final class SettingsService
{
    public function __construct(private PDO $db) {}

    public function all(): array
    {
        $rows = $this->db->query('SELECT `key`,`value` FROM store_settings')->fetchAll();
        $out = [];
        foreach ($rows as $r) $out[$r['key']] = $r['value'];
        return $out;
    }

    public function publicSettings(): array
    {
        $all = $this->all();
        return array_intersect_key($all, array_flip([
            'store_name','store_tagline','store_address','store_phone',
            'qris_image','free_shipping_area','min_order','operational_hours',
        ]));
    }

    public function update(array $data): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO store_settings (`key`,`value`) VALUES (?,?)
             ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)'
        );
        foreach ($data as $k => $v) $stmt->execute([$k, (string)$v]);
    }
}