CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role ENUM('buyer','farmer','admin') NOT NULL,
    name VARCHAR(80) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    phone VARCHAR(25) NOT NULL,
    district VARCHAR(60) NOT NULL,
    verified BOOLEAN NOT NULL DEFAULT FALSE,
    active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_access (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    changed_by INT UNSIGNED NOT NULL,
    granted BOOLEAN NOT NULL,
    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (changed_by) REFERENCES users(id),
    INDEX account_changes (user_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS farmer_applications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    farm_district VARCHAR(60) NOT NULL,
    locality VARCHAR(120) NOT NULL,
    products VARCHAR(250) NOT NULL,
    method ENUM('cooperative','registration','visit') NOT NULL,
    evidence VARCHAR(250) NOT NULL,
    submitted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    decision ENUM('pending','approved','changes') NOT NULL DEFAULT 'pending',
    review_note VARCHAR(500) NOT NULL DEFAULT '',
    reviewed_by INT UNSIGNED NULL,
    reviewed_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (reviewed_by) REFERENCES users(id),
    INDEX applicant_history (user_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(45) NOT NULL UNIQUE,
    icon VARCHAR(30) NOT NULL DEFAULT 'leaf',
    active BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    farmer_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    name VARCHAR(90) NOT NULL,
    local_name VARCHAR(100) NOT NULL DEFAULT '',
    description VARCHAR(1200) NOT NULL,
    district VARCHAR(60) NOT NULL,
    pickup_area VARCHAR(100) NOT NULL DEFAULT '',
    species VARCHAR(50) NOT NULL DEFAULT '',
    breed VARCHAR(80) NOT NULL DEFAULT '',
    animal_age VARCHAR(40) NOT NULL DEFAULT '',
    price DECIMAL(10,2) NOT NULL CHECK (price > 0),
    unit ENUM('kg','litre','piece','bunch','dozen','animal','bird') NOT NULL,
    quantity DECIMAL(10,2) NOT NULL CHECK (quantity >= 0),
    photo VARCHAR(120) NOT NULL,
    published BOOLEAN NOT NULL DEFAULT TRUE,
    hidden BOOLEAN NOT NULL DEFAULT FALSE,
    revision INT UNSIGNED NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (farmer_id) REFERENCES users(id),
    FOREIGN KEY (category_id) REFERENCES categories(id),
    INDEX district_search (district),
    INDEX market_order (published, hidden, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS purchase_requests (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    buyer_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    product_name VARCHAR(90) NOT NULL,
    district VARCHAR(60) NOT NULL,
    quantity DECIMAL(10,2) NOT NULL CHECK (quantity > 0),
    pickup_area VARCHAR(100) NOT NULL DEFAULT '',
    listed_price DECIMAL(10,2) NULL,
    counter_price DECIMAL(10,2) NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    unit VARCHAR(12) NOT NULL,
    note VARCHAR(500) NOT NULL DEFAULT '',
    status ENUM('pending','accepted','declined','cancelled','completed','countered') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (buyer_id) REFERENCES users(id),
    FOREIGN KEY (product_id) REFERENCES products(id),
    INDEX buyer_history (buyer_id, status),
    INDEX product_queue (product_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS messages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NULL,
    sender_id INT UNSIGNED NOT NULL,
    body VARCHAR(1500) NOT NULL,
    seen BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES users(id),
    FOREIGN KEY (product_id) REFERENCES products(id),
    FOREIGN KEY (sender_id) REFERENCES users(id),
    INDEX customer_inbox (customer_id, product_id, id),
    INDEX listing_inbox (product_id, customer_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS saved_listings (
    user_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    saved_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    removed_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (user_id, product_id),
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS listing_reviews (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_id INT UNSIGNED NOT NULL UNIQUE,
    rating TINYINT UNSIGNED NOT NULL CHECK (rating BETWEEN 1 AND 5),
    body VARCHAR(1000) NOT NULL,
    hidden BOOLEAN NOT NULL DEFAULT FALSE,
    revision INT UNSIGNED NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES purchase_requests(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS marketplace_settings (
    id TINYINT UNSIGNED PRIMARY KEY,
    description VARCHAR(250) NOT NULL,
    announcement VARCHAR(350) NOT NULL DEFAULT '',
    CHECK (id = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS moderation_actions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    actor_id INT UNSIGNED NOT NULL,
    subject_id INT UNSIGNED NULL,
    product_id INT UNSIGNED NULL,
    category_id INT UNSIGNED NULL,
    review_id INT UNSIGNED NULL,
    action VARCHAR(40) NOT NULL,
    reason VARCHAR(500) NOT NULL,
    changes TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (actor_id) REFERENCES users(id),
    FOREIGN KEY (subject_id) REFERENCES users(id),
    FOREIGN KEY (product_id) REFERENCES products(id),
    FOREIGN KEY (category_id) REFERENCES categories(id),
    FOREIGN KEY (review_id) REFERENCES listing_reviews(id),
    INDEX subject_notices (subject_id, id),
    INDEX product_actions (product_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS moderation_cases (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reporter_id INT UNSIGNED NOT NULL,
    subject_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NULL,
    request_id INT UNSIGNED NULL,
    action_id BIGINT UNSIGNED NULL,
    review_id INT UNSIGNED NULL,
    kind ENUM('listing','account','request','review','appeal') NOT NULL,
    reason VARCHAR(40) NOT NULL,
    details VARCHAR(1000) NOT NULL,
    evidence TEXT NULL,
    state ENUM('open','resolved','dismissed') NOT NULL DEFAULT 'open',
    reviewer_id INT UNSIGNED NULL,
    resolution VARCHAR(500) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (reporter_id) REFERENCES users(id),
    FOREIGN KEY (subject_id) REFERENCES users(id),
    FOREIGN KEY (product_id) REFERENCES products(id),
    FOREIGN KEY (request_id) REFERENCES purchase_requests(id),
    FOREIGN KEY (action_id) REFERENCES moderation_actions(id),
    FOREIGN KEY (review_id) REFERENCES listing_reviews(id),
    FOREIGN KEY (reviewer_id) REFERENCES users(id),
    INDEX my_cases (reporter_id, kind, state),
    INDEX review_queue (state, id),
    UNIQUE KEY one_appeal_per_decision (action_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
