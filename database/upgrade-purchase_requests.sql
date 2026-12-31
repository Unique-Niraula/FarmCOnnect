ALTER TABLE purchase_requests
    ADD COLUMN pickup_area VARCHAR(100) NOT NULL DEFAULT '',
    ADD COLUMN listed_price DECIMAL(10,2) NULL,
    ADD COLUMN counter_price DECIMAL(10,2) NULL,
    MODIFY COLUMN status ENUM('pending','accepted','declined','cancelled','completed','countered') NOT NULL DEFAULT 'pending';
