# 🏢 MMLSAY Employee Contribution Portal

[![Laravel](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel)](https://laravel.com)
[![Filament](https://img.shields.io/badge/Filament-5.x-F59E0B?style=for-the-badge&logo=filament)](https://filamentphp.com)
[![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=for-the-badge&logo=php)](https://php.net)
[![License](https://img.shields.io/badge/License-MIT-green?style=for-the-badge)](LICENSE)

**MMLSAY Employee Contribution Portal** is an enterprise administrative portal built for managing Departments, Drawing & Disbursing Officers (DDOs), Fixed Pay and Permanent employees, grade-based contribution matrices, monthly treasury contributions, external ERP/MMLSAY APIs, and organization-wide security governance.

---

## ✨ Key Features

### 📋 1. Department, DDO & Employee Management
- **Department & 8-Digit DDO Governance**: Manage organizational departments and DDOs with masked 8-digit ID validation (`99999999`), treasury details, and district mappings.
- **Permanent & Fixed Pay Employee Profiles**: Support for both `Permanent` (Grades `I`–`IV`) and `Fixed Pay` staff with PAN, designation, pay band/grade pay, bank account details, active status normalization, and automatic DDO scoping for logged-in DDO users.
- **Full Lifecycle Auditing**: Eloquent observers automatically track `created_by`, `updated_by`, and `deleted_by` across records and emit activity log entries.
- **Soft Deletion & Recovery**: Trash filtering, record restoration, and permanent force-delete protection.

### 💰 2. Contribution Matrix & DDO Monthly Contributions
- **Grade & Type Contribution Matrix**: Centralized rate card (`ContributionMatrix`) mapping monthly deduction/contribution rates for `Permanent` employees by grade and a flat rate for `Fixed Pay` employees:
  - `Fixed Pay` (Flat Rate): **₹225.00**
  - `Permanent` — Grade `IV`: **₹250.00**
  - `Permanent` — Grade `III`: **₹500.00**
  - `Permanent` — Grade `II`: **₹650.00**
  - `Permanent` — Grade `I`: **₹1,000.00**
- **Automatic Employee Mapping**: Observers on both `Employee` and `ContributionMatrix` keep `contribution_matrix_id` synchronized automatically when employees or matrix rules are created, edited, activated, or deactivated.
- **DDO Bulk & Single Contribution Entry**:
  - Per-employee rates are automatically resolved from the active matrix (no manual flat rate override), with live category breakdowns and total payable previews.
  - Unmapped and inactive employees are automatically flagged and skipped during bulk submissions.
  - Enforces chronological month-by-month contribution compliance per financial year (configurable via System Settings).
- **Bulk Export Support**: Every Management, User, and Audit Hub resource (`Departments`, `DDOs`, `Contribution Matrix`, `Employees`, `Contributions`, `Users`, `Authentication Logs`, `Activity Logs`, and `API Access Logs`) provides `ExportBulkAction` under **Bulk Actions**.

### 🛡️ 3. Advanced Security & Password Governance
- **Email Multi-Factor Authentication (MFA)**: Built-in 2FA OTP verification delivered directly to the user's email with configurable code expiry.
- **Password History Restrictions**: Prevents credential reuse by checking new passwords against historical records via `PasswordHistoryRule`.
- **Configurable Password Complexity**: Enforce minimum/maximum length, uppercase, lowercase, numeric digits, and special character policies.
- **Lockout & Rate Limiting**: Protection against brute-force login attempts, forgot-password requests, and 2FA resend spamming with automated lockout durations.

### 🔑 4. Role-Based Access Control (RBAC)
- **Filament Shield Integration**: Fine-grained role, resource, page, and widget authorization powered by Spatie Permission and generated policies.
- **Pre-Seeded Operational Roles**: Includes `RoleSeeder` configuring **`HR`** (26 permissions covering Contribution Matrix, DDOs, Employees, Users, and overview widgets) and **`DDO`** (18 permissions covering Contribution Matrix, Employees, Employee Contributions, and DDO dashboard widgets).
- **Super Admin Management**: Dedicated Artisan CLI tools for granting unrestricted `super_admin` privileges.

### 📊 5. Centralized Audit Hub
- **Authentication Logs**: Records successful and failed logins, client IP addresses, user agents, login timestamps, and logout times.
- **Activity Logs**: Automated tracking of model creations, updates (with attribute change diffs), deletions, and restorations.
- **API Access Logs**: Full request latency tracking, caller IP, HTTP method, endpoint, parameters, response status codes, and dispatched record counts.

### ⚙️ 6. System Settings Dashboard
- **Dynamic Configuration Hub**: Web-based administration for application identity, registration/email/account policies, password complexity & expiry, 2FA/lockout/throttle thresholds, and contribution month-skipping compliance (`allow_skipping_contribution_months`).

### 📈 7. Interactive Dashboard & Analytics
- **DDO Stats Overview (`DdoStatsOverviewWidget`)**: Tracks active staff, latest deposited monthly contribution totals, and pending contribution amounts summed dynamically from each pending employee's mapped matrix rate.
- **Monthly Contribution Chart (`MonthlyContributionChartWidget`)**: Dual-axis bar chart showing monthly active contributing employees and total deposited ₹ amounts across Financial Years (Apr–Mar) and Calendar Years (Jan–Dec).
- **Recent DDO Registrations (`LatestDdosWidget`) & Welcome Widget**: Quick-reference dashboard widgets gated by Shield permissions.

### 🌐 8. Enterprise ERP & MMLSAY API Manager
- **Secured Endpoints (`/api/ddos`, `/api/employees`, `/api/mmlsay/employee`)**: Token authentication via `X-API-KEY` header, `Authorization: Bearer <token>`, or query parameter.
- **Controller Authorization & IP Whitelisting**: Restrict API keys to specific service controllers and authorized client IP addresses.
- **Per-Key Rate Limiting**: Configurable requests-per-minute throttling per client token.
- **Delta Sync & Payloads**: Incremental `updated_since` / `since` / `from_date` querying for `/api/ddos` and `/api/employees`, plus nested profile/bank/DDO/contribution history payloads for `/api/mmlsay/employee`.

---

## 🛠️ Technology Stack

- **Framework**: [Laravel 13](https://laravel.com)
- **Admin Panel**: [Filament v5](https://filamentphp.com)
- **Permissions**: [Filament Shield](https://github.com/bezhanSalleh/filament-shield) / [Spatie Permission](https://github.com/spatie/laravel-permission)
- **Testing & Code Style**: [Pest v4](https://pestphp.com) & [Laravel Pint](https://laravel.com/docs/pint)
- **Database**: MySQL / SQLite / PostgreSQL
- **Frontend / Styling**: Tailwind CSS, Alpine.js, Blade Icons

---

## 🚀 Getting Started

### Prerequisites

Ensure the following are installed on your environment:
- **PHP** `>= 8.3` (with `pdo`, `mbstring`, `openssl`, `curl` extensions)
- **Composer** `>= 2.7`
- **Node.js & NPM** `>= 20.x`

### Installation

1. **Clone the repository**:
   ```bash
   git clone https://github.com/XAPHNE/ContractualEmployeeMamagemntHub.git cemh
   cd cemh
   ```

2. **Install PHP and Node dependencies**:
   ```bash
   composer install
   npm install
   npm run build
   ```

3. **Configure Environment**:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Run Database Migrations & Seeders**:
   ```bash
   php artisan migrate
   php artisan db:seed --class=SettingSeeder
   php artisan db:seed --class=ContributionMatrixSeeder
   php artisan db:seed --class=RoleSeeder
   ```

5. **Generate Shield Permissions & Setup Super Admin**:
   ```bash
   php artisan shield:generate --all
   php artisan shield:super-admin
   ```

6. **Serve the Application**:
   ```bash
   php artisan serve
   ```

   Access the admin portal at: **`http://localhost:8000/admin`**

---

## 📂 Project Structure

```text
app/
├── Filament/
│   ├── Exports/                         # Filament bulk CSV/XLSX exporters (9 resources)
│   ├── Pages/
│   │   ├── Auth/                        # Login, EditProfile, RequestPasswordReset
│   │   └── SystemSettings.php           # Security, contribution & app settings
│   ├── Resources/
│   │   ├── ActivityLogs/                # Model activity audit resource
│   │   ├── ApiKeys/                     # API key management resource
│   │   ├── ApiLogs/                     # API access audit resource
│   │   ├── AuthenticationLogs/          # Authentication tracking resource
│   │   ├── ContributionMatrices/        # Type & Grade contribution rate matrix
│   │   ├── Ddos/                        # DDO management resource
│   │   ├── Departments/                 # Department management resource
│   │   ├── EmployeeContributions/       # Monthly contribution entry & bulk recorder
│   │   ├── Employees/                   # Permanent & Fixed Pay employee resource
│   │   └── Users/                       # Portal user management resource
│   └── Widgets/
│       ├── DdoStatsOverviewWidget.php   # Active staff, deposited & matrix-based pending totals
│       ├── LatestDdosWidget.php         # Recent DDO registrations
│       ├── MonthlyContributionChartWidget.php # Monthly contributions & active employee chart
│       └── WelcomeWidget.php            # Portal welcome card
├── Http/
│   ├── Controllers/Api/                 # DdoApiController, EmployeeApiController, MmlsayApiController
│   ├── Middleware/                      # AuthenticateApiKey
│   └── Resources/                       # DdoResource, EmployeeResource
├── Listeners/
│   └── LogAuthenticationEvent.php       # Login/logout audit listener
├── Models/                              # ContributionMatrix, Employee, EmployeeContribution, Ddo, Department, etc.
├── Observers/                           # ContributionMatrixObserver, EmployeeObserver, DdoObserver, DepartmentObserver, UserObserver
├── Policies/                            # Filament Shield authorization policies
├── Providers/
│   └── Filament/
│       └── AdminPanelProvider.php       # Filament panel configuration
├── Rules/
│   └── PasswordHistoryRule.php          # Password rotation rule
└── Services/
    └── ContributionRecorderService.php  # Bulk rate resolution, summary & recording service

database/
└── seeders/
    ├── ApiKeySeeder.php
    ├── ContributionMatrixSeeder.php     # Fixed Pay & Permanent Grades I–IV rates
    ├── DatabaseSeeder.php
    ├── RoleSeeder.php                   # HR & DDO roles with assigned permissions
    └── SettingSeeder.php                # Default system settings
```

---

## 🔒 Security & Contribution

- **Security Reporting**: If you discover any security vulnerabilities, please open a confidential advisory or contact the project maintainers directly.
- **License**: This software is open-sourced under the [MIT License](LICENSE).
