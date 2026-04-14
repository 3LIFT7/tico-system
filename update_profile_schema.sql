ALTER TABLE users 
ADD COLUMN address TEXT NULL AFTER phone_number,
ADD COLUMN profile_image VARCHAR(255) NULL AFTER address,
ADD COLUMN role VARCHAR(50) DEFAULT 'customer' AFTER profile_image;
