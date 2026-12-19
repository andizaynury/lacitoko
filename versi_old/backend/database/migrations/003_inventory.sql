CREATE TABLE purchases (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reference_no VARCHAR(64) NULL,
  supplier_id BIGINT UNSIGNED NULL,
  purchased_at DATETIME NOT NULL,
  total BIGINT NOT NULL DEFAULT 0,
  note VARCHAR(255) NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  status ENUM('received','cancelled') NOT NULL DEFAULT 'received',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL,
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE purchase_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  purchase_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  qty_base DECIMAL(14,3) NOT NULL,
  qty_input DECIMAL(14,3) NOT NULL,
  unit_name VARCHAR(64) NULL,
  cost_base BIGINT NOT NULL,
  subtotal BIGINT NOT NULL,
  FOREIGN KEY (purchase_id) REFERENCES purchases(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

CREATE TABLE inventory_movements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id BIGINT UNSIGNED NOT NULL,
  type ENUM('initial','purchase_in','sale_out','order_out','return_in','cancel_in','adjustment') NOT NULL,
  qty_base DECIMAL(14,3) NOT NULL,
  cost_base BIGINT NOT NULL DEFAULT 0,
  stock_before_base DECIMAL(14,3) NOT NULL,
  stock_after_base DECIMAL(14,3) NOT NULL,
  reference_type VARCHAR(32) NULL,
  reference_id BIGINT UNSIGNED NULL,
  note VARCHAR(255) NULL,
  user_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_mov_product (product_id, created_at),
  FOREIGN KEY (product_id) REFERENCES products(id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;