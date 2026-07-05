-- Staff Table SQL
-- Import this file into PostgreSQL

BEGIN;

CREATE TABLE IF NOT EXISTS "Staff" (
    "user_id" INTEGER PRIMARY KEY,
    "staff_id" VARCHAR(20) NOT NULL UNIQUE,
    "department" VARCHAR(100),
    CONSTRAINT fk_staff_user FOREIGN KEY ("user_id") REFERENCES "User"("user_id") ON DELETE CASCADE
);

INSERT INTO "Staff" ("user_id", "staff_id", "department") VALUES
(4, 'STAFF001', 'Campus Store');

COMMIT;
