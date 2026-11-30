# ms_07 Supplier (PHP)

Supplier master data, supplier product offers, and the purchase-order lifecycle. A microservice without its own UI (the screens are in the gateway). Requires PHP 8.1+ with `pdo_sqlite`. The outbox relay also requires PHP cURL.

## Setup

```
cp .env.example .env          # set DB_PATH, role tokens and SUPPLIER_ADMIN_ID
pun composer run setup-db     # add "-- --fresh" to recreate the database
pun composer run serve        # http://127.0.0.1:8086
```

On Windows without Pun, use `copy` instead of `cp` and `composer run` instead of `pun composer run`.

The repository's `scripts/setup.sh` does the first two steps and generates the tokens. Under Apache, allow `.htaccess` overrides and enable `mod_rewrite`.

## Endpoints

| Method | Path | Authorization |
|---|---|---|
| GET, POST | `/suppliers` | OWNER |
| GET, PUT, PATCH, DELETE | `/suppliers/{id}` | OWNER |
| GET, POST | `/supplier-products` | OWNER, SUPPLIER_ADMIN |
| GET, PUT, PATCH, DELETE | `/supplier-products/{id}` | OWNER, SUPPLIER_ADMIN |
| GET | `/supplier-products?commodity_id=` | WAREHOUSE_MANAGER |
| GET | `/purchase-orders`, `/purchase-orders/{id}` | SUPPLIER_ADMIN, WAREHOUSE_MANAGER, OWNER |
| POST | `/purchase-orders/{id}/confirm` | SUPPLIER_ADMIN |
| PATCH | `/purchase-orders/{id}/ship` | SUPPLIER_ADMIN |
| PATCH | `/purchase-orders/{id}/deliver` | SUPPLIER_ADMIN |
| POST | `/purchase-orders/{id}/cancel` | SUPPLIER_ADMIN, WAREHOUSE_MANAGER |
| POST | `/events` | EVENT_CONSUMER_TOKEN |
| GET | `/health` | Public |

Supplier admins can only access their own catalog and purchase orders. Warehouse managers must supply `commodity_id` when querying offers. Suppliers with purchase orders cannot be deleted; deleting a supplier without orders cascades to its catalog.

## Event contract

The consumer accepts `po.requested` with the event envelope used by the warehouse service:

```json
{
  "event_id": "unique-upstream-event-id",
  "event_type": "po.requested",
  "payload": {
    "purchase_request_id": "warehouse-request-id",
    "supplier_id": "supplier-code-or-uuid",
    "items": [
      {"warehouse_id": "warehouse-uuid", "product_id": "SKU-1", "quantity": 20}
    ]
  }
}
```

The supplier resolves its ID/code, snapshots current catalog prices into PO lines, and records the event ID transactionally. A duplicate event is acknowledged without creating another PO. A different event for an already-used `purchase_request_id` returns a conflict. Warehouse IDs are retained per line so requests containing multiple warehouses can be represented; the PO header `warehouse_id` is set when all lines target the same warehouse.

Confirm, ship, deliver, and cancel operations atomically update PO status and add `po.confirmed`, `po.shipped`, `po.delivered`, or `po.cancelled` to the outbox. Allowed transitions are `CREATED → CONFIRMED → SHIPPED → DELIVERED`; only `CREATED` can be cancelled.

End-to-end cancellation requires the Warehouse consumer in `ms_06_warehouse` to handle `po.cancelled` and mark its request terminal. Existing warehouse databases need a migration that adds `CANCELLED` to the purchase-request status; new installs need the status in their schema.

Set `EVENT_PUBLISH_URL` and run `php bin/publish-outbox.php` periodically. Failed deliveries are retried with exponential backoff; the receiver should deduplicate using the outbox event ID because HTTP delivery is at-least-once.

## Integration tests

Run `pun composer run test`. The runner creates a temporary SQLite database, then checks price snapshots, duplicate events and requests, legal/illegal PO transitions, cancellation outbox events, and supplier isolation.
