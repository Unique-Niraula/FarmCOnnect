ALTER TABLE products
    ADD COLUMN pickup_area VARCHAR(100) NOT NULL DEFAULT '',
    ADD COLUMN species VARCHAR(50) NOT NULL DEFAULT '',
    ADD COLUMN breed VARCHAR(80) NOT NULL DEFAULT '',
    ADD COLUMN animal_age VARCHAR(40) NOT NULL DEFAULT '',
    MODIFY COLUMN unit ENUM('kg','litre','piece','bunch','dozen','animal','bird') NOT NULL;
