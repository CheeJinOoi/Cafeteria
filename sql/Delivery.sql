-- Delivery Table SQL
-- Import this file into PostgreSQL

BEGIN;

CREATE TABLE IF NOT EXISTS "Delivery" (
    "fulfillment_id" INTEGER PRIMARY KEY,
    "delivery_location" VARCHAR(255) NOT NULL,
    "delivery_time_estimate" VARCHAR(100),
    CONSTRAINT fk_delivery_fulfillment FOREIGN KEY ("fulfillment_id") REFERENCES "Fulfillment"("fulfillment_id") ON DELETE CASCADE
);

INSERT INTO "Delivery" ("fulfillment_id", "delivery_location", "delivery_time_estimate") VALUES
(1, 'Student Hostel Block A', '30 minutes'),
(2, 'Engineering Building Room 203', '45 minutes'),
(4, 'Science Faculty Main Entrance', '25 minutes');

COMMIT;
