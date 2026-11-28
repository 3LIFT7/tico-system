-- =====================================================
-- TICO System - Orders cancellation support
-- File: database_update_orders_cancellation.sql
--
-- The admin cancel-order action sets shipping_status and
-- order_status to 'Cancelled' and stores a message for the
-- customer. The live schema was missing all three, so the
-- action silently failed. Run this against tico_system.
-- =====================================================

ALTER TABLE orders
    MODIFY COLUMN shipping_status ENUM('Pending','Processing','Shipped','Delivered','Cancelled') NOT NULL DEFAULT 'Pending';

ALTER TABLE orders
    MODIFY COLUMN order_status ENUM('RFQ','Pending','Responded','Closed','Paid','Cancelled') NOT NULL DEFAULT 'RFQ';

ALTER TABLE orders
    ADD COLUMN cancellation_message TEXT NULL AFTER tracking_url;

-- admin/rfq.php offers Accepted/Rejected, which the live enum was missing.
ALTER TABLE rfqs
    MODIFY COLUMN status ENUM('Pending','Responded','Accepted','Rejected','Closed') NOT NULL DEFAULT 'Pending';
