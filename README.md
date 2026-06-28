<div align="center">

# 📋 Task Management API

### A production-ready multi-tenant REST API built with Laravel 11, Sanctum, Redis & Queues

</div>

---

## 📌 Overview

**Task Management API** is a clean, scalable RESTful API that allows teams (tenants) to manage their tasks efficiently. Each organization is fully isolated — users can only see and interact with data belonging to their own tenant.

Built with a focus on **clean architecture**, **performance**, and **real-world backend practices**.

---

## ✨ Features

| Feature                | Details                                       |
| ---------------------- | --------------------------------------------- |
| 🔐 **Authentication**  | Token-based auth via Laravel Sanctum          |
| 🏢 **Multi-Tenancy**   | Full data isolation per organization          |
| 📋 **Task CRUD**       | Create, Read, Update, Soft-Delete             |
| 🔍 **Search & Filter** | Search by title/description, filter by status |
| 📄 **Pagination**      | Configurable page size with metadata          |
| ⚡ **Redis Caching**   | Tagged cache per tenant, auto-invalidated     |
| 🔄 **Queue Jobs**      | Background notifications via Redis queues     |
| 📝 **Audit Logging**   | Every task change tracked with old/new values |
| ✅ **Validation**      | Request validation on all inputs              |
| 🗑️ **Soft Deletes**    | Safe deletion for Users and Tasks             |

---

## 🗂️ Project Structure

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── AuthController.php          # Register / Login / Logout / Me
│   │   └── TaskController.php          # Full Task CRUD
│   └── Requests/
│       ├── RegisterRequest.php         # Tenant + User registration validation
│       ├── LoginRequest.php
│       ├── ListTasksRequest.php        # Filter / search / pagination params
│       ├── StoreTaskRequest.php        # Create task validation
│       └── UpdateTaskRequest.php       # Partial update validation
│
├── Models/
│   ├── Tenant.php                      # Organization model
│   ├── User.php                        # Belongs to Tenant, uses Sanctum
│   ├── Task.php                        # Core model with query scopes
│   └── TaskActivityLog.php            # Immutable audit log
│
├── Services/
│   ├── AuthService.php                 # Registration & auth business logic
│   └── TaskService.php                 # Task CRUD + Redis caching
│
├── Observers/
│   └── TaskObserver.php                # Auto-logging, cache busting, job dispatch
│
└── Jobs/
    └── SendTaskNotificationJob.php     # Queued background notification

database/migrations/
├── create_tenants_table.php
├── create_users_table.php
├── create_tasks_table.php
└── create_task_activity_logs_table.php

routes/
└── api.php                             # All API route definitions
```

---

## ⚙️ Requirements

- PHP **>= 8.2**
- Composer
- MySQL **>= 8.0**
- Redis _(optional — falls back to file driver)_
- Laravel **11.x**

---

## 🚀 Installation & Setup

### 1. Clone the Repository

```bash
git clone https://github.com/your-username/task-management-api.git
cd task-management-api
```

### 2. Install Dependencies

```bash
composer install
```

### 3. Environment Configuration

```bash
cp .env.example .env
php artisan key:generate
```

Open `.env` and configure your database and cache:

```env
DB_CONNECTION=mysql
DB_DATABASE=task_management
DB_USERNAME=root
DB_PASSWORD=your_password

CACHE_DRIVER=redis        # or "file" if Redis is not available
QUEUE_CONNECTION=redis    # or "sync" for local development
```

### 4. Run Migrations

```bash
php artisan migrate
```

### 5. (Optional) Seed Sample Data

```bash
php artisan db:seed
```

This creates **2 tenants**, **3 users**, and **4 sample tasks** for testing.

### 6. Start the Server

```bash
# API Server
php artisan serve

# Queue Worker (in a separate terminal)
php artisan queue:work redis --queue=default --tries=3
```

The API is now available at `http://localhost:8000/api`

---

## 🔌 API Reference

All protected endpoints require:

```
Authorization: Bearer <your_token>
Accept: application/json
Content-Type: application/json
```

---

### 🔐 Authentication

#### `POST /api/auth/register`

Register a new organization and admin user.

**Request Body:**

```json
{
    "tenant_name": "My Company",
    "name": "Ahmed Ali",
    "email": "ahmed@mycompany.com",
    "password": "password123",
    "password_confirmation": "password123"
}
```

**Response `201`:**

```json
{
    "message": "Registration successful.",
    "data": {
        "token": "1|abc123...",
        "user": {
            "id": 1,
            "name": "Ahmed Ali",
            "email": "ahmed@mycompany.com",
            "role": "admin",
            "tenant": { "id": 1, "name": "My Company" }
        }
    }
}
```

---

#### `POST /api/auth/login`

Authenticate and receive a token.

**Request Body:**

```json
{
    "email": "ahmed@mycompany.com",
    "password": "password123"
}
```

---

#### `POST /api/auth/logout` 🔒

Revoke current token.

---

#### `GET /api/auth/me` 🔒

Return authenticated user with tenant info.

---

### 📋 Tasks

All task endpoints are **tenant-scoped** — users only access tasks within their organization.

---

#### `GET /api/tasks` 🔒

List tasks with pagination, filtering, and search.

**Query Parameters:**

| Parameter  | Type    | Default      | Description                                             |
| ---------- | ------- | ------------ | ------------------------------------------------------- |
| `page`     | integer | `1`          | Page number                                             |
| `per_page` | integer | `15`         | Items per page (max: 100)                               |
| `status`   | string  | —            | Filter: `todo`, `in_progress`, `done`                   |
| `search`   | string  | —            | Search in title & description                           |
| `order_by` | string  | `created_at` | Sort field: `created_at`, `due_date`, `title`, `status` |
| `order`    | string  | `desc`       | `asc` or `desc`                                         |

**Example:**

```
GET /api/tasks?status=todo&search=login&order_by=due_date&order=asc&per_page=10
```

**Response `200`:**

```json
{
    "data": [
        {
            "id": 1,
            "title": "Build login page",
            "description": "Implement the login UI with validation.",
            "status": "todo",
            "due_date": "2025-12-31",
            "creator": {
                "id": 1,
                "name": "Ahmed Ali",
                "email": "ahmed@mycompany.com"
            },
            "assignee": null,
            "created_at": "2025-01-01T10:00:00.000000Z"
        }
    ],
    "meta": {
        "current_page": 1,
        "per_page": 10,
        "total": 42,
        "last_page": 5
    },
    "links": {
        "first": "http://localhost:8000/api/tasks?page=1",
        "next": "http://localhost:8000/api/tasks?page=2",
        "prev": null,
        "last": "http://localhost:8000/api/tasks?page=5"
    }
}
```

---

#### `POST /api/tasks` 🔒

Create a new task.

**Request Body:**

```json
{
    "title": "Build login page",
    "description": "Implement the login UI with validation.",
    "status": "todo",
    "due_date": "2025-12-31",
    "assigned_to": 2
}
```

| Field         | Type    | Required | Notes                                   |
| ------------- | ------- | -------- | --------------------------------------- |
| `title`       | string  | ✅       | Max 255 characters                      |
| `description` | string  | ❌       | Max 5000 characters                     |
| `status`      | string  | ❌       | `todo` (default), `in_progress`, `done` |
| `due_date`    | date    | ❌       | Format: `YYYY-MM-DD`                    |
| `assigned_to` | integer | ❌       | Must be a user in the same tenant       |

---

#### `GET /api/tasks/{id}` 🔒

Retrieve a single task with creator, assignee, and activity log.

**Response `200`:**

```json
{
    "data": {
        "id": 1,
        "title": "Build login page",
        "status": "in_progress",
        "due_date": "2025-12-31",
        "creator": { "id": 1, "name": "Ahmed Ali" },
        "assignee": { "id": 2, "name": "Sara Mohamed" },
        "activity_logs": [
            {
                "action": "created",
                "user": { "id": 1, "name": "Ahmed Ali" },
                "created_at": "2025-01-01T10:00:00.000000Z"
            }
        ]
    }
}
```

---

#### `PUT /api/tasks/{id}` 🔒

Update a task. All fields are optional (partial updates supported).

**Request Body:**

```json
{
    "status": "in_progress",
    "title": "Build login page (revised)"
}
```

---

#### `DELETE /api/tasks/{id}` 🔒

Soft-delete a task (recoverable).

**Response `200`:**

```json
{
    "message": "Task deleted successfully."
}
```

---

## 🏗️ Architecture & Design Decisions

### Multi-Tenancy

Every `Task` record stores a `tenant_id`. All queries are automatically scoped:

```php
Task::forTenant($user->tenant_id)->byStatus('todo')->search('login')->paginate(15);
```

The `assigned_to` field is validated to ensure it belongs to the **same tenant**, preventing any cross-tenant data access.

---

### Redis Caching with Auto-Invalidation

Task list results are cached per-tenant using **tagged cache**:

```php
Cache::tags(["tenant:{$tenantId}:tasks"])->remember($cacheKey, 300, fn() => ...);
```

The `TaskObserver` automatically flushes the cache on any create, update, or delete:

```php
Cache::tags(["tenant:{$tenantId}:tasks"])->flush();
```

Gracefully falls back to direct DB queries if Redis is unavailable.

---

### Queue-Based Notifications

Every task event dispatches a background job:

```php
SendTaskNotificationJob::dispatch($task, 'status_changed');
```

The job includes **3 retries** with **60-second backoff** and structured logging to `storage/logs/task_notifications.log`.

---

### Audit Trail

Every create, update, and delete is logged to `task_activity_logs` with full old/new values — powered by the `TaskObserver`.

---

## 🔧 Configuration

### Environment Variables

| Variable           | Default     | Description       |
| ------------------ | ----------- | ----------------- |
| `DB_CONNECTION`    | `mysql`     | Database driver   |
| `CACHE_DRIVER`     | `redis`     | `redis` or `file` |
| `QUEUE_CONNECTION` | `redis`     | `redis` or `sync` |
| `REDIS_HOST`       | `127.0.0.1` | Redis server host |
| `REDIS_PORT`       | `6379`      | Redis server port |

### Development Mode (No Redis Required)

```env
CACHE_DRIVER=file
QUEUE_CONNECTION=sync
```

---

## 🧪 Testing

```bash
php artisan test
```

For fast, dependency-free tests, add to `phpunit.xml`:

```xml
<env name="CACHE_DRIVER" value="array"/>
<env name="QUEUE_CONNECTION" value="sync"/>
<env name="DB_CONNECTION" value="sqlite"/>
<env name="DB_DATABASE" value=":memory:"/>
```

---

## 📬 Postman Collection

A ready-to-use Postman collection is included: `TaskManagement.postman_collection.json`

1. Open Postman → **Import** → Upload the file
2. The collection auto-saves your token after Register or Login
3. Run requests in order: **Register → Create Task → List → Update → Delete → Logout**

---

## 🗺️ Roadmap

- [ ] Role-based access control (Admin vs Member permissions)
- [ ] Task comments & attachments
- [ ] Email notifications via Mailgun/SES
- [ ] API rate limiting per tenant
- [ ] OpenAPI / Swagger documentation

---

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch: `git checkout -b feature/your-feature`
3. Commit your changes: `git commit -m 'Add some feature'`
4. Push to the branch: `git push origin feature/your-feature`
5. Open a Pull Request

---

## 👤 Author

**Abanoub Yousry**

- GitHub: [@abanoubyousry12](https://github.com/your-username)
- Email: ahmed@mycompany.com

---

## 📄 License

This project is licensed under the **MIT License** — see the [LICENSE](LICENSE) file for details.

---

<div align="center">
  Made by Abanoub Yousry using Laravel
</div>
