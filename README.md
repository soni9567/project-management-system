# Project Management System (PMS)

A REST API-based Project Management System developed using Laravel 13, PHP 8.5, MySQL and Laravel Sanctum.

## 1. Project Overview

The Project Management System allows organizations to manage projects, assign developers, create and track tasks, add task comments and monitor project progress.

The application provides role-based access control for Admin, Project Manager and Developer users.

## 2. Technology Stack

- Backend: Laravel 13
- Language: PHP 8.5+
- Database: MySQL 8.4
- Authentication: Laravel Sanctum
- API Architecture: REST API
- Testing: PHPUnit / Laravel Feature Tests
- API Testing: Postman

## 3. User Roles

### Admin

- Full system access.
- Manage projects and users.
- Assign developers to projects.
- Create, update and delete tasks.
- View dashboard statistics.

### Project Manager

- Create projects.
- Manage projects created by themselves.
- Assign developers to their projects.
- Create and manage project tasks.
- Reopen completed tasks.
- Monitor project progress.

### Developer

- View assigned projects.
- View assigned tasks.
- Update own tasks.
- Change task status according to business rules.
- Add comments to accessible tasks.
- Cannot create or delete tasks.

## 4. Core Features

### Authentication

- Login using Laravel Sanctum.
- Logout and token revocation.
- Authenticated user profile.
- Role-based middleware.

### Project Management

- Create, list, view, update and delete projects.
- Assign developers to projects.
- Validate project start and end dates.
- Restrict Project Managers to their own projects.

### Task Management

- Create and update tasks.
- Assign tasks to project developers.
- Priority: Low, Medium, High.
- Status: Todo, In Progress, Completed.
- Validate task due dates against project dates.
- Search, filter and paginate tasks.

### Task Business Rules

- Tasks must belong to valid projects.
- Developers must be project members before assignment.
- Developers can only access their assigned tasks.
- Developers cannot delete tasks.
- Developers cannot directly move a task from Todo to Completed.
- Only Admin or Project Manager can reopen completed tasks.

### Comments

- Add comments to accessible tasks.
- Associate comments with users and tasks.

### Dashboard

- Total projects.
- Total tasks.
- Completed tasks.
- Pending tasks.
- Overdue tasks.
- Project-wise completion percentage.
- Projects without tasks show 0% completion.

## 5. Installation and Setup

### Requirements

- PHP 8.3 or higher.
- Composer.
- MySQL 8.0 or higher.
- Git.

### Clone Repository

```bash
git clone https://github.com/soni9567/project-management-system.git
cd project-management-system
```

### Install Dependencies

```bash
composer install
```

### Configure Environment

Copy the environment file:

```bash
cp .env.example .env
```

For Windows PowerShell:

```powershell
Copy-Item .env.example .env
```

Generate application key:

```bash
php artisan key:generate
```

### MySQL Database Configuration

Create a MySQL database named:

```sql
CREATE DATABASE project_management;
```

Update the following environment variables in `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3307
DB_DATABASE=project_management
DB_USERNAME=your_database_username
DB_PASSWORD=your_database_password
```

Use the correct MySQL port and credentials for your environment.

### Run Migrations

```bash
php artisan migrate
```

### Seed Demo Users

```bash
php artisan db:seed --class=UserSeeder
```

### Start Development Server

```bash
php artisan serve --host=127.0.0.1 --port=8001
```

The default server URL is:

http://127.0.0.1:8001

## 6. Demo Accounts

These accounts are provided by the development seeder.

| Role            | Email                 | Password        |
| --------------- | --------------------- | --------------- |
| Admin           | admin@example.com     | Admin@12345     |
| Project Manager | manager@example.com   | Manager@12345   |
| Developer       | developer@example.com | Developer@12345 |

Change these credentials before any production deployment.

## 7. API Endpoints

Base URL:

http://127.0.0.1:8001/api

All protected routes require:

```http
Authorization: Bearer YOUR_ACCESS_TOKEN
Accept: application/json
```

### Authentication

| Method | Endpoint | Description                |
| ------ | -------- | -------------------------- |
| POST   | /login   | Login                      |
| POST   | /logout  | Logout                     |
| GET    | /user    | Current authenticated user |

### User Management (Admin Only)

| Method | Endpoint      | Description |
| ------ | ------------- | ----------- |
| GET    | /users        | List users  |
| POST   | /users        | Create user |
| GET    | /users/{user} | View user   |
| PUT    | /users/{user} | Update user |
| DELETE | /users/{user} | Delete user |

### Projects

| Method | Endpoint                    | Description       |
| ------ | --------------------------- | ----------------- |
| GET    | /projects                   | List projects     |
| POST   | /projects                   | Create project    |
| GET    | /projects/{project}         | View project      |
| PUT    | /projects/{project}         | Update project    |
| DELETE | /projects/{project}         | Delete project    |
| POST   | /projects/{project}/members | Assign developers |

### Tasks

| Method | Endpoint             | Description           |
| ------ | -------------------- | --------------------- |
| GET    | /tasks               | List and filter tasks |
| POST   | /tasks               | Create task           |
| GET    | /tasks/{task}        | View task             |
| PUT    | /tasks/{task}        | Update task           |
| PATCH  | /tasks/{task}/status | Update status         |
| DELETE | /tasks/{task}        | Delete task           |

### Comments and Dashboard

| Method | Endpoint               | Description          |
| ------ | ---------------------- | -------------------- |
| POST   | /tasks/{task}/comments | Add task comment     |
| GET    | /dashboard             | Dashboard statistics |

## 8. Task Listing Filters

The task listing API supports database-level filtering and pagination.

Example:

```http
GET /api/tasks?status=in_progress&priority=high&page=1
```

Available parameters:

- search or title
- project_id
- developer_id
- status
- priority
- per_page

## 9. Running Automated Tests

Run all automated tests:

```bash
php artisan test
```

The feature tests cover:

- Authentication and logout.
- Project creation and authorization.
- Developer assignment validation.
- Task creation and due-date validation.
- Task status transition rules.
- Unauthorized task access.
- Task listing filters and pagination.
- Task comments.
- Dashboard statistics and empty project progress.

The test environment uses an isolated SQLite in-memory database.

## 10. Database Tables

- users
- projects
- project_members
- tasks
- task_comments
- personal_access_tokens
- cache
- jobs
- migrations

The database uses Eloquent relationships, foreign keys and indexes.

## 11. Security Notes

- Never commit the `.env` file.
- Never expose database passwords or API tokens.
- Use strong credentials in production.
- Replace demonstration credentials before deployment.
- Configure production HTTPS and secure server settings.

## 12. Project Structure

```text
app/
  Http/
    Controllers/
      Api/
    Middleware/
    Requests/
    Resources/
  Models/
  Policies/

database/
  migrations/
  seeders/

routes/
  api.php

tests/
  Feature/
  Unit/

README.md
```

## 13. Submission

The complete Laravel source code, database migrations, seeders, automated tests, README documentation and Postman collection are included in the repository.

## 14. Postman Collection

The Postman API collection is available at:

postman/PMS_Postman_Collection.json

Import this JSON file into Postman to test the application APIs.
