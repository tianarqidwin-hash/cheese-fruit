ALTER TABLE orders
  MODIFY COLUMN status VARCHAR(40)
  NOT NULL DEFAULT 'menunggu_pembayaran';

UPDATE orders
SET status = 'diterima'
WHERE status = 'menunggu_verifikasi'
  AND EXISTS (
      SELECT 1
      FROM payments p
      WHERE p.order_id = orders.id
        AND p.status = 'diterima'
  );
