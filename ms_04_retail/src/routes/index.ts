import express, { type NextFunction, type Request, type RequestHandler, type Response } from 'express';
import * as retailService from '../services/retailService';
import * as commodityService from '../services/commodityService';
import * as saleService from '../services/saleService';
import * as restockService from '../services/restockService';
import * as dashboardService from '../services/dashboardService';
import { listStocks, upsertStock } from '../services/stockService';

const router = express.Router();

const asyncHandler = (
  fn: (req: Request, res: Response, next: NextFunction) => Promise<unknown>
): RequestHandler => (req, res, next) => {
  Promise.resolve(fn(req, res, next)).catch(next);
};

function queryString(value: unknown): string | undefined {
  return typeof value === 'string' && value !== '' ? value : undefined;
}

// Retails
router.get('/retails', asyncHandler(async (req, res) => {
  res.json({ data: await retailService.listRetails() });
}));
router.get('/retails/:id', asyncHandler(async (req, res) => {
  const data = await retailService.getRetail(req.params.id);
  if (!data) return res.status(404).json({ message: 'Retail tidak ditemukan' });
  res.json({ data });
}));
router.post('/retails', asyncHandler(async (req, res) => {
  const data = await retailService.createRetail(req.body || {});
  res.status(201).json({ message: 'Retail berhasil dibuat', data });
}));
router.put('/retails/:id', asyncHandler(async (req, res) => {
  const data = await retailService.updateRetail(req.params.id, req.body || {});
  if (!data) return res.status(404).json({ message: 'Retail tidak ditemukan' });
  res.json({ message: 'Retail berhasil diperbarui', data });
}));
router.delete('/retails/:id', asyncHandler(async (req, res) => {
  const ok = await retailService.deleteRetail(req.params.id);
  if (!ok) return res.status(404).json({ message: 'Retail tidak ditemukan' });
  res.json({ message: 'Retail dinonaktifkan' });
}));

// Commodities (master barang lokal retail service untuk POS/stok)
router.get('/commodities', asyncHandler(async (req, res) => {
  res.json({ data: await commodityService.listCommodities() });
}));
router.post('/commodities', asyncHandler(async (req, res) => {
  const data = await commodityService.createCommodity(req.body || {});
  res.status(201).json({ message: 'Produk berhasil ditambahkan', data });
}));
router.put('/commodities/:id', asyncHandler(async (req, res) => {
  const data = await commodityService.updateCommodity(req.params.id, req.body || {});
  if (!data) return res.status(404).json({ message: 'Produk tidak ditemukan' });
  res.json({ message: 'Produk berhasil diperbarui', data });
}));

// Stocks
router.get('/stocks', asyncHandler(async (req, res) => {
  const data = await listStocks({
    retailId: queryString(req.query.retail_id || req.query.retailId)
  });
  res.json({ data });
}));
router.post('/stocks', asyncHandler(async (req, res) => {
  const body = req.body || {};
  const data = await upsertStock({
    retailId: body.retail_id || body.retailId,
    commodityId: body.commodity_id || body.commodityId,
    quantity: body.quantity,
    minStock: body.min_stock ?? body.minStock
  });
  res.status(201).json({ message: 'Stok berhasil disimpan', data });
}));

// Sales / POS
router.post('/sales', asyncHandler(async (req, res) => {
  const result = await saleService.createSale(req.body || {});
  res.status(201).json({
    message: 'Transaksi berhasil diproses',
    data: result.sale,
    warnings: result.warnings
  });
}));
router.get('/sales', asyncHandler(async (req, res) => {
  const data = await saleService.listSales({
    retailId: queryString(req.query.retail_id || req.query.retailId),
    status: queryString(req.query.status),
    from: queryString(req.query.from),
    to: queryString(req.query.to),
    limit: queryString(req.query.limit)
  });
  res.json({ data });
}));
router.get('/sales/:id', asyncHandler(async (req, res) => {
  const data = await saleService.getSaleById(req.params.id);
  if (!data) return res.status(404).json({ message: 'Transaksi tidak ditemukan' });
  res.json({ data });
}));
router.post('/sales/:id/pay', asyncHandler(async (req, res) => {
  const data = await saleService.markSalePaid(req.params.id);
  res.json({ message: 'Pembayaran berhasil, transaksi selesai', data });
}));
router.post('/sales/:id/cancel', asyncHandler(async (req, res) => {
  const data = await saleService.cancelSale(req.params.id);
  res.json({ message: 'Transaksi dibatalkan', data });
}));
// Backward-compatible endpoint
router.post('/kasir-jual', asyncHandler(async (req, res) => {
  const result = await saleService.createSale({ ...(req.body || {}), status: 'COMPLETED' });
  res.status(200).json({
    message: 'Transaksi berhasil!',
    sale_id: result.sale.id,
    total: result.sale.total,
    warnings: result.warnings
  });
}));

// Restock requests
router.post('/restock-requests', asyncHandler(async (req, res) => {
  const data = await restockService.createRestockRequest(req.body || {});
  res.status(201).json({ message: 'Permintaan restock berhasil dibuat', data });
}));
router.get('/restock-requests', asyncHandler(async (req, res) => {
  const data = await restockService.listRestockRequests({
    retailId: queryString(req.query.retail_id || req.query.retailId),
    status: queryString(req.query.status)
  });
  res.json({ data });
}));
router.get('/restock-requests/:id', asyncHandler(async (req, res) => {
  const data = await restockService.getRestockRequest(req.params.id);
  if (!data) return res.status(404).json({ message: 'Permintaan restock tidak ditemukan' });
  res.json({ data });
}));
router.post('/restock-requests/:id/status', asyncHandler(async (req, res) => {
  const data = await restockService.updateRestockStatus(req.params.id, req.body || {});
  res.json({ message: 'Status permintaan restock diperbarui', data });
}));
router.post('/restock-requests/:id/confirm', asyncHandler(async (req, res) => {
  const data = await restockService.updateRestockStatus(req.params.id, {
    status: 'RECEIVED',
    note: req.body?.note
  });
  res.json({ message: 'Penerimaan barang restock dikonfirmasi, stok bertambah', data });
}));

// Dashboard
router.get('/dashboard/overview', asyncHandler(async (req, res) => {
  const data = await dashboardService.getOverview({
    retailId: queryString(req.query.retail_id || req.query.retailId),
    from: queryString(req.query.from),
    to: queryString(req.query.to)
  });
  res.json({ data });
}));
router.get('/dashboard/retails/compare', asyncHandler(async (req, res) => {
  const data = await dashboardService.getProfitByRetail({
    from: queryString(req.query.from),
    to: queryString(req.query.to)
  });
  res.json({ data });
}));
router.get('/dashboard/items/analysis', asyncHandler(async (req, res) => {
  const data = await dashboardService.getItemAnalysis({
    retailId: queryString(req.query.retail_id || req.query.retailId),
    from: queryString(req.query.from),
    to: queryString(req.query.to),
    limit: queryString(req.query.limit)
  });
  res.json({ data });
}));

export default router;
