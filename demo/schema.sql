-- Run only in a new, disposable demo database. Never drop or replace data.
CREATE DATABASE sqldoctor CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sqldoctor;
CREATE TABLE customers (
    id BIGINT UNSIGNED PRIMARY KEY, name VARCHAR(255), email VARCHAR(255),
    city VARCHAR(100), country VARCHAR(100), created_at TIMESTAMP NULL
);
CREATE TABLE products (
    id BIGINT UNSIGNED PRIMARY KEY, name VARCHAR(255), category VARCHAR(100),
    price DECIMAL(12,2), stock INT UNSIGNED, created_at TIMESTAMP NULL
);
CREATE TABLE orders (
    id BIGINT UNSIGNED PRIMARY KEY, customer_id BIGINT UNSIGNED, product_id BIGINT UNSIGNED,
    quantity INT UNSIGNED, total_amount DECIMAL(14,2), status VARCHAR(30),
    order_date DATETIME, created_at TIMESTAMP NULL,
    INDEX idx_orders_customer_status_date (customer_id, status, order_date) INVISIBLE
);

CREATE TEMPORARY TABLE numbers (n INT PRIMARY KEY);
SET SESSION cte_max_recursion_depth = 100001;
INSERT INTO numbers WITH RECURSIVE seq(n) AS (
    SELECT 1 UNION ALL SELECT n+1 FROM seq WHERE n < 100000
) SELECT n FROM seq;
INSERT INTO customers
SELECT n, CONCAT('Customer ', n), CONCAT('customer', n, '@example.test'),
       IF(n%2, 'Delhi', 'Mumbai'), 'India', '2025-01-01'
FROM numbers WHERE n <= 10000;
INSERT INTO products
SELECT n, CONCAT('Product ', n), ELT(1+n%3, 'Books', 'Games', 'Sports'),
       10+n%200, n%150, '2025-01-01'
FROM numbers WHERE n <= 5000;
INSERT INTO orders
SELECT n, 1+(n-1)%10000, 1+(n-1)%5000, 1+n%5, (1+n%5)*(10+n%200),
       ELT(1+FLOOR((n-1)/10000)%5, 'completed','pending','processing','cancelled','shipped'),
       '2025-01-01' + INTERVAL n MINUTE, '2025-01-01' + INTERVAL n MINUTE
FROM numbers;
ANALYZE TABLE orders, customers, products;
