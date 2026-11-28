-- =====================================================
-- TICO — Chat attachments
-- Adds image/file attachment support to chat messages.
-- =====================================================

ALTER TABLE chat_messages
    ADD COLUMN attachment_path VARCHAR(255) NULL AFTER message,
    ADD COLUMN attachment_name VARCHAR(255) NULL AFTER attachment_path,
    ADD COLUMN attachment_type VARCHAR(20)  NULL AFTER attachment_name;

-- attachment_type is either 'image' (rendered inline) or 'file' (download link).
-- Files are stored under uploads/chat/ relative to the project root.
