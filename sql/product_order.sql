-- Product Order Junction Table SQL
-- Import this file into PostgreSQL

BEGIN;

CREATE TABLE IF NOT EXISTS "product_order" (
    "order_id" INTEGER,
    "product_id" INTEGER,
    "quantity" INTEGER NOT NULL,
    "subtotal_price" DECIMAL(10,2) NOT NULL,
    PRIMARY KEY ("order_id", "product_id"),
    CONSTRAINT fk_product_order_order FOREIGN KEY ("order_id") REFERENCES "Order"("order_id") ON DELETE CASCADE,
    CONSTRAINT fk_product_order_product FOREIGN KEY ("product_id") REFERENCES "Product"("product_id") ON DELETE CASCADE
);

INSERT INTO "product_order" ("order_id", "product_id", "quantity", "subtotal_price") VALUES
(1, 1, 2, 14.00),
(1, 13, 1, 5.00),
(1, 18, 1, 3.00),
(2, 4, 1, 5.00),
(2, 7, 1, 3.00),
(2, 19, 1, 3.50),
(3, 2, 2, 16.00),
(3, 5, 1, 5.00),
(3, 15, 2, 10.00),
(4, 6, 2, 14.00),
(4, 14, 1, 5.00),
(4, 20, 1, 3.00);

COMMIT;
