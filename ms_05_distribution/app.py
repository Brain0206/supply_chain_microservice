import uuid
from contextlib import closing

from flask import Flask, jsonify, request
from werkzeug.exceptions import HTTPException

from config import Config
from database import get_db_connection

app = Flask(__name__)

STATUSES = ["CREATED", "SHIPPED", "DELIVERED", "FAILED"]

TRANSITIONS = {
    "CREATED": ["SHIPPED"],
    "SHIPPED": ["DELIVERED", "FAILED"],
    "DELIVERED": [],
    "FAILED": []
}

SHIPMENT_COLUMNS = """
    s.id, s.restock_request_id, s.warehouse_id, s.retail_id, s.courier_id,
    c.name AS courier_name, s.status, s.shipped_at, s.delivered_at, s.created_at
"""


def error(message, status):
    return jsonify({"error": message}), status


@app.errorhandler(Exception)
def handle_error(exception):
    if isinstance(exception, HTTPException):
        return error(exception.description, exception.code)
    app.logger.exception(exception)
    return error("Terjadi kesalahan pada server distribusi", 500)


def rows(cursor):
    return [dict(row) for row in cursor.fetchall()]


def find_shipment(conn, shipment_id):
    row = conn.execute(
        f"SELECT {SHIPMENT_COLUMNS} FROM shipments s "
        "LEFT JOIN couriers c ON c.id = s.courier_id WHERE s.id = ?",
        (shipment_id,)
    ).fetchone()
    return dict(row) if row else None


def shipment_detail_data(conn, shipment_id):
    shipment = find_shipment(conn, shipment_id)
    if shipment is None:
        return None

    shipment["items"] = rows(conn.execute(
        "SELECT commodity_id, quantity FROM shipment_items WHERE shipment_id = ?",
        (shipment_id,)
    ))
    shipment["trackings"] = rows(conn.execute(
        "SELECT status, note, created_by, created_at FROM shipment_trackings "
        "WHERE shipment_id = ? ORDER BY created_at DESC, rowid DESC",
        (shipment_id,)
    ))
    return shipment


@app.get("/health")
def health():
    with closing(get_db_connection()) as conn:
        conn.execute("SELECT 1")
    return jsonify({"status": "ok"})


@app.get("/summary")
def summary():
    with closing(get_db_connection()) as conn:
        counts = dict(conn.execute(
            "SELECT status, COUNT(*) FROM shipments GROUP BY status"
        ).fetchall())

    data = {status.lower(): counts.get(status, 0) for status in STATUSES}
    data["total"] = sum(counts.values())
    return jsonify({"data": data})


@app.get("/shipments")
def shipment_list():
    query = (
        f"SELECT {SHIPMENT_COLUMNS} FROM shipments s "
        "LEFT JOIN couriers c ON c.id = s.courier_id WHERE 1 = 1"
    )
    params = []

    status = request.args.get("status", "").upper()
    if status:
        if status not in STATUSES:
            return error("Status tidak dikenal", 400)
        query += " AND s.status = ?"
        params.append(status)

    for column in ("retail_id", "warehouse_id"):
        value = request.args.get(column, "").strip()
        if value:
            query += f" AND s.{column} LIKE ?"
            params.append(f"%{value}%")

    courier_id = request.args.get("courier_id", "").strip()
    if courier_id:
        query += " AND s.courier_id = ?"
        params.append(courier_id)

    query += " ORDER BY s.created_at DESC"

    with closing(get_db_connection()) as conn:
        return jsonify({"data": rows(conn.execute(query, params))})


@app.get("/shipments/<shipment_id>")
def shipment_detail(shipment_id):
    with closing(get_db_connection()) as conn:
        shipment = shipment_detail_data(conn, shipment_id)

    if shipment is None:
        return error("Shipment tidak ditemukan.", 404)
    return jsonify({"data": shipment})


@app.get("/couriers")
def courier_list():
    with closing(get_db_connection()) as conn:
        return jsonify({"data": rows(conn.execute("""
            SELECT c.id, c.name, c.phone, c.is_active, COUNT(s.id) AS total_shipments
            FROM couriers c
            LEFT JOIN shipments s ON s.courier_id = c.id
            GROUP BY c.id, c.name, c.phone, c.is_active
            ORDER BY c.name
        """))})


@app.post("/shipments/<shipment_id>/assign")
def assign_courier(shipment_id):
    body = request.get_json(silent=True) or {}
    courier_id = str(body.get("courier_id", ""))

    with closing(get_db_connection()) as conn, conn:
        if find_shipment(conn, shipment_id) is None:
            return error("Shipment tidak ditemukan.", 404)

        courier = conn.execute(
            "SELECT id FROM couriers WHERE id = ? AND is_active = 1", (courier_id,)
        ).fetchone()
        if courier is None:
            return error("Kurir tidak ditemukan atau tidak aktif.", 400)

        conn.execute("UPDATE shipments SET courier_id = ? WHERE id = ?", (courier_id, shipment_id))
        return jsonify({"data": shipment_detail_data(conn, shipment_id)})


@app.post("/shipments/<shipment_id>/status")
def update_shipment_status(shipment_id):
    body = request.get_json(silent=True) or {}
    new_status = str(body.get("status", "")).upper()
    note = str(body.get("note") or "").strip()
    created_by = body.get("created_by")

    with closing(get_db_connection()) as conn, conn:
        # Mengunci data shipment saat diperbarui
        conn.execute("BEGIN IMMEDIATE")
        shipment = conn.execute(
            "SELECT status FROM shipments WHERE id = ?", (shipment_id,)
        ).fetchone()

        if shipment is None:
            return error("Shipment tidak ditemukan.", 404)

        # Validasi perubahan status
        if new_status not in TRANSITIONS.get(shipment["status"], []):
            return error("Perubahan status tidak diizinkan.", 400)

        conn.execute("""
            UPDATE shipments
            SET status = ?,
                shipped_at = CASE WHEN ? = 'SHIPPED' THEN CURRENT_TIMESTAMP ELSE shipped_at END,
                delivered_at = CASE WHEN ? = 'DELIVERED' THEN CURRENT_TIMESTAMP ELSE delivered_at END
            WHERE id = ?
        """, (new_status, new_status, new_status, shipment_id))

        # Mencatat riwayat tracking
        conn.execute(
            "INSERT INTO shipment_trackings (id, shipment_id, status, note, created_by) "
            "VALUES (?, ?, ?, ?, ?)",
            (str(uuid.uuid4()), shipment_id, new_status,
             note or "Status pengiriman diperbarui", created_by)
        )

        return jsonify({"data": shipment_detail_data(conn, shipment_id)})


if __name__ == "__main__":
    app.run(host=Config.BIND_HOST, port=Config.PORT, debug=Config.DEBUG)
