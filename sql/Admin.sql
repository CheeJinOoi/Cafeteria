
CREATE TABLE IF NOT EXISTS "Admin" (
    "user_id" INTEGER PRIMARY KEY,
    "admin_id" VARCHAR(20) NOT NULL UNIQUE,
    "department" VARCHAR(100),
    CONSTRAINT fk_admin_user FOREIGN KEY ("user_id") REFERENCES "User"("user_id") ON DELETE CASCADE
);

INSERT INTO "Admin" ("user_id", "admin_id", "department") VALUES
(1, 'ADMIN001', 'Administration')
ON CONFLICT ("user_id") DO NOTHING;
