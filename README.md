# TAR UMT Cafeteria

A PHP cafeteria ordering system with PostgreSQL storage and student-to-staff support chat.

## Requirements

- PHP 8.2 or later
- PostgreSQL
- PHP extensions: `pdo_pgsql` and `pgsql`

For XAMPP, enable these extensions in `C:\xampp\php\php.ini`:

```ini
extension=pdo_pgsql
extension=pgsql
```

## Database Setup

Create a PostgreSQL database named `cafeteria`, then import:

```text
sql/combined.sql
```

The combined script creates the tables in foreign-key dependency order and includes sample data. It also creates the `chat_messages` table required by the chat feature. The sample inserts are intended for a fresh database and should not be repeatedly imported into an existing database.

The application database connection is configured in `base.php`. Update the host, port, database name, username, and password for your local PostgreSQL installation.

## Run Locally

From the project directory:

```powershell
php -S localhost:8000
```

Open <http://localhost:8000> in a browser.

## Chat Feature

Students open `/user/chat.php`. Staff and admins open `/admin/chat.php`.

The chat uses the shared endpoint `/api/chat.php`:

- `action=messages` loads a conversation. `since_id` returns only newer messages.
- `action=conversations` loads the staff/admin student conversation list.
- `action=send` stores a student or staff/admin message.

The sender is determined from the authenticated session. The browser cannot impersonate another role by changing the `sender` field.

### Message Storage

Chat messages are stored in PostgreSQL in the `chat_messages` table:

- `user_id` identifies the student conversation.
- `message` stores the text.
- `sender` is `user` for students or `admin` for staff/admin responses.
- `file_data` stores attachment metadata as JSONB.
- `is_read` tracks whether the other side has read the message.
- `created_at` stores the creation time.

Uploaded files are saved locally in:

```text
uploads/chat/
```

The database stores each attachment's original name, MIME type, size, and public URL in `file_data`. This directory is ignored by Git because it contains runtime user uploads.

The frontend polls every two seconds for new messages, so both sides see new messages without refreshing the page. This is near-real-time polling rather than a WebSocket connection.

## Project Areas

- `user/` student pages, including the student chat screen
- `admin/` staff/admin pages, including the support chat screen
- `api/` JSON endpoints, including `api/chat.php`
- `db/` reusable database classes
- `sql/` PostgreSQL schemas and import scripts
- `css/`, `js/` shared frontend assets

## Git-Ignored Runtime Files

The repository ignores local environment files, chat uploads, and log files. Do not commit database passwords, uploaded files, or generated logs.
