-- Order-scoped chat conversations
-- Adds order context to chat messages so each order gets its own
-- conversation thread (session_id format: user_{uid}_order_{oid}).

ALTER TABLE chat_messages
    ADD COLUMN order_id INT NULL AFTER product_id,
    ADD INDEX idx_chat_messages_order (order_id);
