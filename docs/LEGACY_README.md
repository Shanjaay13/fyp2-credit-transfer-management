# The Academic Lobby System (FYP1)
## Comprehensive Technical Documentation, Architecture Specification, and User Guide

---

## 1. Executive System Summary & Purpose

The Academic Lobby System is an enterprise-grade academic management, study plan tracking, and statutory credit auditing portal engineered for Final Year Project 1 (FYP1). The platform acts as a centralized operational hub ("The Academic Lobby") that integrates student academic rosters, dual-track curriculum structures (Intake A and Intake B), Malaysian Qualifications Agency (MQA) statutory credit classification rules, automated credit transfer CSV parsing, and real-time synchronization with an external Program Learning Outcomes (PLO) database.

Higher education institutions face significant operational challenges when tracking student academic progression across multiple intake cohorts, managing transfer credit exemptions from prior diploma programs, verifying graduation eligibility against strict statutory criteria, and auditing course failure rates. The Academic Lobby System resolves these challenges by automating data workflows, enforcing strict data validation engines, and providing role-tailored dashboards for Administrators, Program Directors, Deans, Lecturers, and Students.

---

## 2. Problem Statement and Strategic Objectives

### 2.1 Current State Vulnerabilities
Prior to the implementation of The Academic Lobby, higher education administrative workflows suffered from severe operational bottlenecks:

1. Data Fragmentation & Redundant Operations: Student Administration Services (SAS) and academic departments maintained disconnected spreadsheets and database silos. Academic records, student rosters, and course changes were transcribed manually, introducing high error rates and processing delays.
2. High Cognitive Burden for Graduation Audits: Program Directors (PD) had to manually calculate accumulated credit hours for graduating diploma students across five distinct MQA regulatory classifications. Manual auditing across 90-credit minimum requirements frequently led to structural oversights and delayed graduation clearances.
3. Lack of Course Performance Visibility: Institutional leadership lacked a centralized mechanism to monitor cross-semester module failure rates. High failure rates in specific technical courses went undetected, preventing timely syllabus adjustments or remedial academic interventions.
4. Rigid Curriculum Templates: Students entering with advanced standing (Credit Transfer, Direct Entry) or special statuses (International, Exchange) were forced into rigid master study plans. Customizing study plans for non-standard students required manual paperwork and offline tracking.

### 2.2 Strategic System Objectives
- Centralize Data Pipelines: Unify student profiles, curriculum master tracks, transfer credits, and external academic achievements into a single integrated portal.
- Automate Compliance Audits: Embed a dynamic credit evaluation engine that checks historical student credit accumulations against regulatory MQA minimum thresholds automatically.
- Eliminate Duplicate Data Entry: Provide high-performance bulk CSV ingestion engines with real-time duplicate collision detection to protect database integrity.
- Support Dual-Track Flexibility: Enable Program Directors to manage Intake A and Intake B curriculum tracks, clone study plans with single-click actions, and apply individualized course overrides for special case students.
- Provide Actionable Analytics: Deliver view-only macro-level analytics dashboards for Faculty Deans and Lecturers to monitor student transcripts and course failure rates.

---

## 3. Technology Stack and Architectural Rationale

The Academic Lobby System is constructed using modern software engineering patterns, prioritizing security, scalability, computational efficiency, and maintainability.

### 3.1 Backend Framework: Laravel 11.x (PHP 8.2+)
Laravel was selected as the primary enterprise web framework due to its robust Model-View-Controller (MVC) design pattern, built-in security features, and powerful database abstractions:
- Eloquent ORM: Simplifies complex relational database queries, standardizes Model relationships (BelongsTo, HasMany, BelongsToMany), and enforces parameterized PDO prepared statements to protect against SQL Injection attacks.
- Middleware Pipeline: Implements Granular Role-Based Access Control (RBAC) via custom HTTP middleware (`CheckRole`), verifying authenticated session permissions before executing controller logic.
- Service Layer Architecture: Decouples business logic from HTTP routing. Synchronization logic is encapsulated within `PloSyncService`, facilitating clean unit testing and maintenance.
- Artisan CLI Utility: Automates database migrations, database seeding, schema maintenance, and background sync commands.

### 3.2 Frontend Architecture: Laravel Blade & Vanilla CSS Design System
- Blade Templating Engine: Renders dynamic HTML views on the server, avoiding single-page application (SPA) client-side rendering overhead while preserving fast page load times and standard HTTP routing.
- Custom Vanilla CSS Design System (`public/css/app.css`): Engineered without bloated external CSS frameworks (such as Tailwind CSS or Bootstrap) to maintain full control over styling performance. The design system utilizes:
  - Custom CSS HSL Color Tokens: Harmonious color palettes for dark/light surfaces, status indicators, and background layers.
  - Glassmorphic Styling: Subtle container backdrops, progress bars, state badges, and clean grid layouts.
  - Responsive Grid & Table Layouts: Formatted for seamless viewing across desktop workstations, tablets, and mobile displays.

### 3.3 Multi-Database Architecture: Dual-SQLite Isolation
The application utilizes a dual-database architecture using SQLite (`pdo_sqlite`):
1. Main Lobby Database (`database/database.sqlite`): Stores user accounts, role definitions, master study plans, module catalogs, MQA classification rules, student module overrides, audit logs, and local academic records.
2. External PLO Database Mirror (`database/alo_database.sqlite`): Mirrors the external Program Learning Outcomes (PLO) system database. This database isolates raw assessment scores, component mark breakdowns, and external student grades, preventing direct schema coupling between the Lobby portal and external institutional software.

---

## 4. System Architecture and Component Mapping

```
                                +-----------------------------------+
                                |     Browser Client / User UI      |
                                +-----------------------------------+
                                                  |
                                                  v
                                +-----------------------------------+
                                |      Laravel HTTP Router          |
                                |          (routes/web.php)         |
                                +-----------------------------------+
                                                  |
                                                  v
                                +-----------------------------------+
                                |       CheckRole Middleware        |
                                |   (Admin, PD/Dean, Lecturer, St)  |
                                +-----------------------------------+
                                                  |
                                                  v
     +-----------------------------------------------------------------------------------+
     |                               Controller Layer                                    |
     |  +-------------------+  +--------------------------+  +------------------------+  |
     |  | AdminController   |  | ProgramDirectorController|  | Lecturer/DeanController |  |
     |  +-------------------+  +--------------------------+  +------------------------+  |
     +-----------------------------------------------------------------------------------+
                                      |                       |
                                      v                       v
                         +-------------------------+  +-----------------------+
                         |     Eloquent Models     |  |    PloSyncService     |
                         | (User, Module, Plan...) |  |  (Multi-DB Sync Engine)|
                         +-------------------------+  +-----------------------+
                                      |                       |
                                      v                       v
                         +-------------------------+  +-----------------------+
                         |   Main Lobby Database   |  | External PLO Database |
                         | (database/database.sqlite)| (database/alo_database.sqlite)
                         +-------------------------+  +-----------------------+
```

### Key Components Directory Mapping
- Controllers: `app/Http/Controllers/`
  - `AdminController.php`: Student/Staff CRUD, CSV Roster Ingestion, Duplicate Collision Detection, MQA Caps Configuration, Audit Log Logging.
  - `ProgramDirectorController.php`: Dual-Track Master Plans, Plan Duplication, Intake Mapping, Credit Transfer CSV Ingestion, Student Overrides.
  - `LecturerController.php`: View-only student directory, study plan inspection, and credit completion summaries.
  - `DeanController.php`: View-only student transcript inspection and failure rate analytics.
  - `StudentController.php`: Student dashboard, active study plan visualization, MQA credit auditing, retakes audit trail, CGPA tracking.
  - `AuthController.php`: User authentication, password verification, and session management.
  - `DashboardController.php`: Role-based dashboard redirect router.
- Services: `app/Services/PloSyncService.php` (Multi-database synchronization engine).
- Models: `app/Models/` (`User`, `Role`, `Module`, `StudyPlan`, `AcademicRecord`, `SpecialStatus`, `MqaClassification`, `StudentModuleOverride`, `AuditLog`).
- Views: `resources/views/` (Organized by role subdirectories: `admin/`, `pd/`, `dean/`, `lecturer/`, `student/`, `layouts/`).

---

## 5. Detailed Feature Breakdown

### 5.1 Role-Based Access Control (RBAC) & User Matrix
The system enforces strict permission boundaries across five distinct user roles:

| Role Name | Access Scope | System Privileges |
| :--- | :--- | :--- |
| System Administrator | Global System | Full CRUD for students and staff, bulk CSV student roster ingestion, duplicate collision visual warnings, dynamic MQA minimum credit cap updates, manual PLO sync triggers, system audit log viewing. |
| Faculty Dean | Executive View-Only | View-only access across all student profiles and transcripts, cross-semester module failure rate analytics, credit completion reviews. Restricted from modifying study plans. |
| Program Director (PD) | Departmental Management | Dual-track study plan management (Intake A & Intake B), single-click plan duplication, intake cohort mapping, student special status tagging, individualized plan overrides, credit transfer CSV form ingestion. |
| Course Lecturer | View-Only Directory | View-only access to student profiles, registered study plans, and credit completion summaries. No configuration privileges. |
| Student Profile | Individual Scope | Personal student dashboard, active study plan sequence visualization, category-wise MQA credit progress bars, chronological retakes audit trail, cumulative grade point average (CGPA) tracking. |

### 5.2 Bulk Student Roster CSV Ingestion Engine & Duplicate Collision Detection
- Access Route: `POST /admin/import-roster` (`AdminController@importRoster`)
- Implementation Details:
  - Header Normalization: Converts column headers to lowercase, strips brackets, and replaces spaces with underscores. Accepts required fields: `student_id`, `full_name`, `academic_program`, `current_semester`, `institutional_email`, `default_password` (or bracketed equivalents `[Student ID]`, `[Full Name]`, etc.).
  - Automated Study Plan Binding: Upon ingesting each row, the controller automatically searches for the active `StudyPlan` matching the program code and default track (`Intake A`), populating `study_plan_id` instantly.
  - Duplicate Collision Detection Engine: Before creating a record, the engine checks `User::where('student_id', $studentId)->exists()`. If a duplicate is found, the engine skips insertion for that row, increments the collision counter, and appends a detailed collision notice to the session.
  - High-Visibility Visual Cue: Collisions trigger a distinct crimson alert banner (`background-color: #fef2f2`, `border: 2px solid #ef4444`) on the interface displaying the total duplicate count and line-item row numbers, ensuring administrators are immediately aware of skipped duplicate rows.

### 5.3 Dual-Track Master Curriculum Management (Intake A & Intake B)
- Controller Actions: `ProgramDirectorController@storeStudyPlan`, `duplicateStudyPlan`, `mapIntakeToStudyPlan`
- Implementation Details:
  - Academic institutions run three intake semesters per year (e.g., January, May, September), but maintain two primary curriculum sequencing tracks (Intake A and Intake B).
  - Program Directors assign student cohorts to Intake A or Intake B via `mapIntakeToStudyPlan`.
  - Automated Cascade Updates: Updating a student's intake type automatically updates their `study_plan_id` to the matching master track, eliminating manual database re-mapping.
  - Single-Click Template Duplication: Allows Program Directors to duplicate an existing study plan track (including all attached module mappings and semester distributions) with one click, creating fresh templates for new academic years instantly.

### 5.4 Credit Transfer CSV Ingestion Engine & Automatic Profile Tagging
- Access Route: `POST /pd/import-credit-transfer` (`ProgramDirectorController@importCreditTransfer`)
- Implementation Details:
  - Parses uploaded credit transfer forms (.csv, .xlsx) containing transferred module codes (`module_code` or `course_code`).
  - Matches course codes against the central `Module` database schema.
  - Ingests matching modules as `AcademicRecord` entries assigned with grade `EX` (Exempt / Credit Transferred, 4.00 Grade Points).
  - Inserts `StudentModuleOverride` records marking modules as `added` in Semester 1.
  - Automatic Special Case Status Tagging: Uploading a credit transfer file automatically updates the student's `special_status_id = 1` (`Credit Transfer (CT)`) and `student_type = 'Credit Transfer'`. This updates profile badges across all dashboards and unlocks individualized plan overrides.

### 5.5 Statutory MQA Minimum Credit Compliance Engine
- Access Route: `POST /admin/update-credits` (`AdminController@updateCredits`)
- Implementation Details:
  - Evaluates student degree progression against Malaysian Qualifications Agency (MQA) guidelines requiring a minimum of 90 total completed credit hours for Diploma programs.
  - Categorizes all curriculum modules into five statutory classifications:
    1. Compulsory Modules (National and university requirements, e.g., MPU courses)
    2. Core Modules (Fundamental technical discipline courses)
    3. Discipline Modules (Advanced specialized major courses)
    4. Industry Training (Formal industrial internship attachment)
    5. Elective Modules (Pathways chosen by the student)
  - Dynamic Regulatory Configuration: MQA minimum credit caps are stored dynamically in the `mqa_classifications` table. Administrators can adjust minimum credit thresholds via the Admin Console without modifying backend source code.

### 5.6 Individualized Student Plan Overrides Engine
- Access Routes: `POST /pd/student/{id}/add-override`, `POST /pd/student/{id}/remove-override/{overrideId}`
- Implementation Details:
  - Special case students (Credit Transfer, International, Exchange, Direct Entry) require tailored study plan structures that deviate from standard intake templates.
  - Selecting a special status flag unlocks the Individualized Plan Override editor for the Program Director.
  - Overrides allow adding custom modules to specific semesters or excluding standard template modules (`override_type = 'added'` or `'removed'`).
  - Active curriculum logic evaluates master track modules against student-specific overrides in real time, presenting a customized study plan sequence without altering master template tracks used by other students.

### 5.7 PLO Multi-Database Synchronization Engine (In-Depth Technical Mechanics)
- Service Class: `App\Services\PloSyncService`
- Execution Command: `php artisan sync:plo` (or `AdminController@triggerSync`)
- Integration Architecture:
  The Lobby portal synchronizes with the external Program Learning Outcomes (PLO) database using a dual-connectivity pipeline:
  1. Primary Pipeline (REST API Connection): Issues an authenticated HTTP GET request to the external PLO server (`http://127.0.0.1:8001/api/student-grades`) using Laravel's HTTP client with an authorization header (`X-PLO-API-Token`).
  2. Fallback Pipeline (Direct SQLite Mirror Connection): If the HTTP REST API server is offline or unreachable, `PloSyncService` automatically catches the network exception and falls back to querying the local PLO database mirror (`database/alo_database.sqlite`) directly via PDO.
- Grade Evaluation Logic:
  Raw mark components (coursework percentage, final exam score, component weightages) fetched from PLO are processed through a multi-tier grading matrix:

$$\text{Final Mark} = \left( \frac{\text{Coursework Raw}}{\text{Coursework Max}} \times \text{Coursework Weight} \right) + \left( \frac{\text{Final Exam Raw}}{\text{Final Exam Max}} \times \text{Final Exam Weight} \right)$$

  Grade Letters and Grade Points (GP) are evaluated as follows:
  - 80% to 100%: Grade `A` (4.00 GP)
  - 75% to 79%: Grade `A-` (3.75 GP)
  - 70% to 74%: Grade `B+` (3.50 GP)
  - 65% to 69%: Grade `B` (3.00 GP)
  - 60% to 64%: Grade `B-` (2.75 GP)
  - 55% to 59%: Grade `C+` (2.50 GP)
  - 50% to 54%: Grade `C` (2.00 GP)
  - 40% to 49%: Grade `D` (1.00 GP)
  - 0% to 39%: Grade `F` (0.00 GP)

  Strict Failure Rules:
  If a module includes a final examination, the student must achieve at least 50% raw mark in the final exam AND at least 50% weighted mark in coursework. If either condition fails, the grade defaults to `F` (0.00 GP) regardless of total percentage score.

### 5.8 Retake Override Evaluation Logic
- When a student retakes a previously failed module across subsequent semesters:
  1. The database records both historical attempts in `academic_records`.
  2. The sync service executes `applyGradeOverrides($studentId)`, identifying all attempts for the same module.
  3. The highest passing attempt is assigned `is_latest_passing_attempt = true`, while previous failed attempts are set to `false`.
  4. The student dashboard displays the latest passing grade as the active state in the study plan sequence while preserving the chronological retake history in the audit trail.

### 5.9 Dedicated Admin Role for Credit Transfer / Admissions & SAS (Role 6)
- Independent Department Handling:
  - Credit transfer verification and international admissions belong to a distinct operational unit—the Department of Admissions, Marketing Consultancy, and Student Advisory Services (SAS).
  - Rather than conflating academic program oversight with admissions operations under a single administrator, the system provides a dedicated role (`Role::CREDIT_TRANSFER_ADMIN = 6` / `Role::ADMISSIONS_ADMIN = 6`).
- Dedicated Admissions Console (`/admissions/dashboard`):
  - Accessible via designated role middleware (`CheckRole:admissions_admin` or `ct_admin`).
  - Key Performance Indicators: Total registered intake applicants, credit transfer candidates, approved exemptions, and pending reviews.
  - Applicant Roster & Filter Engine: Real-time search across matric IDs, applicant names, programs, and credit transfer statuses.
  - Batch Credit Transfer CSV Ingestion: Bulk import of course equivalence spreadsheets with automatic ingestion of `EX` grades (4.00 GP) directly into `academic_records`.
  - Evidence Dossier Handling: Upload supporting documentation and official transcripts directly to student dossiers.

### 5.10 Student Search & Filtering Interface (Program Director View)
- Location: Program Director Workspace -> Student Directory (`/pd/dashboard?view=students`).
- Structured Search & Filter Controls:
  - Filter by Programme: Dropdown selector filtering students by program code (e.g., `BAI` - Artificial Intelligence, `DIT` - Information Technology, `DCS` - Computer Science, or All).
  - Filter by Intake: Dropdown selector filtering students by intake cohort (e.g., `Jan-26`, `Sept-25`, `May-25`, `Jan-25`, `Sept-24`, or All).
  - Student Type Segmented Pills: Instant one-click filtering for:
    - *All Students*: Displays local, international, and credit transfer cohorts together.
    - *Credit Transfer Only*: Quick filter isolating students with incoming diploma exemptions for that specific intake.
    - *International*: Isolates international degree candidates.
    - *Standard Local*: Regular direct matriculants.
  - Keyword Search: Real-time filtering by student name or matriculation ID.
- Simplified Results Table:
  - Presents a de-cluttered, clean list containing basic identifiers: Student Name & Matric ID badge, Programme & Intake Cohort, Student Type tag, Status pill, and direct "View Student" profile action.

### 5.11 Student Detail Page Navigation (Two Distinct Views)
- Location: `/pd/student/{id}/profile`.
- Screen De-cluttering & Two Distinct Views:
  Instead of crowding all curriculum modules, override forms, evaluation dockets, and audit logs onto a single long scrolling page, the interface provides two clearly isolated, tab-navigated views:
  1. Tab 1: Study Plan:
     - Displays the modules the student has taken and still needs to take.
     - Default Organized List / Table Format: Clean semester-by-semester (Semesters 1 through 9, grouped by Year 1, Year 2, and Year 3) tables matching standard intake planning. Shows Module Code, Module Name, Classification tag, Credit Hours, Prerequisite satisfaction status, and clear progression pills (`Taken & Passed`, `Credit Transferred (EX)`, `In Progress`, `Still Needs to Take`).
     - Layout View Switcher: Seamless toggle button to switch between the Organized List/Table format and the official 3x3 Matrix layout (with golden student header banner and 3-year grid table matching statutory institution dockets).
     - Collapsible Study Plan Layout Editor: On-demand drawer containing classification color legend bars, module override forms, and quick-add buttons.
  2. Tab 2: Study Progress / Competence (Results):
     - Displays performance, grades, and academic standing pulling data directly from existing `academic_records` (ARO database tables) without manual duplication.
     - Official Academic Standing & Performance Record: Current Cumulative GPA (CGPA) with Honours standing classification, Latest Semester GPA, Total Credits Earned, and degree completion percentage.
     - Modules Pending Retake Status: Clear standing confirmation or high-visibility repeat alert with mandatory advisory retake mandate.
     - Complete ARO Results Ledger: Detailed course history table showing completion term, module code, name, credits, grade (A, B+, EX, F), grade points, and competence standing.
     - Credit Transfer & Exemption Verification Docket: Official Program Director authorization records, decision actions (Approve, Reject, Reconsider), attached evidence file download slip, and applied override configuration logs.

---

## 6. System Security, Data Integrity, and Audit Logging

The platform incorporates comprehensive security mechanisms to satisfy institutional data privacy standards:

1. Password Hashing: User passwords are encrypted using the BCRYPT hashing algorithm (`Hash::make()`) with configurable cost rounds.
2. Cross-Site Request Forgery (CSRF) Protection: All POST, PUT, and DELETE forms require embedded CSRF security tokens (`@csrf`), preventing unauthorized cross-site form submissions.
3. SQL Injection Prevention: Database interactions utilize Eloquent ORM parameterized PDO bindings, preventing malicious SQL injection attacks.
4. Immutable Audit Ledger (`audit_logs` table): All administrative actions (CSV roster uploads, credit transfer ingestion, student status updates, plan overrides, study plan deletions, and MQA threshold modifications) are logged automatically with timestamp, user ID, action summary, description, and client IP address.

---

## 7. Guidance on How to Run the System

Follow these instructions to configure and execute the Academic Lobby System from scratch.

### 7.1 System Prerequisites
- PHP 8.2 or higher (with `pdo_sqlite`, `mbstring`, and `openssl` extensions enabled)
- Composer (PHP Dependency Manager)
- Node.js 18+ and NPM
- SQLite3

### 7.2 Installation Commands
1. Clone or extract the project repository into your local workspace.
2. Open a terminal in the root directory (`/Users/shanjaay/Downloads/FYP1`) and install PHP dependencies:
```bash
php composer.phar install
```
*(or `composer install` if global Composer is installed)*

3. Install frontend asset dependencies:
```bash
npm install
```

### 7.3 Environment Setup
Verify that your `.env` configuration file exists and contains the correct SQLite database connections:
```env
APP_NAME="Academic Lobby"
APP_ENV=local
APP_KEY=base64:XG8d2B1H0rV+p4Z6J8mN9Q2wE4rT6yU8iO0pA2sD4fG=
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=sqlite
DB_DATABASE=/Users/shanjaay/Downloads/FYP1/database/database.sqlite

ALO_DB_CONNECTION=sqlite
ALO_DB_DATABASE=/Users/shanjaay/Downloads/FYP1/database/alo_database.sqlite
```

### 7.4 Database Initialization & Seeding Commands
Run the following Artisan commands in order to initialize the application state from scratch:

```bash
# 1. Reset and seed main application database
php artisan migrate:fresh --seed

# 2. Setup and seed external PLO database mirror
php artisan setup:plo-database

# 3. Execute initial PLO synchronization
php artisan sync:plo
```

### 7.5 Launching Development Servers
Start the Laravel local HTTP server:
```bash
php artisan serve
```
The application will be accessible at: http://127.0.0.1:8000

*(Optional)* Compile frontend assets via Vite:
```bash
npm run dev
```

---

## 8. Comprehensive System Testing & Verification Guide

The system includes automated testing tools and live verification scripts to validate all features thoroughly before deployment or academic evaluation.

### 8.1 Automated PHPUnit Feature & Unit Test Suite
The project includes a comprehensive automated PHPUnit test suite in [`tests/Feature/AcademicLobbySystemTest.php`](file:///Users/shanjaay/Downloads/FYP1/tests/Feature/AcademicLobbySystemTest.php), covering:
- Authentication & Role-Based Access Control
- Admin Student CRUD & Automated Study Plan Resolution
- Soft Delete & Profile Recovery
- CSV Roster Upload & Duplicate Collision Detection Visual Cues
- Credit Transfer Ingestion & Automated Special Status Tagging
- Program Director Master Plan Duplication & Overrides
- Lecturer and Dean View-Only Inspections

Execute the automated test suite with:
```bash
php artisan test
```
*Expected Output: PASSED (91 tests, 544 assertions).*

### 8.2 End-to-End Live System Verification Script
To run an intensive live verification against a fresh database, execute the verification script [`test_all_features.php`](file:///Users/shanjaay/Downloads/FYP1/test_all_features.php):

```bash
php test_all_features.php
```

This script automatically executes the following sequence:
1. Re-initializes the database from scratch (`migrate:fresh --seed`).
2. Populates the PLO database mirror (`setup:plo-database`).
3. Executes PLO sync (`sync:plo`).
4. Verifies User Roles and Permissions.
5. Tests Manual Student Creation and automatic study plan mapping.
6. Tests Intake Type changes (`Intake A` to `Intake B`) and confirms automatic study plan cascade updates.
7. Tests CSV Roster Upload and verifies duplicate ID collision warnings.
8. Tests Credit Transfer CSV Upload and verifies automatic profile tagging (`special_status_id = 1`).
9. Verifies system audit log generation.

### 8.3 Manual Feature Demonstration Steps for Lecturers

Evaluators and lecturers can test all major features interactively using the sample files provided in `demo_csv_files/`:

1. Test Bulk Student Roster Upload (Admin Role):
   - Login: `admin@gmail.com` / `password`
   - Action: Navigate to Admin Console -> Ingest Bulk Student Roster (.csv).
   - Test File 1: Upload [`demo_csv_files/admin_student_roster_batch1.csv`](file:///Users/shanjaay/Downloads/FYP1/demo_csv_files/admin_student_roster_batch1.csv) to import 5 new student profiles automatically bound to `Intake A`.
   - Test File 2: Upload [`demo_csv_files/admin_student_roster_duplicate_test.csv`](file:///Users/shanjaay/Downloads/FYP1/demo_csv_files/admin_student_roster_duplicate_test.csv) to observe the high-visibility Duplicate Collision Detection warning banner.

2. Test Dedicated Admissions & Credit Transfer Administration (Admissions Admin Role):
   - Login: `admissions@gmail.com` / `password` (or click the quick 1-click chip on the login screen)
   - Action: Access `/admissions/dashboard`.
   - Features: View department KPIs, search across applicants, and ingest credit transfer CSV spreadsheets directly into student dossiers.

3. Test Structured Search & Filtering Interface (Program Director Role):
   - Login: `pd@gmail.com` / `password`
   - Action: Click on **Student Directory** in the top navigation bar.
   - Filtering: Filter by Programme (`BAI`), Intake (`Jan-26`), or click the **Credit Transfer Only** quick filter pill to instantly isolate transfer candidates.
   - Result: Clean, simplified 5-column table displaying Student Identifiers, Programme & Intake, Student Type, Status, and "View Student" profile action.

4. Test Student Detail Page Navigation (Two Distinct Views):
   - Login: `pd@gmail.com` / `password`
   - Action: Click **View Student** for any student (e.g. `BAI2026001` or `BAI2026002`).
   - Two Distinct Views:
     - **Tab 1: Study Plan**: View completed courses vs subjects still needed for graduation in clean organized list/table format. Click **3x3 Matrix View** to toggle into the official 3x3 grid table matching reference image dockets. Click **Edit Study Plan Layout** to open the course override tool.
     - **Tab 2: Study Progress / Competence (Results)**: View CGPA honours classifications, Latest Term GPA, pending retake alerts, and full historical results loaded directly from the `academic_records` (ARO) table without manual duplication. For credit transfer candidates, review and approve/reject applications via the verification docket.

5. Test View-Only Analytics (Lecturer & Dean Roles):
   - Login: `lecturer@gmail.com` / `password` or `dean@gmail.com` / `password`
   - Action: Inspect student directory, transcript summaries, and course completion metrics in view-only mode.

---

## 9. System Security and Audit Trail Reference

All administrative operations generate structured audit log entries in the `audit_logs` table. Operators can inspect recent activity directly via the Admin Console.

Audit Log Data Structure:
- `id`: Auto-incrementing primary key
- `user_id`: ID of the authenticated user who initiated the action
- `action`: Alphanumeric action category (e.g., "Ingested Student Roster", "Updated Special Status", "Applied Student Override")
- `description`: Detailed text summary of affected records and parameters
- `ip_address`: IPv4/IPv6 address of the HTTP request client
- `created_at`: Immutable UTC timestamp

---

## 10. Future Works and System Roadmap

To build upon the FYP1 conceptual foundation, the following enhancements are planned for Final Year Project 2 (FYP2) and future production releases:

1. Automated Credit Transfer OCR Parser: Integrate optical character recognition (OCR) engines (such as Tesseract OCR or cloud vision APIs) to parse scanned PDF credit transfer transcripts directly, eliminating manual CSV conversion.
2. AI-Driven Academic Advisement Engine: Embed machine learning recommendation models to analyze historical student performance, predict course failure risks, and dynamically recommend optimal study plan load adjustments for struggling students.
3. Real-Time Event Notifications & WebSockets: Implement Laravel Reverb or Pusher WebSocket architecture to dispatch instant real-time notifications to students when credit transfer approvals or study plan overrides are applied.
4. Multi-Tenant University Architecture: Expand the database schema to support multi-tenancy, enabling multiple faculties and universities to operate isolated lobby portals within a single cloud deployment.
5. Interactive Data Visualization Analytics: Enhance the Dean and PD analytics dashboards with interactive Chart.js/D3.js heatmaps displaying cross-semester module failure rates, GPA distributions, and cohort completion trends.

---

## 11. Appendix: Demo Credentials and Server URLs Reference

### Portal Access URLs
- Academic Lobby Portal: http://127.0.0.1:8000
- External PLO System API (Mock): http://127.0.0.1:8001

### Test Account Credentials
All test accounts share the same default password: `password`

| Role | Email Address | Default Password | Primary System Purpose |
| :--- | :--- | :--- | :--- |
| System Administrator | `admin@gmail.com` | `password` | Admin Console, CSV roster upload, collision alerts, MQA caps, PLO sync, audit logs |
| Credit Transfer & Admissions Admin (SAS) | `admissions@gmail.com` | `password` | Dedicated Admissions & SAS console, marketing consultancy intakes, credit transfer CSV batch ingestion, applicant rosters |
| Faculty Dean | `dean@gmail.com` | `password` | Executive view-only transcripts, failure analytics |
| Program Director (PD) | `pd@gmail.com` | `password` | Dual-track plans, structured student directory search, 2-view student details, study plan overrides, credit transfer approvals |
| Lecturer | `lecturer@gmail.com` | `password` | View-only student directory and credit summaries |
| Student (Standard) | `shanjaay@student.com` | `password` | Student dashboard, study plan view, MQA credit auditing, retakes audit trail |
| Student (Credit Transfer) | `dhiviyan@student.com` | `password` | Student dashboard, credit transfer exemptions, individualized overrides view |
