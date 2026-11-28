-- Add warranty_period column to products table
ALTER TABLE products ADD COLUMN IF NOT EXISTS warranty_period VARCHAR(50) DEFAULT NULL;
