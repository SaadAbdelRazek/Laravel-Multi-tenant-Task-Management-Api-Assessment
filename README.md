# Laravel Multi-Tenant Task Management API

A production-ready, secure multi-tenant task management REST API built with Laravel 11, featuring complete data isolation, role-based access control, and comprehensive audit logging.

## 🏗️ Architecture Overview

### Multi-Tenancy Strategy

This application implements **Single Database Multi-Tenancy** with the following architecture:

- **Global Scopes**: Automatic query filtering at the model level ensures complete tenant isolation
- **Tenant Context**: Request-scoped tenant identification via `X-Tenant-ID` header
- **Middleware Pipeline**: Two-layer tenant handling (identify → enforce)
- **Foreign Key Constraints**: Database-level data integrity and cascade rules

### Design Patterns

- **Service Layer + Action Classes**: Business logic separated from controllers
- **Repository-Free**: Leveraging Eloquent's power without unnecessary abstraction
- **Policy-Based Authorization**: Laravel's native authorization system for RBAC
- **Observer Pattern**: Automatic audit logging via model observers

---

## 🚀 Features

### Core Functionality

✅ **Multi-Tenant Architecture**
- Complete data isolation between tenants
- Tenant identification via HTTP header (`X-Tenant-ID`)
- Automatic tenant context management

✅ **User Management**
- Admin and Member roles
- Tenant-scoped user creation and deletion
- Sanctum token-based authentication

✅ **Task Management**
- Full CRUD operations
- Task assignment within tenant boundaries
- Status tracking (pending, in_progress, completed)
- Advanced filtering (status, assigned user, due date range)

✅ **Authorization**
- Admin: Full access to all tenant resources
- Member: Access only to owned/assigned tasks
- Policy-based permission checks

✅ **Audit Logging**
- Automatic logging of all CRUD operations
- Failed authorization attempt tracking
- IP address and user agent capture

---

## 📋 Requirements

- PHP >= 8.2
- Composer
- MySQL >= 8.0 / PostgreSQL >= 13
- Laravel 11.x

---

## ⚙️ Installation & Setup

### 1. Clone the Repository

```bash
git clone <repository-url>
cd laravel-multi-tenant-api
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

Configure your database in `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=multi_tenant_tasks
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Run Migrations

```bash
php artisan migrate
```

### 5. (Optional) Seed Demo Data

```bash
php artisan db:seed --class=DemoSeeder
```

This creates two tenants with users and tasks for testing.

### 6. Start Development Server

```bash
php artisan serve
```

The API will be available at `http://localhost:8000/api`

---

## 📊 Database Schema

### Tables

#### `tenants`
| Column | Type | Description |
|--------|------|-------------|
| id | bigint | Primary key |
| name | varchar | Company name |
| subdomain | varchar | Unique subdomain identifier |

#### `users`
| Column | Type | Description |
|--------|------|-------------|
| id | bigint | Primary key |
| tenant_id | bigint | Foreign key to tenants |
| name | varchar | User's full name |
| email | varchar | Email (unique per tenant) |
| password | varchar | Hashed password |
| role | enum | 'admin' or 'member' |

#### `tasks`
| Column | Type | Description |
|--------|------|-------------|
| id | bigint | Primary key |
| tenant_id | bigint | Foreign key to tenants |
| title | varchar | Task title |
| description | text | Task description (nullable) |
| status | enum | 'pending', 'in_progress', 'completed' |
| creator_id | bigint | Foreign key to users |
| assigned_user_id | bigint | Foreign key to users (nullable) |
| due_date | date | Due date (nullable) |

#### `audit_logs`
| Column | Type | Description |
|--------|------|-------------|
| id | bigint | Primary key |
| tenant_id | bigint | Foreign key to tenants |
| user_id | bigint | Foreign key to users (nullable) |
| auditable_type | varchar | Model class name |
| auditable_id | bigint | Model ID |
| action | enum | Action type |
| old_values | json | Previous state |
| new_values | json | New state |
| ip_address | varchar | Request IP |
| user_agent | text | Browser/client info |

### Indexes

Performance-optimized composite indexes:
- `tasks(tenant_id, status)`
- `tasks(tenant_id, assigned_user_id)`
- `tasks(tenant_id, creator_id)`
- `tasks(tenant_id, due_date)`
- `users(tenant_id, email)`
- `audit_logs(tenant_id, user_id)`

---

## 🔌 API Documentation

### Base URL
```
http://localhost:8000/api
```

### Authentication

All protected endpoints require:
1. `Authorization: Bearer {token}` header
2. `X-Tenant-ID: {tenant_id}` header

---

### Endpoints

#### 1. Tenant Registration

**POST** `/tenants`

Register a new tenant with an admin user.

**Request:**
```json
{
  "name": "Acme Corporation",
  "subdomain": "acme",
  "admin_email": "admin@acme.com",
  "admin_password": "securePassword123"
}
```

**Response (201):**
```json
{
  "message": "Tenant registered successfully.",
  "data": {
    "tenant": {
      "id": 1,
      "name": "Acme Corporation",
      "subdomain": "acme",
      "created_at": "2024-02-10T10:00:00.000000Z"
    },
    "admin": {
      "id": 1,
      "name": "Admin",
      "email": "admin@acme.com",
      "role": "admin"
    }
  }
}
```

---

#### 2. Login

**POST** `/auth/login`

**Headers:**
```
X-Tenant-ID: 1
```

**Request:**
```json
{
  "email": "admin@acme.com",
  "password": "securePassword123"
}
```

**Response (200):**
```json
{
  "message": "Login successful.",
  "data": {
    "user": {
      "id": 1,
      "name": "Admin",
      "email": "admin@acme.com",
      "role": "admin"
    },
    "token": "1|abc123xyz..."
  }
}
```

---

#### 3. Logout

**POST** `/auth/logout`

**Headers:**
```
Authorization: Bearer {token}
X-Tenant-ID: 1
```

**Response (200):**
```json
{
  "message": "Logout successful."
}
```

---

#### 4. Create User (Admin Only)

**POST** `/users`

**Headers:**
```
Authorization: Bearer {token}
X-Tenant-ID: 1
```

**Request:**
```json
{
  "name": "John Doe",
  "email": "john@acme.com",
  "password": "password123",
  "role": "member"
}
```

**Response (201):**
```json
{
  "message": "User created successfully.",
  "data": {
    "id": 2,
    "name": "John Doe",
    "email": "john@acme.com",
    "role": "member"
  }
}
```

---

#### 5. List Users (Admin Only)

**GET** `/users`

**Headers:**
```
Authorization: Bearer {token}
X-Tenant-ID: 1
```

**Response (200):**
```json
{
  "data": [
    {
      "id": 1,
      "name": "Admin",
      "email": "admin@acme.com",
      "role": "admin"
    },
    {
      "id": 2,
      "name": "John Doe",
      "email": "john@acme.com",
      "role": "member"
    }
  ]
}
```

---

#### 6. Delete User (Admin Only)

**DELETE** `/users/{id}`

**Headers:**
```
Authorization: Bearer {token}
X-Tenant-ID: 1
```

**Response (200):**
```json
{
  "message": "User deleted successfully."
}
```

---

#### 7. Create Task

**POST** `/tasks`

**Headers:**
```
Authorization: Bearer {token}
X-Tenant-ID: 1
```

**Request:**
```json
{
  "title": "Implement user authentication",
  "description": "Add OAuth2 support to the API",
  "status": "pending",
  "assigned_user_id": 2,
  "due_date": "2026-03-01"
}
```

**Response (201):**
```json
{
  "message": "Task created successfully.",
  "data": {
    "id": 1,
    "title": "Implement user authentication",
    "description": "Add OAuth2 support to the API",
    "status": "pending",
    "due_date": "2024-03-01",
    "creator": {
      "id": 1,
      "name": "Admin",
      "email": "admin@acme.com"
    },
    "assigned_user": {
      "id": 2,
      "name": "John Doe",
      "email": "john@acme.com"
    },
    "created_at": "2024-02-10T10:30:00.000000Z"
  }
}
```

---

#### 8. List Tasks (with Filters)

**GET** `/tasks?status=pending&assigned_user_id=2&due_date_start=2026-02-01&due_date_end=2026-03-31`

**Headers:**
```
Authorization: Bearer {token}
X-Tenant-ID: 1
```

**Response (200):**
```json
{
  "data": [
    {
      "id": 1,
      "title": "Implement user authentication",
      "status": "pending",
      "creator": { "id": 1, "name": "Admin" },
      "assigned_user": { "id": 2, "name": "John Doe" }
    }
  ]
}
```

**Available Filters:**
- `status`: pending, in_progress, completed
- `assigned_user_id`: Filter by assigned user
- `due_date_start`: Start date (YYYY-MM-DD)
- `due_date_end`: End date (YYYY-MM-DD)

---

#### 9. View Single Task

**GET** `/tasks/{id}`

**Headers:**
```
Authorization: Bearer {token}
X-Tenant-ID: 1
```

**Response (200):**
```json
{
  "data": {
    "id": 1,
    "title": "Implement user authentication",
    "description": "Add OAuth2 support to the API",
    "status": "pending",
    "due_date": "2024-03-01",
    "creator": {...},
    "assigned_user": {...}
  }
}
```

---

#### 10. Update Task

**PUT** `/tasks/{id}`

**Headers:**
```
Authorization: Bearer {token}
X-Tenant-ID: 1
```

**Request:**
```json
{
  "title": "Implement OAuth2 authentication",
  "status": "in_progress"
}
```

**Response (200):**
```json
{
  "message": "Task updated successfully.",
  "data": {
    "id": 1,
    "title": "Implement OAuth2 authentication",
    "status": "in_progress",
    ...
  }
}
```

---

#### 11. Delete Task

**DELETE** `/tasks/{id}`

**Headers:**
```
Authorization: Bearer {token}
X-Tenant-ID: 1
```

**Response (200):**
```json
{
  "message": "Task deleted successfully."
}
```

---

#### 12. Assign Task

**PATCH** `/tasks/{id}/assign`

**Headers:**
```
Authorization: Bearer {token}
X-Tenant-ID: 1
```

**Request:**
```json
{
  "assigned_user_id": 3
}
```

**Response (200):**
```json
{
  "message": "Task assignment updated successfully.",
  "data": {
    "id": 1,
    "assigned_user": {
      "id": 3,
      "name": "Jane Doe"
    }
  }
}
```

To unassign, send `"assigned_user_id": null`

---

## 🔒 Security Features

### Tenant Isolation

1. **Global Scopes**: All queries automatically filtered by `tenant_id`
2. **Middleware Enforcement**: `EnsureTenantContext` aborts requests without valid tenant
3. **Validation Rules**: Cross-tenant references rejected at validation layer
4. **Policy Checks**: Authorization layer ensures tenant boundaries

### Data Protection

- **Password Hashing**: Bcrypt with automatic hashing via Eloquent casts
- **Mass Assignment Protection**: Fillable attributes defined on all models
- **SQL Injection Prevention**: Eloquent ORM with parameter binding
- **CSRF Protection**: Built-in Laravel CSRF for web routes (API uses Sanctum)

### Authorization

- **Role-Based Access Control (RBAC)**: Admin vs Member permissions
- **Policy-Based**: Granular checks via `UserPolicy` and `TaskPolicy`
- **Audit Logging**: Failed authorization attempts logged

---

## 🧪 Testing

### Run All Tests

```bash
php artisan test
```

### Run Specific Test Suite

```bash
# Feature tests
php artisan test --testsuite=Feature

# Unit tests
php artisan test --testsuite=Unit

# Specific test file
php artisan test tests/Feature/TenantIsolationTest.php
```

### Test Coverage

**Feature Tests:**
- `TenantIsolationTest`: Cross-tenant data leakage prevention
- `UserAuthorizationTest`: Role-based permissions
- `TaskManagementTest`: Task visibility and CRUD operations
- `TaskAssignmentTest`: Assignment restrictions

**Unit Tests:**
- `TenantScopeTest`: Global scope functionality
- `TaskPolicyTest`: Policy logic verification

### Example Test Scenarios

```php
// Tenant A cannot see Tenant B tasks
test_tenant_a_cannot_see_tenant_b_tasks()

// Member cannot create users
test_member_cannot_create_users()

// Admin can view all tasks
test_admin_can_view_all_tenant_tasks()

// Cannot assign task cross-tenant
test_cannot_assign_task_to_user_from_different_tenant()
```

---

## 🏛️ Architecture Decisions

### Why Service Layer + Actions?

**Service Layer** for:
- Complex business workflows (e.g., `TenantService::registerTenant`)
- Transaction management
- Orchestrating multiple actions

**Action Classes** for:
- Single-responsibility operations (e.g., `CreateTask`, `AssignTask`)
- Easy unit testing
- Self-documenting code

### Why NOT Repository Pattern?

- Eloquent already provides excellent abstraction
- Global Scopes handle tenant filtering automatically
- Avoids over-engineering for this scope
- Repositories add value when swapping ORMs (not needed here)

### Why Single Database Multi-Tenancy?

**Pros:**
- Simpler migrations and schema changes
- Cost-effective (one database instance)
- Easier backups and maintenance
- Perfect for SaaS with moderate tenant count

**Cons:**
- Requires careful query filtering (mitigated by Global Scopes)
- Single point of failure (mitigated by replication)

**Alternative Considered:** Database-per-tenant (overkill for assessment scope)

---

## 📈 Performance Optimizations

### Database

- **Composite Indexes**: `tenant_id` combined with frequently queried columns
- **Foreign Key Constraints**: Database-level integrity and cascade rules
- **Eager Loading**: Relationships loaded upfront to prevent N+1 queries

```php
// Example: TaskFilterService
Task::query()
    ->with(['creator:id,name,email', 'assignedUser:id,name,email'])
    ->visibleTo($user)
    ->get();
```

### Caching (Future Enhancement)

```php
// Example: Cache tenant statistics
Cache::remember("tenant.{$tenantId}.stats", 3600, function() {
    return Task::selectRaw('status, COUNT(*) as count')
        ->groupBy('status')
        ->get();
});
```

### Queue Jobs (Future Enhancement)

- Task assignment notifications
- Email digests
- Audit log cleanup

---

## 🛠️ Development Guidelines

### Code Standards

- **PSR-12**: Follow PHP coding standards
- **Type Hints**: Use strict types on all methods
- **PHP 8.2+ Features**: Constructor promotion, enums, readonly classes
- **SOLID Principles**: Single responsibility, dependency injection

### Adding New Features

1. Create migration
2. Update models (add relationships, scopes)
3. Create Action class (if single operation)
4. Create/update Service (if complex workflow)
5. Add Policy methods (authorization)
6. Create Form Request (validation)
7. Add Controller method (thin orchestration)
8. Create API Resource (response formatting)
9. Write tests (Feature + Unit)

---

## 🐛 Common Issues & Troubleshooting

### Issue: "Tenant context not found"

**Cause:** Missing `X-Tenant-ID` header

**Solution:** Include header in all authenticated requests

```bash
curl -H "X-Tenant-ID: 1" -H "Authorization: Bearer {token}" http://localhost:8000/api/tasks
```

### Issue: 404 on existing resource

**Cause:** Resource belongs to different tenant

**Solution:** Verify `X-Tenant-ID` matches resource's tenant

### Issue: Validation error on task assignment

**Cause:** Assigned user belongs to different tenant

**Solution:** Ensure assigned user exists in the same tenant


---

## 👥 Author

**Saad Abdelrazek**
- Email: saad.abdelrazek.omar@gmail.com
- GitHub: @SaadAbdelRazek

---

## 🙏 Acknowledgments

- Laravel Framework
- Laravel Sanctum for authentication
- PHPUnit for testing

---
