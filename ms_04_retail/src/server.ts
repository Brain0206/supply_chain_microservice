import express, { type ErrorRequestHandler } from 'express';
import apiRoutes from './routes';

const app = express();

app.use(express.json());
app.use(express.urlencoded({ extended: true }));

app.get('/', (req, res) => {
  res.json({
    ok: true,
    service: 'ms-04-retail',
    message: 'Retail Microservice berjalan (API only; UI ada di Gateway)'
  });
});

app.get('/api/health', (req, res) => {
  res.json({ ok: true, service: 'ms-04-retail', time: new Date().toISOString() });
});

app.use('/api', apiRoutes);

// Central error handler
const errorHandler: ErrorRequestHandler = (
  err: Error & { status?: number; details?: unknown },
  req,
  res,
  next
) => {
  const status = err.status || 500;
  if (status >= 500) {
    console.error(err);
  }
  res.status(status).json({
    message: status >= 500 ? 'Terjadi kesalahan pada server retail' : err.message,
    ...(err.details ? { details: err.details } : {})
  });
};
app.use(errorHandler);

const PORT = Number(process.env.PORT || 8083);
const BIND_HOST = process.env.BIND_HOST || '127.0.0.1';
app.listen(PORT, BIND_HOST, () => {
  console.log(`✅ ms-04-retail berjalan di http://${BIND_HOST}:${PORT}`);
});
