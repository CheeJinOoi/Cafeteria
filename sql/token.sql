CREATE TABLE token (
    id VARCHAR(40) PRIMARY KEY,
    expire TIMESTAMP NOT NULL,
    user_id INTEGER NOT NULL,
    CONSTRAINT fk_token_user FOREIGN KEY (user_id) REFERENCES "User"(user_id) ON DELETE CASCADE
);