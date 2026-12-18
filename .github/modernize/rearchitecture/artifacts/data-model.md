# Existing data model

The schema is `database/lost_found_db.sql`. All six tables use InnoDB. The
database is named `lost_found_db`, with `utf8mb4` character support.

## Entities and relationships

- **users** (`user_id` primary key): name, unique email, phone, password hash,
  role (`ADMIN`, `FINDER`, `NORMAL_USER`), account status
  (`PENDING`, `ACTIVE`, `REJECTED`, `SUSPENDED`), and timestamps.
- **items** (`item_id` primary key): owner `user_id`, name, category,
  `LOST`/`FOUND` report type, description, location, item date, optional image
  path, status (`OPEN`, `MATCHED`, `CONFIRMED`, `RECOVERED`, `CLOSED`), and
  timestamps. Each item belongs to a user; deleting a user cascades to items.
- **matches** (`match_id` primary key): lost and found item IDs, score,
  finder response (`PENDING`, `CONFIRMED`, `REJECTED`), administrator status
  (`PENDING`, `REVIEWED`, `APPROVED`, `REJECTED`), and timestamps. Both item
  references cascade on item deletion. `(lost_item_id, found_item_id)` is
  unique.
- **notifications** (`notification_id` primary key): user ID, title, message,
  read flag, and creation time. User deletion cascades to notifications.
- **activity_logs** (`log_id` primary key): nullable user ID, action,
  description, and creation time. User deletion sets the reference to NULL.
- **admin_actions** (`action_id` primary key): required administrator ID,
  nullable target user and item IDs, action type, reason, and creation time.
  Deleting the administrator cascades; deleting a target user or item sets
  the respective reference to NULL.

## Persisted contracts

The enum strings, unsigned integer identifiers, unique constraints, foreign
keys, defaults, and column names are part of the existing database contract.
API responses include MySQL rows in several endpoints, so column names and
serialized value shapes are externally observable.

The API performs multi-statement operations (including report creation,
possible-match insertion, notification creation, and activity logging)
without an explicit transaction in the inspected PHP source.
