# CLAUDE.md — IAAIS Project Instructions

## Project Overview

This is the **Integrated Academic Affairs Information System (IAAIS)** for Student Records and Reporting at Saint Louis College of Bulanao (SLCB). It is a web-based document management system with an approval workflow pipeline for the Dean of Academic Affairs Office.

**Before writing any code, always read `docs/IAAIS_Thesis_Project_Plan_v4.md` for the full architecture reference.**

---

## Tech Stack

- **Backend:** Laravel 12 (PHP 8.3+)
- **Frontend:** Vue 3 Composition API + Inertia 2 + TypeScript + Tailwind CSS + shadcn-vue
- **Database:** MySQL 8
- **Starter Kit:** Laravel 12 Vue Starter Kit (already scaffolded)
- **Key Packages:**
  - `spatie/laravel-permission` — role & permission management
  - `spatie/laravel-activitylog` — audit trail / activity logging
  - `barryvdh/laravel-dompdf` — PDF generation for reports
  - `maatwebsite/laravel-excel` — Excel export for reports
  - `spatie/laravel-medialibrary` — file uploads with versioning

---

## User Roles (Exactly 4 — No More, No Less)

| Role | Access Scope |
|---|---|
| **ACTIS/Admin** | Manages user accounts AND all system reference data (departments, programs, academic periods, document categories). Cannot see documents, workflows, reports, or any academic content. Completely walled off from document management. |
| **Dean** | Full authority over all academic workflows. Receives transmitted documents, accepts/returns them. Generates reports. Views audit logs. |
| **Program Chair** | Reviews documents submitted by faculty in their program. Approves or returns with remarks. Transmits approved documents to Dean. Views program-level documents only. |
| **Faculty** | Submits documents (grade reports, CHED compliance, syllabi, etc.) to their Program Chair. Can only see their own submitted documents. |

---

## Core Architecture Rules

### Document Approval Workflow (The Heart of the System)

Every document flows through this pipeline:

```
Faculty → Submit → Program Chair (approve/return) → Transmit → Dean (accept/return)
```

**Document statuses (use exactly these values):**
- `draft` — saved but not submitted, only visible to uploader
- `submitted` — sent to Program Chair for review
- `returned_by_chair` — Program Chair returned with remarks
- `approved_by_chair` — Program Chair approved, ready to transmit
- `transmitted` — Program Chair forwarded to Dean
- `returned_by_dean` — Dean returned with remarks
- `accepted` — Dean accepted, document is finalized and archived

Every status change MUST create a row in the `document_workflows` table with: document_id, from_status, to_status, action, acted_by (user_id), remarks, and created_at.

### Code Architecture Rules

1. **Controllers must be thin.** Business logic goes in the `app/Services/` layer.
2. **Use Laravel Policies** (`app/Policies/`) for all authorization — never check roles directly in controllers.
3. **Use Inertia.js** for all page rendering. No separate `api.php` routes. Everything goes through `routes/web.php`.
4. **Use Form Request classes** (`app/Http/Requests/`) for all validation — never validate in controllers.
5. **Use the `RoleMiddleware`** to protect route groups (admin routes, dean routes, etc.).
6. **Models must define relationships.** Every foreign key must have a corresponding Eloquent relationship.
7. **Soft delete users** — never hard delete. Use `is_active` boolean column.
8. **Activity logging** — use Spatie Activitylog on all models that need audit trails (documents, document_workflows, users).

### Frontend Rules

1. **Vue pages** live in `resources/js/pages/` organized by module (Admin/, Documents/, Dashboard/, Reports/).
2. **Reusable components** live in `resources/js/components/` (DataTable, FileUploader, StatusBadge, WorkflowTimeline, SearchFilter, NotificationBell).
3. **Two layouts:**
   - `AdminLayout.vue` — for ACTIS/Admin pages (user management, departments, programs, academic periods)
   - `AcademicLayout.vue` — for Dean, Program Chair, Faculty pages
4. Use **shadcn-vue** components wherever possible (tables, buttons, dialogs, forms, badges, cards).
5. Use **Tailwind CSS** for all styling — no custom CSS files.
6. All forms use **Inertia's `useForm`** composable for submissions.
7. **The root `/` route renders the login form directly on `Welcome.vue`.** The welcome page uses `GuestLayout.vue` and displays the institution branding alongside the login card — no separate navigation to a standalone login page is needed from the home screen.
8. **All internal navigation MUST use Inertia's `<Link>` component — never native `<a href>` tags.** Using `<a>` causes a full page reload and breaks SPA behavior. When using shadcn-vue `<Button as-child>`, wrap a `<Link>` inside it (not `<a>`). Applies to every button, breadcrumb, and navigation link within the app.
   ```html
   <!-- WRONG — causes full page reload -->
   <Button as-child><a :href="url">Label</a></Button>
   <!-- CORRECT — Inertia SPA navigation -->
   <Button as-child><Link :href="url">Label</Link></Button>
   ```

---

## Database Schema

### users
- id, name, email, password, role (enum: admin/dean/program_chair/faculty), program_id (nullable — admin and dean have no program), is_active (boolean, default true), created_at, updated_at

### departments
- id, name, code, created_at, updated_at

### programs
- id, name, code, department_id (FK → departments), created_at, updated_at

### academic_periods
- id, school_year (string, e.g. "2025-2026"), semester (enum: 1st/2nd/summer), is_active (boolean), created_at, updated_at

### documents
- id, title, description (text, nullable), category_id (FK → document_categories), program_id (FK → programs), academic_period_id (FK → academic_periods), file_path, file_name, file_size, file_type, uploaded_by (FK → users), status (enum: draft/submitted/returned_by_chair/approved_by_chair/transmitted/returned_by_dean/accepted, default draft), current_handler_id (FK → users, nullable), created_at, updated_at

### document_categories
- id, name, slug (unique), created_at, updated_at
- **Seed with:** grade_report, ched_compliance, syllabus, faculty_load, memorandum, advisory, accomplishment_report, others

### document_versions
- id, document_id (FK → documents), version_number (integer), file_path, file_name, uploaded_by (FK → users), created_at

### document_workflows
- id, document_id (FK → documents), from_status (nullable — null for initial submission), to_status, action (string: submitted/approved/returned/transmitted/accepted), acted_by (FK → users), remarks (text, nullable), created_at

### generated_reports
- id, title, type (string), generated_by (FK → users), parameters (JSON — filters used to generate), file_path, created_at, updated_at

### activity_logs
- Handled by `spatie/laravel-activitylog` — uses its default migration. No custom table needed.

---

## Project File Structure

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── Auth/                          ← handled by starter kit
│   │   ├── Admin/
│   │   │   ├── UserController.php             ← CRUD for user accounts (admin only)
│   │   │   ├── DepartmentController.php       ← CRUD for departments (admin only)
│   │   │   ├── ProgramController.php          ← CRUD for programs (admin only)
│   │   │   ├── AcademicPeriodController.php   ← CRUD for academic periods (admin only)
│   │   │   └── DocumentCategoryController.php ← CRUD for document categories (admin only)
│   │   ├── DocumentController.php         ← upload, view, search, download documents
│   │   ├── DocumentWorkflowController.php ← submit, approve, return, transmit, accept actions
│   │   ├── ReportController.php           ← generate and export reports (dean only)
│   │   └── DashboardController.php        ← role-specific dashboard data
│   ├── Middleware/
│   │   └── RoleMiddleware.php             ← checks user role against allowed roles
│   └── Requests/
│       ├── StoreUserRequest.php
│       ├── UpdateUserRequest.php
│       ├── StoreDocumentRequest.php
│       ├── UpdateDocumentRequest.php
│       └── WorkflowActionRequest.php
├── Models/
│   ├── User.php
│   ├── Department.php
│   ├── Program.php
│   ├── AcademicPeriod.php
│   ├── Document.php
│   ├── DocumentCategory.php
│   ├── DocumentVersion.php
│   ├── DocumentWorkflow.php
│   └── GeneratedReport.php
├── Policies/
│   ├── UserPolicy.php
│   ├── DocumentPolicy.php
│   └── ReportPolicy.php
├── Services/
│   ├── DocumentWorkflowService.php        ← all workflow state transitions and validation
│   └── ReportService.php                  ← report generation queries and export logic
└── Exports/
    └── DocumentReportExport.php           ← maatwebsite/excel export class

resources/js/
├── layouts/
│   ├── AdminLayout.vue
│   ├── AcademicLayout.vue
│   └── GuestLayout.vue
├── pages/
│   ├── Admin/
│   │   ├── Users/
│   │   │   ├── Index.vue                  ← user list with filters
│   │   │   ├── Create.vue                 ← create user form
│   │   │   └── Edit.vue                   ← edit user form
│   │   ├── Departments/
│   │   │   ├── Index.vue                  ← department list with search; code, name, programs count
│   │   │   └── CreateEdit.vue             ← shared create/edit form (name, code)
│   │   ├── Programs/
│   │   │   ├── Index.vue                  ← program list with department filter; code, name, dept, users count
│   │   │   └── CreateEdit.vue             ← shared create/edit form (name, code, department dropdown)
│   │   ├── AcademicPeriods/
│   │   │   ├── Index.vue                  ← list; school year, semester, active badge, doc count; toggle active
│   │   │   └── CreateEdit.vue             ← shared form (school_year, semester, is_active)
│   │   ├── DocumentCategories/
│   │   │   ├── Index.vue                  ← list with search; name, slug, documents count, actions
│   │   │   └── CreateEdit.vue             ← shared form (name, slug auto-generated from name)
│   │   └── Dashboard.vue                  ← admin dashboard (user stats + reference data counts)
│   ├── Dashboard/
│   │   ├── DeanDashboard.vue              ← pending docs, compliance stats, activity
│   │   ├── ChairDashboard.vue             ← pending reviews, department stats
│   │   └── FacultyDashboard.vue           ← my submissions, statuses
│   ├── Documents/
│   │   ├── Index.vue                      ← document list with search/filter
│   │   ├── Show.vue                       ← document detail + workflow timeline
│   │   ├── Upload.vue                     ← upload form: one document + multiple file attachment rows (Add Another File / remove ×)
│   │   └── Review.vue                     ← approve/return/transmit/accept interface
│   └── Reports/
│       ├── Index.vue                      ← report archive list
│       └── Generate.vue                   ← report configuration and generation
└── components/
    ├── DataTable.vue                      ← reusable sortable/filterable table
    ├── FileUploader.vue                   ← single-file drag-and-drop picker (PDF/DOCX/JPG/PNG, max 10 MB); used multiple times on Upload page (once per attachment row)
    ├── StatusBadge.vue                    ← colored badge for document status
    ├── WorkflowTimeline.vue               ← vertical timeline of status changes
    ├── SearchFilter.vue                   ← search bar + dropdown filters
    └── NotificationBell.vue               ← in-app notification dropdown
```

---

## Route Structure (routes/web.php)

```
// Root — renders login card on welcome page
Route::inertia('/', 'Welcome')->name('home');

// Auth routes — handled by starter kit

// Admin routes (ACTIS/Admin only)
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');
    Route::resource('users', UserController::class);
    Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
    Route::resource('departments', DepartmentController::class)->except(['show']);
    Route::resource('programs', ProgramController::class)->except(['show']);
    Route::resource('academic-periods', AcademicPeriodController::class)->except(['show']);
    Route::patch('/academic-periods/{period}/toggle-active', [AcademicPeriodController::class, 'toggleActive'])->name('academic-periods.toggle-active');
    Route::resource('document-categories', DocumentCategoryController::class)->except(['show']);
});

// Academic routes (Dean, Program Chair, Faculty)
Route::middleware(['auth', 'role:dean,program_chair,faculty'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::resource('documents', DocumentController::class);
    Route::post('/documents/{document}/workflow', [DocumentWorkflowController::class, 'action']);
});

// Dean-only routes
Route::middleware(['auth', 'role:dean'])->group(function () {
    Route::resource('reports', ReportController::class)->only(['index', 'create', 'store', 'show']);
    Route::get('/reports/{report}/download', [ReportController::class, 'download']);
    Route::get('/activity-logs', [ActivityLogController::class, 'index']);
});
```

---

## Seeder Data

### Roles (seed via Spatie Permission)
- `admin`, `dean`, `program_chair`, `faculty`

### Default Admin Account
- Name: ACTIS Admin
- Email: admin@slcb.edu.ph
- Password: password (for development only)
- Role: admin

### Default Dean Account
- Name: Dean of Academic Affairs
- Email: dean@slcb.edu.ph
- Password: password (for development only)
- Role: dean

### Departments (seed these)
- CAS — College of Arts and Sciences

### Programs (seed these, all under CAS)
- Bachelor of Science in Information Technology (BSIT)
- Bachelor of Science in Business Administration (BSBA)
- Bachelor of Science in Education (BSED)
- Bachelor of Science in Criminology (BSCRIM)

### Document Categories (seed these)
- Grade Report (slug: grade_report)
- CHED Compliance Report (slug: ched_compliance)
- Syllabus (slug: syllabus)
- Faculty Load (slug: faculty_load)
- Memorandum (slug: memorandum)
- Advisory (slug: advisory)
- Accomplishment Report (slug: accomplishment_report)
- Others (slug: others)

### Academic Periods (seed these)
- 2024-2025, 1st Semester (is_active: false)
- 2024-2025, 2nd Semester (is_active: false)
- 2025-2026, 1st Semester (is_active: true)

---

## Implementation Prompts (Follow This Order)

### Phase 1: Foundation (Week 1-2)

**Prompt 1.1 — Install packages:**
```
Install the following composer packages: spatie/laravel-permission, spatie/laravel-activitylog, barryvdh/laravel-dompdf, maatwebsite/laravel-excel. Publish their configs and migrations. Do not install spatie/laravel-medialibrary yet — we will handle file uploads manually with Laravel's Storage facade for simplicity.
```

**Prompt 1.2 — Create migrations:**
```
Read the Database Schema section in CLAUDE.md. Create all migrations in this order: departments, programs (FK → departments), academic_periods, document_categories, update users table (add role enum and program_id and is_active columns), documents (uses program_id FK → programs), document_versions, document_workflows, generated_reports. Use the exact column names, types, and constraints specified in CLAUDE.md. Add proper foreign key constraints with cascading deletes where appropriate (document_versions and document_workflows cascade on document delete). Add indexes on documents.status, documents.uploaded_by, documents.program_id, and documents.academic_period_id.
```

**Prompt 1.3 — Create models with relationships:**
```
Create all Eloquent models listed in CLAUDE.md under the Models section: User, Department, Program, AcademicPeriod, Document, DocumentCategory, DocumentVersion, DocumentWorkflow, GeneratedReport. Define all relationships: Department hasMany Programs, Program belongsTo Department, Program hasMany Users, Program hasMany Documents, User belongsTo Program, User hasManyThrough Department via Program (or accessor), User hasMany Documents (as uploader), Document belongsTo Program/User/AcademicPeriod/DocumentCategory, Document hasMany DocumentVersions/DocumentWorkflows. Add proper fillable arrays, casts (JSON for generated_reports.parameters, enum casts for status fields), and any accessors needed. Enable Spatie Activitylog trait on Document and User models.
```

**Prompt 1.4 — Create seeders:**
```
Create a DatabaseSeeder that seeds in this order: (1) Spatie permissions and roles — admin, dean, program_chair, faculty, (2) Departments — CAS (College of Arts and Sciences), (3) Programs — BSIT, BSBA, BSED, BSCRIM (all under CAS), (4) Document categories — all 8 listed in CLAUDE.md, (5) Academic periods — 2024-2025 semesters and 2025-2026 1st sem as active, (6) Default users — admin@slcb.edu.ph with admin role (program_id: null), dean@slcb.edu.ph with dean role (program_id: null), and 4 sample program chairs (one per program) and 8 sample faculty members (2 per program) assigned to their respective programs. Use the exact seeder data from CLAUDE.md.
```

**Prompt 1.5 — Create RoleMiddleware and route structure:**
```
Create a RoleMiddleware at app/Http/Middleware/RoleMiddleware.php that checks if the authenticated user's role is in the allowed roles passed as middleware parameter. Register it in bootstrap/app.php. Then set up the route structure in routes/web.php exactly as defined in the Route Structure section of CLAUDE.md. Create placeholder controllers that return empty Inertia pages for now — we will implement them in later phases. Make sure login redirects admin role to /admin/dashboard and all other roles to /dashboard.
```

**Prompt 1.6 — Create layouts and Welcome page:**
```
Create two layouts: AdminLayout.vue for the ACTIS/Admin section and AcademicLayout.vue for Dean/Program Chair/Faculty. Both should use shadcn-vue components. AdminLayout should have a sidebar with: Dashboard, User Management, Departments, Programs, Academic Periods, Document Categories (each with its own icon). AcademicLayout should have a sidebar with navigation items that change based on the user's role: Dean sees Dashboard, Documents, Reports, Activity Logs. Program Chair sees Dashboard, Documents (with a badge showing pending review count). Faculty sees Dashboard, My Documents. Both layouts should display the logged-in user's name and role in the header with a dropdown for profile and logout.

Also update Welcome.vue (the root `/` page): replace the default Laravel welcome page with a branded login page using GuestLayout.vue. Display the institution name "Saint Louis College of Bulanao" and system name "IAAIS — Integrated Academic Affairs Information System" on the left (or top on mobile), and the login form card on the right (or below on mobile). Re-use the same Inertia login form logic (email, password, remember me, submit) — do not create a separate login page or require a link to navigate to login. The root page IS the login page.
```

### Phase 2: User Account Management — Admin Module (Week 2)

**Prompt 2.1 — Admin User CRUD:**
```
Implement the full Admin/UserController with CRUD operations. Create StoreUserRequest and UpdateUserRequest form request classes with proper validation (email unique, role must be one of the 4 roles, program_id required for program_chair and faculty roles — not required for admin or dean). Create the Vue pages: Admin/Users/Index.vue (data table with columns: name, email, role, program, status — with filter by role and program and search by name/email), Admin/Users/Create.vue (form with name, email, password, role dropdown, program dropdown — program hidden when admin or dean role is selected), Admin/Users/Edit.vue (same form, pre-populated, plus a toggle for is_active to deactivate/reactivate). Use the DataTable component. Include a password reset action that generates a temporary password. All actions should log activity via Spatie Activitylog.
```

**Prompt 2.2 — Admin Dashboard:**
```
Implement the Admin/Dashboard.vue page. Show: total users count, users by role (4 cards), active vs inactive users count, total departments count, total programs count, active academic period label, and a recent activity table showing the last 10 user/reference-data account actions (created, updated, deactivated). Use shadcn-vue Card and Table components. The DashboardController@admin method should pass this data via Inertia.
```

**Prompt 2.3 — Admin Reference Data CRUD:**
```
Implement CRUD for the three reference data entities managed by Admin:

(A) Admin/DepartmentController (app/Http/Controllers/Admin/DepartmentController.php):
- index() — paginated list with search by name/code. Eager-load programs count. Pass to Admin/Departments/Index.vue showing columns: code, name, programs count, actions.
- create() — return Admin/Departments/CreateEdit.vue (mode='create') with empty form.
- store() — validate: name required string max:255, code required string max:20 unique:departments. Create department. Log activity. Redirect to index with success flash.
- edit($department) — return CreateEdit.vue (mode='edit') with pre-populated department.
- update() — same validation (ignore self on code unique check). Update. Log activity. Redirect.
- destroy() — if department has programs, return back with error flash ("Cannot delete a department that has programs assigned."). Otherwise delete. Log activity. Redirect.

(B) Admin/ProgramController (app/Http/Controllers/Admin/ProgramController.php):
- index() — paginated list with filter by department_id. Eager-load department, users count. Pass departments dropdown for filter. Admin/Programs/Index.vue columns: code, name, department, users count, actions.
- create() — return Admin/Programs/CreateEdit.vue with departments dropdown.
- store() — validate: name required string max:255, code required string max:20 unique:programs, department_id required exists:departments,id. Create. Log activity. Redirect.
- edit()/update() — same pattern; unique ignores self.
- destroy() — if program has users or documents, return error flash ("Cannot delete a program with assigned users or documents."). Otherwise delete. Log activity.

(C) Admin/AcademicPeriodController (app/Http/Controllers/Admin/AcademicPeriodController.php):
- index() — list all periods ordered by school_year desc, semester. Eager-load documents count. Admin/AcademicPeriods/Index.vue columns: school year, semester, active badge, document count, actions.
- create() — return Admin/AcademicPeriods/CreateEdit.vue with empty form.
- store() — validate: school_year required string regex:/^\d{4}-\d{4}$/, semester required in:1st,2nd,summer, is_active boolean. If is_active=true, set all other periods is_active=false first. Create. Log activity. Redirect.
- edit()/update() — same validation; same is_active logic on update.
- toggleActive() — PATCH: set the target period is_active=true and all others is_active=false. Log activity. Return back with success flash.
- destroy() — if period has documents, return error flash ("Cannot delete an academic period that has documents."). Otherwise delete. Log activity.

All three controllers: thin (no business logic beyond the toggle), use DataTable.vue, follow UserController pattern for flash messages and activity logging.

(D) Admin/DocumentCategoryController (app/Http/Controllers/Admin/DocumentCategoryController.php):
- index() — paginated list with search by name. Eager-load documents count. Pass to Admin/DocumentCategories/Index.vue. Columns: name, slug, documents count, actions.
- create() — return Admin/DocumentCategories/CreateEdit.vue (mode='create') with empty form.
- store() — validate: name required string max:255 unique:document_categories,name. Auto-generate slug from name using Str::slug(). Create. Log activity. Redirect to index with success flash.
- edit($category) — return CreateEdit.vue (mode='edit') with pre-populated category.
- update() — same validation ignoring self on name/slug unique check. Update. Log activity. Redirect.
- destroy() — if category has any documents, return back with error flash ("Cannot delete a category that has documents assigned."). Otherwise delete. Log activity. Redirect to index.

Note: After implementing, run `php artisan wayfinder:generate` to regenerate Wayfinder route helpers so the admin.documentCategories.* routes become available in Vue.
```

### Phase 3: Document Management (Week 3-5)

**Prompt 3.1 — Document upload (single document, multiple file attachments):**
```
Implement document upload functionality. Create the Documents/Upload.vue page where faculty submit ONE document with ONE or MORE file attachments in a single session.

The page layout:
- Document metadata section: Title (required), Description (optional textarea), Category dropdown (required), Academic Period selector (required — defaults to the active period)
- File Attachments section: a dynamic list of FileUploader rows. Each row has a remove button (×). An "Add Another File" button appends a new blank row. Minimum 1 file row always present.
- A single "Upload Document" submit button.

Create the FileUploader.vue component with drag-and-drop support, file type validation, file size display, and upload progress indicator. It handles one file at a time (File | null); the Upload page uses it multiple times — once per attachment row.

The DocumentController@store method should:
- Accept: title, description, category_id, academic_period_id, files[] (array of File)
- Wrap all operations in DB::transaction — all succeed or all fail
- Create 1 Document record (status='draft', program_id inferred from auth user, file_path/file_name/file_size/file_type from files[0])
- For each file in files[]: store in storage/app/documents/{program_id}/{year}/, create a DocumentVersion record (version_number = 1, 2, 3...)
- Log activity: "Document '{title}' uploaded with N file(s)"
- Redirect to Documents index with success flash

StoreDocumentRequest should validate:
- title — required, string, max:255
- description — nullable, string, max:2000
- category_id — required, exists:document_categories,id
- academic_period_id — required, exists:academic_periods,id
- files — required, array, min:1
- files.* — required, file, mimes:pdf,docx,jpg,jpeg,png, max:10240
```

**Prompt 3.2 — Document listing and search:**
```
Implement Documents/Index.vue with a searchable, filterable document list. Create the SearchFilter.vue component with: text search (searches title and description), dropdown filters for category, academic period, program (only shown to Dean), and status. The DocumentController@index method should: for Dean — show all documents; for Program Chair — show documents from their program; for Faculty — show only their own documents. Results displayed in the DataTable component with columns: title, category, program, semester, status (using StatusBadge component), uploaded by, date. Create the StatusBadge.vue component that renders colored badges: draft=gray, submitted=blue, returned_by_chair=orange, approved_by_chair=green, transmitted=purple, returned_by_dean=red, accepted=emerald. Add pagination (15 per page). Clicking a row navigates to the document show page.

Each document row passed to Inertia must include a `created_at` field formatted as a human-readable date string (e.g., "Mar 3, 2026") using Carbon's `format('M j, Y')`. Do NOT pass the raw ISO timestamp — format it server-side before passing to Inertia so the Date column always shows a readable value.

All "Upload Document" / navigation buttons on this page must use Inertia's `<Link>` component (not native `<a>` tags) to preserve SPA navigation.
```

**Prompt 3.3 — Document detail page:**
```
Implement Documents/Show.vue — the document detail page. Display: document metadata (title, description, category, academic period, program, uploader, dates), file preview (embedded PDF viewer for PDFs, image display for images, download link for other types), version history (list of all versions with version number, uploader, date, and download link for each), and the workflow timeline. Create the WorkflowTimeline.vue component that displays a vertical timeline of all entries from document_workflows for this document — each entry shows: action icon, actor name, from→to status, remarks (if any), and timestamp. At the bottom of the page, show action buttons based on the current user's role and the document's status (these buttons will be wired up in Phase 4).
```

### Phase 4: Approval Workflow (Week 5-7)

**Prompt 4.1 — DocumentWorkflowService:**
```
Create app/Services/DocumentWorkflowService.php with methods for each workflow action. Each method should: validate the transition is allowed (e.g., only 'submitted' documents can be approved by chair), update the document status, set current_handler_id to the next person who needs to act, create a document_workflows record, and log the activity. Methods: submit(Document, User) — faculty submits draft to program chair; approve(Document, User) — program chair approves submitted document; returnByChair(Document, User, remarks) — program chair returns with remarks; transmit(Document, User) — program chair transmits approved doc to dean; accept(Document, User) — dean accepts transmitted document; returnByDean(Document, User, remarks) — dean returns with remarks. Add a resubmit(Document, User) method for faculty resubmitting after return. Throw exceptions for invalid transitions.
```

**Prompt 4.2 — DocumentWorkflowController and Document Policies:**
```
Create DocumentWorkflowController with a single 'action' method that receives the document and the action type (submit/approve/return/transmit/accept/resubmit) plus optional remarks. It should call the appropriate DocumentWorkflowService method. Create WorkflowActionRequest for validation. Create DocumentPolicy with methods: view, create, update, delete, submit, approve, returnByChair, transmit, accept, returnByDean, resubmit. Authorization logic: Faculty can submit/resubmit their own draft/returned documents. Program Chair can approve/return documents submitted to them from their program. Program Chair can transmit documents they approved. Dean can accept/return transmitted documents. Wire the policy into the controller.
```

**Prompt 4.3 — Review interface and action buttons:**
```
Implement Documents/Review.vue — the review/action interface. This page wraps the Show.vue content but adds the action panel at the bottom. Based on user role and document status, show the appropriate action buttons: Faculty viewing their own draft → "Submit to Program Chair" button. Faculty viewing their own returned document → "Resubmit" button (with option to upload new version first). Program Chair viewing a submitted document → "Approve" and "Return" buttons. Program Chair viewing an approved document → "Transmit to Dean" button. Dean viewing a transmitted document → "Accept" and "Return" buttons. The Return actions should open a modal/dialog requiring remarks (textarea, required). All actions use Inertia form submission. After action, redirect back to document list with a success flash message. Update the Documents/Show.vue to link to Review.vue when actions are available.
```

**Prompt 4.4 — Version upload on resubmission:**
```
When a faculty member resubmits a returned document, allow them to optionally upload a new file version. On the Review page for returned documents, show a file upload zone above the resubmit button. If a new file is uploaded: store it, create a new document_versions record with incremented version_number, update the document's file_path/file_name/file_size to point to the new version. The old version remains accessible in the version history on the Show page.
```

### Phase 5: Reports & Dashboard (Week 8-9)

**Prompt 5.1 — Report generation:**
```
Implement the ReportController and ReportService for Dean-only report generation. Create Reports/Generate.vue with a form: report type dropdown (Document Summary, Submission Compliance, Program Report), academic period filter, semester filter, program filter (optional, for program-specific reports), document category filter (optional). ReportService should query documents table with the selected filters and generate: Document Summary — count of documents by status, category, and program; Submission Compliance — list of faculty per program showing how many documents they have submitted vs expected, with compliance percentage; Program Report — documents by program with status breakdown. Generate reports as both PDF (using DomPDF) and Excel (using Maatwebsite). Save the generated report in generated_reports table with the filters as JSON parameters and the file path. Redirect to the report show page.
```

**Prompt 5.2 — Report archive:**
```
Implement Reports/Index.vue showing a list of all previously generated reports with: title, type, generated by, date, and download buttons (PDF and Excel). Add a delete action for reports. ReportController@show should display the report details and provide download links.
```

**Prompt 5.3 — Role-specific dashboards:**
```
Implement all three academic dashboards. DeanDashboard.vue: cards showing total documents (all/this semester), documents by status (pending acceptance, accepted, returned), submission compliance percentage across all programs, recent workflow activity feed (last 15 actions). Use shadcn-vue cards and a bar chart (use any lightweight chart library compatible with Vue 3) showing documents per program. ChairDashboard.vue: cards showing pending documents to review (count with link to filtered list), documents transmitted (awaiting Dean action), program submission stats for current semester. FacultyDashboard.vue: cards showing my total submissions, my documents by status, most recent document status and action needed. Each dashboard's data should be loaded from DashboardController which queries the relevant data based on the authenticated user's role and program.
```

### Phase 6: Audit Trail (Week 9)

**Prompt 6.1 — Activity log viewer:**
```
Create an ActivityLogController with an index method (Dean only). Create an ActivityLogs/Index.vue page showing a filterable table of all system activity. Columns: timestamp, user, action, description, subject (the affected record with a link). Filters: user dropdown, action type, date range picker, module (documents/users/reports). Use Spatie Activitylog's built-in query methods. Paginate at 25 per page. Add this page to the Dean's sidebar navigation under "Activity Logs".
```

### Phase 7: Polish & Testing (Week 10-12)

**Prompt 7.1 — Notifications:**
```
Implement in-app notifications. Create a notifications table (use Laravel's built-in database notification). Send notifications when: a document is submitted (notify Program Chair), a document is approved/returned by chair (notify Faculty), a document is transmitted (notify Dean), a document is accepted/returned by dean (notify Program Chair). Create the NotificationBell.vue component that shows unread count badge in the header and a dropdown listing recent notifications with mark-as-read functionality. Add notification sending to the DocumentWorkflowService methods.
```

**Prompt 7.2 — Flash messages and error handling:**
```
Add flash message support across the application. After every successful action (create, update, delete, workflow action), set a flash message. Create a FlashMessage.vue component that displays success/error/warning toasts using shadcn-vue's Toast component. Display it in both layouts. Add proper error handling: 403 pages for unauthorized access, 404 pages for missing resources, form validation error display on all forms.
```

**Prompt 7.3 — Final review and cleanup:**
```
Review the entire codebase for: (1) Any controllers with business logic that should be in Services — move it. (2) Any authorization checks that should be in Policies — move them. (3) Any missing activity log entries on important actions. (4) Consistent use of TypeScript types across all Vue components. (5) Proper loading states on all pages and forms. (6) Mobile responsiveness on all pages. Fix any issues found.
```

---

## Common Commands

```bash
# Development
npm run dev                    # Start Vite dev server
php artisan serve              # Start Laravel dev server
composer dev                   # Start all dev services (if configured)

# Database
php artisan migrate            # Run migrations
php artisan migrate:fresh --seed  # Reset and reseed database
php artisan db:seed            # Seed only

# Code generation
php artisan make:model ModelName -m    # Model + migration
php artisan make:controller Name       # Controller
php artisan make:request Name          # Form request
php artisan make:policy Name           # Policy
php artisan make:notification Name     # Notification

# Testing
php artisan test               # Run tests
```

---

## Important Notes

- This is a thesis/capstone project. Code should be clean, well-commented, and follow Laravel conventions.
- The system is evaluated against **ISO/IEC 25010:2023** — prioritize usability, reliability, security, and functional suitability.
- The system uses the **Technology Acceptance Model (TAM)** as its theoretical framework — the UI must be intuitive and demonstrate clear usefulness over manual processes.
- File uploads are stored in `storage/app/documents/` organized by `{program_id}/{academic_year}/`.
- Never hard-delete any record. Use soft deletes or status flags.
- All timestamps should use the Asia/Manila timezone.
