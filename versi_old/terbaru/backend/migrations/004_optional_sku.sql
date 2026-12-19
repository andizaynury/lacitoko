-- LaciToko — SKU opsional (nullable).
-- MySQL UNIQUE index mengizinkan multiple NULL, sehingga constraint UNIQUE
-- tetap bekerja untuk nilai SKU yang diisi.
-- Barcode sudah nullable sejak 001_schema.sql, tidak perlu diubah.
-- Produk lama tidak kehilangan SKU (kolom hanya dilonggarkan jadi NULL-able).

ALTER TABLE products MODIFY COLUMN sku VARCHAR(60) NULL;