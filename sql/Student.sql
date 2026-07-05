-- Student Table SQL
-- Import this file into PostgreSQL

BEGIN;

CREATE TABLE IF NOT EXISTS "Student" (
    "user_id" INTEGER PRIMARY KEY,
    "student_id" VARCHAR(20) NOT NULL UNIQUE,
    "faculty" VARCHAR(100),
    CONSTRAINT fk_student_user FOREIGN KEY ("user_id") REFERENCES "User"("user_id") ON DELETE CASCADE
);

INSERT INTO "Student" ("user_id", "student_id", "faculty") VALUES
(2, 'S0001', 'Faculty of Science'),
(3, 'S0002', 'Faculty of Engineering');

COMMIT;
