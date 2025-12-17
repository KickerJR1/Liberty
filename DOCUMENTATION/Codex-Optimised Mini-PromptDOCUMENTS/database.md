# Database Documentation

## 1. Schema Overview (ER Diagram)

```mermaid
erDiagram
    users ||--o{ user_roles : has
    roles ||--o{ user_roles : contains
    users ||--o{ news_articles : author
    users ||--o{ pastor_appointments : requester
    users ||--o{ pastor_appointments : pastor
    pastor_appointments ||--o{ notifications : generates
    pastor_office_hours ||--|| users : belongsTo
    pastor_office_blockouts ||--|| users : belongsTo
    notifications }o--|| users : recipient
    menu ||--o{ menu_roles : restrictedBy
```

## 2. Table Reference

| Table | Purpose | Key Fields |
|-------|---------|------------|
| `users` | User accounts (members, pastors, admins). | `id`, `username`, `email`, `password`, `remember_token`. |
| `roles` | Role catalog. | `id`, `name`, `badge_bg_color`, `badge_text_color`. |
| `user_roles` | Many-to-many between users and roles. | `user_id`, `role_id`. |
| `news_articles` | Pastor/Staff news posts. | `id`, `title`, `slug`, `body`, `excerpt`, `image_path`, `is_published`, `published_at`, `author_id`. |
| `pastor_office_hours` | Weekly/override office hours per pastor. | `pastor_id`, `day_of_week`, `start_time`, `end_time`, `effective_date`. |
| `pastor_office_blockouts` | Single-day closures. | `pastor_id`, `block_date`, `reason`. |
| `pastor_appointments` | Appointment requests and status history. | `requester_id`, `pastor_id`, `topic`, `requested_time`, `status`, `suggested_time`, `requester_response_token`. |
| `notifications` | System notifications sent to users. | `user_id`, `title`, `body`, `link`, `is_read`. |
| `menu` | Navigation tree nodes. | `id`, `parent_id`, `title`, `link`, `icon`, `visible`, `sort_order`. |
| `menu_roles` (if present) | Restricts menu items by role. | `menu_id`, `role_id`. |
| `settings` | Key/value configuration store (accessed by `SettingsService`). | `key`, `value`. |
| `error_logs` | Structured error/exception records. | `id`, `message`, `context`, `status_code`, `created_at`. |
| `notifications` | Stores user notifications triggered by appointments, etc. | `id`, `user_id`, `title`, `body`, `link`, `is_read`. |

Additional tables (not exhaustive): `prayer_requests`, `keepers`, `photo_albums`, etc., following conventional naming.

## 3. Create Script (Essential Tables)

```sql
CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    remember_token VARCHAR(100) NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE roles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    badge_bg_color CHAR(7) DEFAULT '#0D6EFD',
    badge_text_color CHAR(7) DEFAULT '#FFFFFF'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE user_roles (
    user_id INT UNSIGNED NOT NULL,
    role_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (user_id, role_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE news_articles (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    slug VARCHAR(220) NOT NULL UNIQUE,
    body MEDIUMTEXT NOT NULL,
    excerpt TEXT NULL,
    image_path VARCHAR(255) NULL,
    is_published TINYINT(1) NOT NULL DEFAULT 0,
    published_at DATETIME NULL,
    author_id INT NOT NULL,
    created_by INT NOT NULL,
    updated_by INT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_news_author (author_id),
    INDEX idx_news_published (is_published, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pastor_office_hours (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pastor_id INT NOT NULL,
    day_of_week TINYINT NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    effective_date DATE NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_hours_pastor (pastor_id),
    INDEX idx_hours_day (day_of_week)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pastor_office_blockouts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pastor_id INT NOT NULL,
    block_date DATE NOT NULL,
    reason VARCHAR(255),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_block (pastor_id, block_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pastor_appointments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    requester_id INT NOT NULL,
    pastor_id INT NOT NULL,
    topic VARCHAR(255) NOT NULL,
    requested_time DATETIME NOT NULL,
    status ENUM('pending','accepted','denied','suggested','deleted') DEFAULT 'pending',
    suggested_time DATETIME NULL,
    reply_message TEXT NULL,
    pastor_seen TINYINT(1) DEFAULT 0,
    requester_response_token CHAR(64) NULL,
    requester_response_token_expires DATETIME NULL,
    requester_response_status ENUM('none','pending','accepted','declined') DEFAULT 'none',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_pastor_time (pastor_id, requested_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE notifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    body TEXT NULL,
    link VARCHAR(255) NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_notifications_user (user_id),
    INDEX idx_notifications_read (is_read, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE menu (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    parent_id INT UNSIGNED NULL,
    title VARCHAR(150) NOT NULL,
    link VARCHAR(200) NULL,
    icon VARCHAR(50) NULL,
    visible TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    FOREIGN KEY (parent_id) REFERENCES menu(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE error_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    level VARCHAR(20) NOT NULL,
    message TEXT NOT NULL,
    context JSON NULL,
    stack_trace MEDIUMTEXT NULL,
    class_name VARCHAR(255) NULL,
    method_name VARCHAR(255) NULL,
    function_name VARCHAR(255) NULL,
    file VARCHAR(255) NULL,
    line INT NULL,
    status_code INT NULL,
    request_uri VARCHAR(255) NULL,
    http_method VARCHAR(10) NULL,
    ip_address VARCHAR(64) NULL,
    user_agent VARCHAR(255) NULL,
    status VARCHAR(50) DEFAULT 'open',
    resolution_note TEXT NULL,
    user_id INT NULL,
    username VARCHAR(100) NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

> **Note:** Additional tables (e.g., `photo_albums`, `keepers`, `prayer_requests`) follow similar naming conventions. Consult the migrations folder for exact definitions.
