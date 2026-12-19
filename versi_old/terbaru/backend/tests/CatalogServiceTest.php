<?php
declare(strict_types=1);
require_once __DIR__ . '/DbTestCase.php';
use LaciToko\Services\{ActivityLog, CatalogService, InventoryService, PricingService, SaleService};

final class CatalogServiceTest extends DbTestCase
{
    private CatalogService $cat;

    protected function setUp(): void { parent::setUp(); $this->cat = new CatalogService($this->db, new ActivityLog($this->db)); }

    private function shampoo(string $sku = 'SMP-1'): int
    {
        return $this->cat->createProduct(['sku' => $sku, 'name' => 'Sampo Sachet ' . $sku, 'base_unit' => 'pcs', 'min_stock_base' => '10',
            'units' => [['name' => '1 pcs', 'base_qty' => '1', 'price' => 1000], ['name' => '1 renteng', 'base_qty' => '12', 'price' => 10000]]], 1);
    }

    public function testRentengConversionIsAdminConfigurableAndSellable(): void
    {
        $id = $this->shampoo();
        $inv = new InventoryService($this->db);
        $inv->recordPurchase(null, 1, '2026-11-01', [['product_id' => $id, 'qty_base' => '120', 'line_total' => 60000]]); // Rp500/pcs
        $sales = new SaleService($this->db, $inv, new PricingService($this->db));
        $renteng = (int)$this->db->query("SELECT id FROM product_units WHERE name='1 renteng'")->fetchColumn();
        $s = $sales->checkout(1, [['product_id' => $id, 'unit_id' => $renteng, 'qty' => '1']], 'cash', 10000, 0, 'cat-1');
        $this->assertSame([10000, 6000], [(int)$s['total'], (int)$s['cogs_total']]); // harga paket manual, bukan 12 x 1000
        $this->assertSame('108.000', $this->field($id, 'stock_base'));
        $this->cat->upsertUnit($id, ['name' => '1 renteng', 'base_qty' => '10', 'price' => 9000]); // admin ubah isi renteng
        $sales->checkout(1, [['product_id' => $id, 'unit_id' => $renteng, 'qty' => '1']], 'cash', 9000, 0, 'cat-2');
        $this->assertSame('98.000', $this->field($id, 'stock_base'));
    }

    public function testValidationAndUniqueness(): void
    {
        $this->shampoo();
        try { $this->shampoo(); $this->fail(); } catch (DomainException) {}
        try { $this->cat->createProduct(['sku' => 'X', 'name' => 'X', 'base_unit' => 'pcs', 'units' => []]); $this->fail(); } catch (InvalidArgumentException) {}
        try { $this->cat->upsertUnit(1, ['name' => 'u', 'base_qty' => '1', 'price' => 10.5]); $this->fail(); } catch (InvalidArgumentException) {}
        $this->assertSame(1, (int)$this->db->query('SELECT COUNT(*) FROM products')->fetchColumn()); // produk gagal di-rollback
        $this->expectException(InvalidArgumentException::class);
        $this->cat->setAverageCost(1, '500', ' ', 1);
    }

    public function testBulkActionsArchiveKeepsHistoryAndDeleteWithoutHistory(): void
    {
        [$a, $b, $c] = [$this->shampoo('A'), $this->shampoo('B'), $this->shampoo('C')];
        (new InventoryService($this->db))->adjust($a, '5', 'Stok awal', 1);          // A punya riwayat
        $cat = $this->cat->createCategory('Kategori Uji');
        $this->assertSame(3, $this->cat->bulkSetCategory([$a, $b, $c], $cat));
        $this->assertSame(2, $this->cat->bulkSetActive([$b, $c], false));
        $this->assertSame(['deleted' => 2, 'archived' => 1], $this->cat->deleteProducts([$a, $b, $c], 1));
        $this->assertSame(1, (int)$this->db->query('SELECT COUNT(*) FROM products WHERE deleted_at IS NOT NULL')->fetchColumn());
        $this->cat->deleteCategory($cat);
        $this->assertSame(0, (int)$this->db->query('SELECT COUNT(*) FROM products WHERE category_id IS NOT NULL')->fetchColumn());
    }

    public function testListSortingSearchPaginationAndProfit(): void
    {
        $a = $this->shampoo('A'); $b = $this->shampoo('B');
        $this->db->exec("UPDATE products SET avg_cost_base=400 WHERE id=$a");
        $this->db->exec("UPDATE products SET avg_cost_base=900 WHERE id=$b");
        $r = $this->cat->listProducts(['sort' => 'profit', 'dir' => 'desc']);
        $this->assertSame([600, 100], array_map(fn($x) => (int)$x['profit'], $r['items']));
        $this->assertSame(0, $this->cat->listProducts(['q' => '100%_'])['total']); // wildcard LIKE di-escape
        $this->assertSame(1, count($this->cat->listProducts(['per_page' => 1, 'page' => 2])['items']));
        $this->assertSame(2, $this->cat->listProducts(['q' => 'sampo'])['total']);
    }

    public function testDeactivateDefaultUnitPromotesAnotherAndNeverLeavesNone(): void
    {
        $id = $this->shampoo();
        $pcs = (int)$this->db->query("SELECT id FROM product_units WHERE name='1 pcs'")->fetchColumn();
        $this->cat->deactivateUnit($pcs);
        $this->assertSame('1 renteng', $this->db->query("SELECT name FROM product_units WHERE product_id=$id AND is_default=1")->fetchColumn());
        $this->expectException(DomainException::class);
        $this->cat->deactivateUnit((int)$this->db->query("SELECT id FROM product_units WHERE name='1 renteng'")->fetchColumn());
    }
}
