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
| **ACTIS/Admin** | Manages user accounts ONLY. Cannot see documents, workflows, reports, or any academic data. Completely walled off. |
| **Dean** | Full authority over all academic workflows. Receives transmitted documents, accepts/returns them. Generates reports. Views audit logs. Manages academic periods and document categories. |
| **Program Chair** | Reviews documents submitted by faculty in their department. Approves or returns with remarks. Transmits approved documents to Dean. Views department-level documents only. |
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
   - `AdminLayout.vue` — for ACTIS/Admin pages (user management)
   - `AcademicLayout.vue` — for Dean, Program Chair, Faculty pages
4. Use **shadcn-vue** components wherever possible (tables, buttons, dialogs, forms, badges, cards).
5. Use **Tailwind CSS** for all styling — no custom CSS files.
6. All forms use **Inertia's `useForm`** composable for submissions.

---

## Database Schema

### users
- id, name, email, password, role (enum: admin/dean/program_chair/faculty), department_id (nullable — admin has no department), is_active (boolean, default true), created_at, updated_at

### departments
- id, name, code, created_at, updated_at

### academic_periods
- id, school_year (string, e.g. "2025-2026"), semester (enum: 1st/2nd/summer), is_active (boolean), created_at, updated_at

### documents
- id, title, description (text, nullable), category_id (FK → document_categories), department_id (FK → departments), academic_period_id (FK → academic_periods), file_path, file_name, file_size, file_type, uploaded_by (FK → users), status (enum: draft/submitted/returned_by_chair/approved_by_chair/transmitted/returned_by_dean/accepted, default draft), current_handler_id (FK → users, nullable), created_at, updated_at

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
│   │   │   └── UserController.php         ← CRUD for user accounts (admin only)
│   │   ├── DocumentController.php         ← upload, view, search, download documents
│   │   ├── DocumentWorkflowController.php ← submit, approve, return, transmit, accept actions
│   │   ├── ReportController.php           ← generate and export reports (dean only)
│   │   ├── DashboardController.php        ← role-specific dashboard data
│   │   ├── AcademicPeriodController.php   ← manage school years/semesters (dean only)
│   │   └── DocumentCategoryController.php ← manage document types (dean only)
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
│   │   └── Dashboard.vue                  ← admin dashboard (user stats)
│   ├── Dashboard/
│   │   ├── DeanDashboard.vue              ← pending docs, compliance stats, activity
│   │   ├── ChairDashboard.vue             ← pending reviews, department stats
│   │   └── FacultyDashboard.vue           ← my submissions, statuses
│   ├── Documents/
│   │   ├── Index.vue                      ← document list with search/filter
│   │   ├── Show.vue                       ← document detail + workflow timeline
│   │   ├── Upload.vue                     ← upload form with drag-and-drop
│   │   └── Review.vue                     ← approve/return/transmit/accept interface
│   └── Reports/
│       ├── Index.vue                      ← report archive list
│       └── Generate.vue                   ← report configuration and generation
└── components/
    ├── DataTable.vue                      ← reusable sortable/filterable table
    ├── FileUploader.vue                   ← drag-and-drop file upload
    ├── StatusBadge.vue                    ← colored badge for document status
    ├── WorkflowTimeline.vue               ← vertical timeline of status changes
    ├── SearchFilter.vue                   ← search bar + dropdown filters
    └── NotificationBell.vue               ← in-app notification dropdown
```

---

## Route Structure (routes/web.php)

```
// Auth routes — handled by starter kit

// Admin routes (ACTIS/Admin only)
Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'admin']);
    Route::resource('users', UserController::class);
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
    Route::resource('academic-periods', AcademicPeriodController::class);
    Route::resource('document-categories', DocumentCategoryController::class);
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
- BSIT — Bachelor of Science in Information Technology
- BSBA — Bachelor of Science in Business Administration
- BSED — Bachelor of Science in Education
- BSCRIM — Bachelor of Science in Criminology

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
Read the Database Schema section in CLAUDE.md. Create all migrations in this order: departments, academic_periods, document_categories, update users table (add role enum and department_id and is_active columns), documents, document_versions, document_workflows, generated_reports. Use the exact column names, types, and constraints specified in CLAUDE.md. Add proper foreign key constraints with cascading deletes where appropriate (document_versions and document_workflows cascade on document delete). Add indexes on documents.status, documents.uploaded_by, documents.department_id, and documents.academic_period_id.
```

**Prompt 1.3 — Create models with relationships:**
```
Create all Eloquent models listed in CLAUDE.md under the Models section: User, Department, AcademicPeriod, Document, DocumentCategory, DocumentVersion, DocumentWorkflow, GeneratedReport. Define all relationships: User belongsTo Department, User hasMany Documents (as uploader), Department hasMany Users, Document belongsTo User/Department/AcademicPeriod/DocumentCategory, Document hasMany DocumentVersions/DocumentWorkflows, etc. Add proper fillable arrays, casts (JSON for generated_reports.parameters, enum casts for status fields), and any accessors needed. Enable Spatie Activitylog trait on Document and User models.
```

**Prompt 1.4 — Create seeders:**
```
Create a DatabaseSeeder that seeds: (1) Spatie permissions and roles — admin, dean, program_chair, faculty, (2) Departments — BSIT, BSBA, BSED, BSCRIM, (3) Document categories — all 8 listed in CLAUDE.md, (4) Academic periods — 2024-2025 semesters and 2025-2026 1st sem as active, (5) Default users — admin@slcb.edu.ph with admin role, dean@slcb.edu.ph with dean role, and 2 sample program chairs and 4 sample faculty members assigned to departments. Use the exact seeder data from CLAUDE.md.
```

**Prompt 1.5 — Create RoleMiddleware and route structure:**
```
Create a RoleMiddleware at app/Http/Middleware/RoleMiddleware.php that checks if the authenticated user's role is in the allowed roles passed as middleware parameter. Register it in bootstrap/app.php. Then set up the route structure in routes/web.php exactly as defined in the Route Structure section of CLAUDE.md. Create placeholder controllers that return empty Inertia pages for now — we will implement them in later phases. Make sure login redirects admin role to /admin/dashboard and all other roles to /dashboard.
```

**Prompt 1.6 — Create layouts:**
```
Create two layouts: AdminLayout.vue for the ACTIS/Admin section and AcademicLayout.vue for Dean/Program Chair/Faculty. Both should use shadcn-vue components. AdminLayout should have a sidebar with: Dashboard and User Management links only. AcademicLayout should have a sidebar with navigation items that change based on the user's role: Dean sees Dashboard, Documents, Reports, Activity Logs. Program Chair sees Dashboard, Documents (with a badge showing pending review count). Faculty sees Dashboard, My Documents. Both layouts should display the logged-in user's name and role in the header with a dropdown for profile and logout.
```

### Phase 2: User Account Management — Admin Module (Week 2)

**Prompt 2.1 — Admin User CRUD:**
```
Implement the full Admin/UserController with CRUD operations. Create StoreUserRequest and UpdateUserRequest form request classes with proper validation (email unique, role must be one of the 4 roles, department required for non-admin roles). Create the Vue pages: Admin/Users/Index.vue (data table with columns: name, email, role, department, status — with filter by role and department and search by name/email), Admin/Users/Create.vue (form with name, email, password, role dropdown, department dropdown — department hidden when admin role selected), Admin/Users/Edit.vue (same form, pre-populated, plus a toggle for is_active to deactivate/reactivate). Use the DataTable component. Include a password reset action that generates a temporary password. All actions should log activity via Spatie Activitylog.
```

**Prompt 2.2 — Admin Dashboard:**
```
Implement the Admin/Dashboard.vue page. Show: total users count, users by role (4 cards), active vs inactive users count, and a recent activity table showing the last 10 user account actions (created, updated, deactivated). Use shadcn-vue Card and Table components. The DashboardController@admin method should pass this data via Inertia.
```

### Phase 3: Document Management (Week 3-5)

**Prompt 3.1 — Document upload:**
```
Implement document upload functionality. Create the Documents/Upload.vue page with a form containing: title (required), description (optional textarea), document category (dropdown from document_categories), academic period (dropdown from academic_periods, default to active period), file upload (drag-and-drop zone using the FileUploader component — accepts PDF, DOCX, JPG, PNG, max 10MB). Create the FileUploader.vue component with drag-and-drop support, file type validation, file size display, and upload progress indicator. The DocumentController@store method should: store the file in storage/app/documents/{department_id}/{year}/, create the document record with status 'draft', create an initial document_version record (version 1), and log the activity. After upload, redirect to the document show page.
```

**Prompt 3.2 — Document listing and search:**
```
Implement Documents/Index.vue with a searchable, filterable document list. Create the SearchFilter.vue component with: text search (searches title and description), dropdown filters for category, academic period, department (only shown to Dean), and status. The DocumentController@index method should: for Dean — show all documents; for Program Chair — show documents from their department + documents submitted to them; for Faculty — show only their own documents. Results displayed in the DataTable component with columns: title, category, department, semester, status (using StatusBadge component), uploaded by, date. Create the StatusBadge.vue component that renders colored badges: draft=gray, submitted=blue, returned_by_chair=orange, approved_by_chair=green, transmitted=purple, returned_by_dean=red, accepted=emerald. Add pagination (15 per page). Clicking a row navigates to the document show page.
```

**Prompt 3.3 — Document detail page:**
```
Implement Documents/Show.vue — the document detail page. Display: document metadata (title, description, category, academic period, department, uploader, dates), file preview (embedded PDF viewer for PDFs, image display for images, download link for other types), version history (list of all versions with version number, uploader, date, and download link for each), and the workflow timeline. Create the WorkflowTimeline.vue component that displays a vertical timeline of all entries from document_workflows for this document — each entry shows: action icon, actor name, from→to status, remarks (if any), and timestamp. At the bottom of the page, show action buttons based on the current user's role and the document's status (these buttons will be wired up in Phase 4).
```

### Phase 4: Approval Workflow (Week 5-7)

**Prompt 4.1 — DocumentWorkflowService:**
```
Create app/Services/DocumentWorkflowService.php with methods for each workflow action. Each method should: validate the transition is allowed (e.g., only 'submitted' documents can be approved by chair), update the document status, set current_handler_id to the next person who needs to act, create a document_workflows record, and log the activity. Methods: submit(Document, User) — faculty submits draft to program chair; approve(Document, User) — program chair approves submitted document; returnByChair(Document, User, remarks) — program chair returns with remarks; transmit(Document, User) — program chair transmits approved doc to dean; accept(Document, User) — dean accepts transmitted document; returnByDean(Document, User, remarks) — dean returns with remarks. Add a resubmit(Document, User) method for faculty resubmitting after return. Throw exceptions for invalid transitions.
```

**Prompt 4.2 — DocumentWorkflowController and Document Policies:**
```
Create DocumentWorkflowController with a single 'action' method that receives the document and the action type (submit/approve/return/transmit/accept/resubmit) plus optional remarks. It should call the appropriate DocumentWorkflowService method. Create WorkflowActionRequest for validation. Create DocumentPolicy with methods: view, create, update, delete, submit, approve, returnByChair, transmit, accept, returnByDean, resubmit. Authorization logic: Faculty can submit/resubmit their own draft/returned documents. Program Chair can approve/return documents submitted to them from their department. Program Chair can transmit documents they approved. Dean can accept/return transmitted documents. Wire the policy into the controller.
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
Implement the ReportController and ReportService for Dean-only report generation. Create Reports/Generate.vue with a form: report type dropdown (Document Summary, Submission Compliance, Department Report), academic period filter, semester filter, department filter (optional, for department-specific reports), document category filter (optional). ReportService should query documents table with the selected filters and generate: Document Summary — count of documents by status, category, and department; Submission Compliance — list of faculty per department showing how many documents they have submitted vs expected, with compliance percentage; Department Report — documents by department with status breakdown. Generate reports as both PDF (using DomPDF) and Excel (using Maatwebsite). Save the generated report in generated_reports table with the filters as JSON parameters and the file path. Redirect to the report show page.
```

**Prompt 5.2 — Report archive:**
```
Implement Reports/Index.vue showing a list of all previously generated reports with: title, type, generated by, date, and download buttons (PDF and Excel). Add a delete action for reports. ReportController@show should display the report details and provide download links.
```

**Prompt 5.3 — Role-specific dashboards:**
```
Implement all three academic dashboards. DeanDashboard.vue: cards showing total documents (all/this semester), documents by status (pending acceptance, accepted, returned), submission compliance percentage across all departments, recent workflow activity feed (last 15 actions). Use shadcn-vue cards and a bar chart (use any lightweight chart library compatible with Vue 3) showing documents per department. ChairDashboard.vue: cards showing pending documents to review (count with link to filtered list), documents transmitted (awaiting Dean action), department submission stats for current semester. FacultyDashboard.vue: cards showing my total submissions, my documents by status, most recent document status and action needed. Each dashboard's data should be loaded from DashboardController which queries the relevant data based on the authenticated user's role and department.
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
- File uploads are stored in `storage/app/documents/` organized by `{department_id}/{academic_year}/`.
- Never hard-delete any record. Use soft deletes or status flags.
- All timestamps should use the Asia/Manila timezone.
