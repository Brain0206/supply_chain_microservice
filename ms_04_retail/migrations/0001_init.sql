-- Retail Service schema (SQLite)
-- Database dibuat otomatis oleh src/config/db.ts

PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS retails (
  id TEXT PRIMARY KEY,
  code TEXT NOT NULL UNIQUE,
  name TEXT NOT NULL,
  address TEXT,
  is_active INTEGER NOT NULL DEFAULT 1,
  created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS commodities (
  id TEXT PRIMARY KEY,
  sku TEXT NOT NULL UNIQUE,
  name TEXT NOT NULL,
  unit TEXT NOT NULL DEFAULT 'pcs',
  selling_price REAL NOT NULL,
  cost_price REAL NOT NULL,
  is_active INTEGER NOT NULL DEFAULT 1,
  created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS retail_stocks (
  id TEXT PRIMARY KEY,
  retail_id TEXT NOT NULL,
  commodity_id TEXT NOT NULL,
  quantity INTEGER NOT NULL DEFAULT 0,
  reserved INTEGER NOT NULL DEFAULT 0,
  min_stock INTEGER NOT NULL DEFAULT 5,
  updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (retail_id) REFERENCES retails(id),
  FOREIGN KEY (commodity_id) REFERENCES commodities(id),
  UNIQUE (retail_id, commodity_id),
  CHECK (quantity >= 0 AND reserved >= 0 AND reserved <= quantity)
);

CREATE TABLE IF NOT EXISTS sales (
  id TEXT PRIMARY KEY,
  retail_id TEXT NOT NULL,
  cashier_name TEXT,
  payment_method TEXT NOT NULL DEFAULT 'CASH',
  status TEXT NOT NULL DEFAULT 'COMPLETED',
  total REAL NOT NULL DEFAULT 0,
  notes TEXT,
  created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
  completed_at TEXT,
  FOREIGN KEY (retail_id) REFERENCES retails(id)
);

CREATE INDEX IF NOT EXISTS idx_sales_retail_created ON sales (retail_id, created_at);
CREATE INDEX IF NOT EXISTS idx_sales_status ON sales (status);

CREATE TABLE IF NOT EXISTS sale_items (
  id TEXT PRIMARY KEY,
  sale_id TEXT NOT NULL,
  commodity_id TEXT NOT NULL,
  sku TEXT,
  name TEXT,
  quantity INTEGER NOT NULL,
  unit_price REAL NOT NULL,
  unit_cost REAL NOT NULL,
  line_total REAL NOT NULL,
  FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
  FOREIGN KEY (commodity_id) REFERENCES commodities(id),
  CHECK (quantity > 0)
);

CREATE INDEX IF NOT EXISTS idx_sale_items_sale ON sale_items (sale_id);

CREATE TABLE IF NOT EXISTS restock_requests (
  id TEXT PRIMARY KEY,
  retail_id TEXT NOT NULL,
  requested_by TEXT,
  status TEXT NOT NULL DEFAULT 'REQUESTED',
  note TEXT,
  created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
  received_at TEXT,
  FOREIGN KEY (retail_id) REFERENCES retails(id)
);

CREATE INDEX IF NOT EXISTS idx_restock_retail_status ON restock_requests (retail_id, status);

CREATE TABLE IF NOT EXISTS restock_request_items (
  id TEXT PRIMARY KEY,
  restock_request_id TEXT NOT NULL,
  commodity_id TEXT NOT NULL,
  quantity INTEGER NOT NULL,
  received_quantity INTEGER NOT NULL DEFAULT 0,
  FOREIGN KEY (restock_request_id) REFERENCES restock_requests(id) ON DELETE CASCADE,
  FOREIGN KEY (commodity_id) REFERENCES commodities(id),
  CHECK (quantity > 0 AND received_quantity >= 0)
);

INSERT OR IGNORE INTO retails (id, code, name, address, is_active) VALUES
  ('retail-01', 'RTL-CEND', 'Mawar Beracun Cabang Cendrawasih', 'Jl. Cendrawasih No. 1', 1),
  ('retail-02', 'RTL-TIDUNG', 'Mawar Beracun Cabang Tidung', 'Jl. Tidung No. 2', 1);

INSERT OR IGNORE INTO commodities (id, sku, name, unit, selling_price, cost_price, is_active) VALUES
  ('cmd-kopi', 'KOPI-001', 'Kopi Hitam', 'cup', 15000, 8000, 1),
  ('cmd-roti', 'ROTI-001', 'Roti Bakar', 'pcs', 20000, 11000, 1),
  ('cmd-teh', 'TEH-001', 'Teh Manis', 'cup', 10000, 5000, 1),
  ('cmd-air', 'AIR-001', 'Air Mineral', 'btl', 6000, 3000, 1);

INSERT OR IGNORE INTO retail_stocks (id, retail_id, commodity_id, quantity, reserved, min_stock) VALUES
  ('stk-01-kopi', 'retail-01', 'cmd-kopi', 50, 0, 10),
  ('stk-01-roti', 'retail-01', 'cmd-roti', 40, 0, 10),
  ('stk-01-teh', 'retail-01', 'cmd-teh', 60, 0, 10),
  ('stk-01-air', 'retail-01', 'cmd-air', 30, 0, 12),
  ('stk-02-kopi', 'retail-02', 'cmd-kopi', 35, 0, 10),
  ('stk-02-roti', 'retail-02', 'cmd-roti', 25, 0, 10),
  ('stk-02-teh', 'retail-02', 'cmd-teh', 45, 0, 10),
  ('stk-02-air', 'retail-02', 'cmd-air', 20, 0, 12);
