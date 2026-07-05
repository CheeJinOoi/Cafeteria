-- Pickup Table SQL
-- Import this file into PostgreSQL

BEGIN;

CREATE TABLE IF NOT EXISTS "Pickup" (
    "fulfillment_id" INTEGER PRIMARY KEY,
    "pickup_counter" VARCHAR(100) NOT NULL,
    "estimated_time" VARCHAR(100),
    CONSTRAINT fk_pickup_fulfillment FOREIGN KEY ("fulfillment_id") REFERENCES "Fulfillment"("fulfillment_id") ON DELETE CASCADE
);

INSERT INTO "Pickup" ("fulfillment_id", "pickup_counter", "estimated_time") VALUES
(3, 'Counter 2, Campus Store', '20 minutes');

COMMIT;
