-- SQLite schema. Create the database with: php bin/setup-db.php

CREATE TABLE IF NOT EXISTS suppliers (
  id CHAR(36) NOT NULL PRIMARY KEY,
  code VARCHAR(64) NOT NULL UNIQUE,
  name VARCHAR(150) NOT NULL,
  contact VARCHAR(255) NULL,
  address TEXT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS supplier_products (
  id CHAR(36) NOT NULL PRIMARY KEY,
  supplier_id CHAR(36) NOT NULL,
  commodity_id VARCHAR(128) NOT NULL,
  price DECIMAL(14,2) NOT NULL,
  lead_time_days INTEGER NOT NULL DEFAULT 0 CHECK (lead_time_days >= 0),
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_supplier_product UNIQUE (supplier_id, commodity_id),
  CONSTRAINT chk_supplier_product_price CHECK (price >= 0),
  CONSTRAINT fk_supplier_product_supplier FOREIGN KEY (supplier_id)
    REFERENCES suppliers(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS purchase_orders (
  id CHAR(36) NOT NULL PRIMARY KEY,
  po_number VARCHAR(64) NOT NULL UNIQUE,
  supplier_id CHAR(36) NOT NULL,
  warehouse_id CHAR(36) NULL,
  purchase_request_id VARCHAR(128) NOT NULL UNIQUE,
  status TEXT CHECK (status IN ('CREATED', 'CONFIRMED', 'SHIPPED', 'DELIVERED', 'CANCELLED'))
    NOT NULL DEFAULT 'CREATED',
  total DECIMAL(14,2) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_purchase_order_total CHECK (total >= 0),
  CONSTRAINT fk_purchase_order_supplier FOREIGN KEY (supplier_id)
    REFERENCES suppliers(id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS purchase_order_items (
  id CHAR(36) NOT NULL PRIMARY KEY,
  purchase_order_id CHAR(36) NOT NULL,
  commodity_id VARCHAR(128) NOT NULL,
  warehouse_id CHAR(36) NULL,
  quantity INTEGER NOT NULL CHECK (quantity >= 0),
  unit_price DECIMAL(14,2) NOT NULL,
  CONSTRAINT chk_purchase_order_item_quantity CHECK (quantity > 0),
  CONSTRAINT chk_purchase_order_item_price CHECK (unit_price >= 0),
  CONSTRAINT fk_purchase_order_item_order FOREIGN KEY (purchase_order_id)
    REFERENCES purchase_orders(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS processed_events (
  event_id VARCHAR(128) NOT NULL PRIMARY KEY,
  event_type VARCHAR(100) NOT NULL,
  processed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS outbox_events (
  id CHAR(36) NOT NULL PRIMARY KEY,
  event_type VARCHAR(100) NOT NULL,
  payload JSON NOT NULL,
  status TEXT CHECK (status IN ('PENDING', 'SENT')) NOT NULL DEFAULT 'PENDING',
  attempts INTEGER NOT NULL DEFAULT 0 CHECK (attempts >= 0),
  available_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  locked_until TIMESTAMP NULL,
  last_error VARCHAR(1000) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  sent_at TIMESTAMP NULL
);

CREATE INDEX IF NOT EXISTS idx_supplier_product_commodity ON supplier_products (commodity_id);
CREATE INDEX IF NOT EXISTS idx_purchase_orders_supplier_status ON purchase_orders (supplier_id, status, created_at);
CREATE INDEX IF NOT EXISTS idx_po_items_order ON purchase_order_items (purchase_order_id);
CREATE INDEX IF NOT EXISTS idx_po_items_warehouse ON purchase_order_items (warehouse_id);
CREATE INDEX IF NOT EXISTS idx_outbox_pending ON outbox_events (status, available_at, locked_until);

CREATE TRIGGER IF NOT EXISTS trg_suppliers_updated_at AFTER UPDATE ON suppliers
WHEN NEW.updated_at = OLD.updated_at
BEGIN
  UPDATE suppliers SET updated_at = CURRENT_TIMESTAMP WHERE rowid = NEW.rowid;
END;

CREATE TRIGGER IF NOT EXISTS trg_supplier_products_updated_at AFTER UPDATE ON supplier_products
WHEN NEW.updated_at = OLD.updated_at
BEGIN
  UPDATE supplier_products SET updated_at = CURRENT_TIMESTAMP WHERE rowid = NEW.rowid;
END;

CREATE TRIGGER IF NOT EXISTS trg_purchase_orders_updated_at AFTER UPDATE ON purchase_orders
WHEN NEW.updated_at = OLD.updated_at
BEGIN
  UPDATE purchase_orders SET updated_at = CURRENT_TIMESTAMP WHERE rowid = NEW.rowid;
END;
