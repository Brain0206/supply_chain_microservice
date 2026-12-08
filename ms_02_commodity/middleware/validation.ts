import type { NextFunction, Request, Response } from "express";

const UUID_REGEX =
  /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i;

// ==========================================
// VALIDASI UUID
// ==========================================
export function validateUUIDParam(req: Request, res: Response, next: NextFunction) {
  const id = String(req.params.id || "");

  if (!id || !UUID_REGEX.test(id)) {
    return res.status(400).json({
      message: "ID harus berupa UUID yang valid"
    });
  }

  next();
}

// ==========================================
// VALIDASI QUERY BARANG
// ==========================================
export function validateCommodityQuery(req: Request, res: Response, next: NextFunction) {
  const { q, category_id, page, limit, ids } = req.query;

  // VALIDASI SEARCH
  if (q !== undefined) {
    if (typeof q !== "string" || q.trim().length === 0 || q.length > 100) {
      return res.status(400).json({
        message: "Parameter pencarian tidak valid (maksimal 100 karakter)"
      });
    }

    req.query.q = q.trim();
  }

  // VALIDASI CATEGORY ID
  if (category_id !== undefined) {
    if (typeof category_id !== "string" || !UUID_REGEX.test(category_id)) {
      return res.status(400).json({
        message: "Category ID harus berupa UUID yang valid"
      });
    }
  }

  // VALIDASI PAGE
  if (page !== undefined) {
    if (typeof page !== "string" || !/^[1-9]\d*$/.test(page)) {
      return res.status(400).json({
        message: "Parameter page harus berupa bilangan bulat minimal 1"
      });
    }

    const pageNumber = Number(page);

    if (!Number.isSafeInteger(pageNumber)) {
      return res.status(400).json({
        message: "Parameter page terlalu besar"
      });
    }
  }

  // VALIDASI LIMIT
  if (limit !== undefined) {
    if (typeof limit !== "string" || !/^[1-9]\d*$/.test(limit)) {
      return res.status(400).json({
        message: "Parameter limit harus berupa bilangan bulat minimal 1"
      });
    }

    const limitNumber = Number(limit);

    if (!Number.isSafeInteger(limitNumber) || limitNumber > 100) {
      return res.status(400).json({
        message: "Parameter limit maksimal 100"
      });
    }
  }

  // VALIDASI IDS
  if (ids !== undefined) {
    if (typeof ids !== "string" || ids.trim().length === 0) {
      return res.status(400).json({
        message: "Parameter ids tidak boleh kosong"
      });
    }

    const idList = ids.split(",").map((id) => id.trim());

    if (idList.some((id) => id === "")) {
      return res.status(400).json({
        message: "Daftar IDs mengandung ID kosong atau format tidak valid"
      });
    }

    if (idList.length > 100) {
      return res.status(400).json({
        message: "Maksimal 100 ID barang dalam satu request"
      });
    }

    const invalidId = idList.find((id) => !UUID_REGEX.test(id));

    if (invalidId) {
      return res.status(400).json({
        message: "Terdapat ID barang yang bukan UUID valid"
      });
    }

    const uniqueIds = [...new Set(idList)];
    req.query.ids = uniqueIds.join(",");
  }

  next();
}

// ==========================================
// VALIDASI INPUT BARANG
// ==========================================
export function validateCommodityBody(req: Request, res: Response, next: NextFunction) {
  const {
    sku,
    name,
    category_id,
    unit,
    cost_price,
    selling_price,
    image_url
  } = req.body || {};

  if (
    typeof sku !== "string" ||
    typeof name !== "string" ||
    typeof unit !== "string" ||
    !sku.trim() ||
    !name.trim() ||
    !unit.trim() ||
    !category_id ||
    cost_price === undefined ||
    selling_price === undefined
  ) {
    return res.status(400).json({
      message: "Semua data barang wajib diisi"
    });
  }

  if (sku.length > 100 || name.length > 255 || unit.length > 50) {
    return res.status(400).json({
      message: "Panjang SKU, nama, atau satuan melebihi batas"
    });
  }

  if (typeof category_id !== "string" || !UUID_REGEX.test(category_id)) {
    return res.status(400).json({
      message: "Category ID tidak valid"
    });
  }

  const cost = Number(cost_price);
  const selling = Number(selling_price);

  if (
    typeof cost_price === "boolean" ||
    typeof selling_price === "boolean" ||
    (typeof cost_price === "string" && !cost_price.trim()) ||
    (typeof selling_price === "string" && !selling_price.trim()) ||
    !Number.isFinite(cost) ||
    !Number.isFinite(selling) ||
    cost < 0 ||
    selling < 0
  ) {
    return res.status(400).json({
      message: "Harga harus berupa angka yang valid dan tidak boleh negatif"
    });
  }

  if (image_url !== undefined && image_url !== null && image_url !== "") {
    if (typeof image_url !== "string" || image_url.length > 2048) {
      return res.status(400).json({
        message: "URL gambar tidak valid"
      });
    }

    try {
      const url = new URL(image_url);

      if (!["http:", "https:"].includes(url.protocol)) {
        throw new Error("Protokol URL tidak diizinkan");
      }
    } catch {
      return res.status(400).json({
        message: "Format URL gambar tidak valid"
      });
    }
  }

  next();
}

// ==========================================
// VALIDASI INPUT KATEGORI
// ==========================================
export function validateCategoryBody(req: Request, res: Response, next: NextFunction) {
  const { name } = req.body || {};

  if (typeof name !== "string" || !name.trim()) {
    return res.status(400).json({
      message: "Nama kategori wajib diisi"
    });
  }

  if (name.trim().length > 100) {
    return res.status(400).json({
      message: "Nama kategori maksimal 100 karakter"
    });
  }

  req.body.name = name.trim();

  next();
}
