# IAAIS Thesis Project Plan (v4)
## Integrated Academic Affairs Information System for Student Records and Reporting at SLCB
**Tech Stack:** Laravel 11 + Vue 3 (Inertia.js) + MySQL  
**SDLC:** V-Model  
**Evaluation:** ISO/IEC 25010:2023  

---

## 1. System Architecture Overview

```
┌──────────────────────────────────────────────────────────┐
│                      CLIENT (Browser)                    │
│  ┌────────────────────────────────────────────────────┐  │
│  │              Vue 3 SPA (Inertia.js)                │  │
│  │  ┌──────────┐ ┌──────────┐ ┌────────────────────┐ │  │
│  │  │ Layouts  │ │  Pages   │ │  Reusable Comps    │ │  │
│  │  └──────────┘ └──────────┘ └────────────────────┘ │  │
│  └────────────────────────────────────────────────────┘  │
│                          ▼                               │
│                    Inertia.js Bridge                     │
└──────────────────────────┬───────────────────────────────┘
                           │  HTTP (JSON via Inertia Protocol)
┌──────────────────────────▼───────────────────────────────┐
│                   SERVER (Laravel 11)                     │
│                                                          │
│  ┌─────────────┐  ┌──────────────┐  ┌────────────────┐  │
│  │  Middleware  │  │  Controllers │  │   Form         │  │
│  │  - Auth     │  │  (per module)│  │   Requests     │  │
│  │  - RBAC     │  │              │  │   (validation) │  │
│  │  - Audit    │  └──────┬───────┘  └────────────────┘  │
│  └─────────────┘         │                               │
│                   ┌──────▼───────┐                        │
│                   │   Services   │  (Business Logic)      │
│                   └──────┬───────┘                        │
│                   ┌──────▼───────┐                        │
│                   │   Models /   │  (Eloquent ORM)        │
│                   │   Policies   │                        │
│                   └──────┬───────┘                        │
│                          │                               │
│  ┌───────────┐    ┌──────▼───────┐    ┌───────────────┐  │
│  │  Storage  │    │    MySQL     │    │  Queue Jobs   │  │
│  │  (files)  │    │   Database   │    │  (reports)    │  │
│  └───────────┘    └──────────────┘    └───────────────┘  │
└──────────────────────────────────────────────────────────┘
```

### Why This Stack

| Choice | Rationale for Thesis |
|---|---|
| **Laravel 11** | Industry-standard PHP framework; built-in auth, RBAC (via Policies/Gates), file storage, queues — reduces boilerplate so you can focus on domain logic |
| **Vue 3 + Inertia.js** | Gives SPA-like experience without building a separate API; pages are Vue components served by Laravel controllers — ideal for a monolith thesis project |
| **MySQL 8** | Mature RDBMS that maps directly to your current MariaDB familiarity; full-text search for documents |
| **Laravel Breeze (Vue + Inertia)** | Starter kit that scaffolds auth, layouts, and Inertia config out of the box |

---

## 2. User Roles & Permissions Matrix

### Roles

| Role | Description |
|---|---|
| **ACTIS/Admin** | System administrator — manages user accounts and all system reference data (departments, programs, academic periods, document categories); no access to academic documents or workflows |
| **Dean** | Head of Academic Affairs — full authority over all academic workflows: receives transmitted documents, generates reports, views audit logs |
| **Program Chair** | Program head — reviews and approves documents submitted by faculty in their program, then transmits to Dean |
| **Faculty** | Instructor — submits documents (grade reports, CHED compliance docs, syllabi, etc.) to their Program Chair |

### Permissions Matrix

| Capability | ACTIS/Admin | Dean | Program Chair | Faculty |
|---|:---:|:---:|:---:|:---:|
| **User Management** | | | | |
| Create / edit / deactivate users | ✅ | — | — | — |
| Assign roles & programs | ✅ | — | — | — |
| Reset user passwords | ✅ | — | — | — |
| Manage departments / programs / academic periods | ✅ | — | — | — |
| Manage document categories | ✅ | — | — | — |
| **Document Management** | | | | |
| Upload & submit documents | — | ✅ | ✅ | ✅ |
| View all documents (system-wide) | — | ✅ | — | — |
| View program documents | — | ✅ | ✅ | — |
| View own submitted documents | — | ✅ | ✅ | ✅ |
| Search & filter documents | — | ✅ (all) | ✅ (prog.) | ✅ (own) |
| **Approval Workflow** | | | | |
| Submit docs to Program Chair | — | — | — | ✅ |
| Approve / return faculty submissions | — | — | ✅ | — |
| Transmit approved docs to Dean | — | — | ✅ | — |
| Receive & accept transmitted docs | — | ✅ | — | — |
| **Reports & Logs** | | | | |
| Generate summary reports | — | ✅ | — | — |
| Export reports (PDF/Excel) | — | ✅ | — | — |
| View audit / activity logs | — | ✅ | — | — |
| **Dashboard** | | | | |
| System admin dashboard | ✅ | — | — | — |
| Academic affairs dashboard | — | ✅ | — | — |
| Program dashboard | — | — | ✅ | — |
| Personal dashboard | — | — | — | ✅ |

---

## 3. Core Modules

### Module 1: System Administration (ACTIS/Admin)

**Purpose:** Dedicated admin module for managing system users and all system reference data — completely separated from academic workflows.

**Key Features:**

*User Management:*
- Create new user accounts (name, email, role, program assignment)
- Edit user profiles and reassign roles/programs
- Deactivate/reactivate accounts (soft delete — never hard delete for audit integrity)
- Reset passwords on behalf of users
- View list of all users with filter by role, program, and status

*Reference Data Management:*
- **Departments CRUD** — create, edit, delete departments (e.g., CAS); cannot delete if programs exist
- **Programs CRUD** — create, edit, delete programs with department assignment; cannot delete if users/documents exist
- **Academic Periods CRUD** — create, edit, delete school year/semester periods; mark one period active at a time; cannot delete if documents exist; quick toggle-active action
- **Document Categories CRUD** — create, edit, delete document categories (e.g., Grade Report, Syllabus, CHED Compliance); auto-generate slug from name; cannot delete if documents are assigned to that category

*Admin Dashboard:*
- User counts by role, active/inactive counts
- Department count, program count, current active academic period label
- Recent activity feed (last 10 admin actions)

**Access:** ACTIS/Admin role only. Admin cannot see documents, workflows, or any academic data.

**AdminLayout sidebar:** Dashboard | User Management | Departments | Programs | Academic Periods | Document Categories

---

### Module 2: Authentication & Profile

**Purpose:** Secure login, session management, and self-service profile management for all users.

**Key Features:**
- **Home page (`/`) displays the login form card directly** — institution branding (Saint Louis College of Bulanao + IAAIS name) alongside the login form; no separate navigation link needed
- Login / Logout with session management
- Password change (self-service)
- Profile editing (name, contact info)
- Role-based redirection after login (Admin → Admin Dashboard, Dean → Academic Dashboard, Program Chair → Program Dashboard, Faculty → Personal Dashboard)

**Laravel Tooling:** Breeze scaffolding, middleware groups per role.

---

### Module 3: Document Management & Approval Workflow

**Purpose:** Centralized digital repository with a built-in submission → approval → transmittal pipeline. This is the heart of the system — grade reports, CHED compliance documents, syllabi, memoranda, and all other academic documents flow through the same workflow.

#### 3A. Document Upload & Storage

**Key Features:**
- **Single document with multiple file attachments** — faculty fill in one set of metadata (title, description, category, academic period) and attach one or more files to that document
  - Dynamic file attachment rows: each row has its own drag-and-drop file picker
  - "Add Another File" button appends a new attachment row; each row has a remove (×) button; minimum 1 file always required
  - "Upload Document" button submits atomically (DB transaction — creates 1 Document record + N DocumentVersion records, one per file)
- Upload files (PDF, DOCX, images) with drag-and-drop UI
- Categorize by document type: **Grade Report, CHED Compliance Report, Syllabus, Faculty Load, Memorandum, Advisory, Accomplishment Report, Others**
- Tag with metadata: title, description, document type, school year, semester, program
- Auto-captured metadata: upload date, uploader, file size
- Version control: upload a new version; previous versions archived and viewable
- In-browser preview for PDFs and images
- Search by title, description, type, year, semester, program, uploader

#### 3B. Approval Workflow (The Document Pipeline)

```
┌──────────┐      Submit       ┌───────────────┐     Transmit      ┌──────────┐
│          │ ───────────────▶  │               │  ───────────────▶  │          │
│  Faculty │                   │ Program Chair │                    │   Dean   │
│          │ ◀───────────────  │               │  ◀───────────────  │          │
└──────────┘   Return with     └───────────────┘   Return with      └──────────┘
               remarks          Approve / Return    remarks          Accept / Return
```

**Document Statuses:**

| Status | Meaning |
|---|---|
| `draft` | Saved but not yet submitted — only visible to uploader |
| `submitted` | Sent to Program Chair for review |
| `returned_by_chair` | Program Chair returned with remarks — faculty must revise and resubmit |
| `approved_by_chair` | Program Chair approved — ready to transmit |
| `transmitted` | Program Chair forwarded the document to the Dean |
| `returned_by_dean` | Dean returned with remarks — goes back to Program Chair |
| `accepted` | Dean accepted — document is finalized and archived |

**Key Features:**
- Faculty submits a document → status changes to `submitted`, Program Chair is notified
- Program Chair reviews: can **approve** or **return with remarks**
- On approval, Program Chair clicks **"Transmit to Dean"** → status becomes `transmitted`
- Dean reviews: can **accept** (finalized) or **return with remarks**
- Every status change logged with timestamp, user, and optional remarks
- Returned documents show remarks history so the submitter knows what to fix
- Dashboard counters: "X documents pending your review"

**Key DB Entities:** `documents`, `document_categories`, `document_versions`, `document_workflows`

---

### Module 4: Report Generation

**Purpose:** Generate summary and statistical reports from documents stored in the system — for CHED compliance, accreditation, or internal use. Dean-only module.

**Key Features:**
- Summary reports: count of documents by type, program, semester, status
- Submission tracking: which faculty have submitted, which are pending, compliance rates per program
- Export as PDF and Excel (XLSX)
- Report archive: generated reports saved for future reference
- Filter by academic year, semester, program, document type

**Key DB Entities:** `generated_reports` (plus aggregation queries across existing tables)

---

### Module 5: Audit Trail & Activity Log

**Purpose:** Track all system actions for accountability and security. Dean-only viewing.

**Key Features:**
- Automatic logging of every create, update, delete, and status change
- Document access log: who viewed/downloaded which documents
- Workflow history: full trail of every approval, return, and transmittal
- Filterable log viewer: search by user, action type, date range, module
- Append-only: no user can modify or delete log entries

**Key DB Entities:** `activity_logs` (polymorphic — linked to any model)

**Laravel Tooling:** Spatie Laravel-Activitylog package

---

### Module 6: Dashboard & Analytics

**Purpose:** Role-specific at-a-glance overview.

| Dashboard | Shows |
|---|---|
| **ACTIS/Admin** | Total users by role, active/inactive counts, department count, program count, active period, recent admin activity |
| **Dean** | Documents pending acceptance, submission compliance by program, recent activity feed, report generation shortcuts |
| **Program Chair** | Pending faculty submissions to review, transmitted documents status, program submission compliance |
| **Faculty** | My submitted documents and their statuses, notifications |

---

## 4. High-Level Database Schema Map

```
users
├── id, name, email, password, role, program_id
├── is_active (boolean), created_at, updated_at

departments
├── id, name, code

programs
├── id, name, code, department_id (FK → departments)

academic_periods
├── id, school_year, semester, is_active

─── DOCUMENT MANAGEMENT & WORKFLOW ───

documents
├── id, title, description, category_id
├── program_id, academic_period_id
├── file_path, file_name, file_size, file_type
├── uploaded_by (user_id)
├── status (draft / submitted / returned_by_chair /
│          approved_by_chair / transmitted /
│          returned_by_dean / accepted)
├── current_handler_id (user_id — who needs to act next)
├── created_at, updated_at

document_categories
├── id, name, slug
│   (grade_report, ched_compliance, syllabus,
│    faculty_load, memorandum, advisory,
│    accomplishment_report, others)

document_versions
├── id, document_id, version_number
├── file_path, file_name, uploaded_by, created_at

document_workflows
├── id, document_id
├── from_status, to_status
├── action (submitted / approved / returned / transmitted / accepted)
├── acted_by (user_id), remarks
├── created_at

─── REPORTS ───

generated_reports
├── id, title, type, generated_by (user_id)
├── parameters (JSON — filters used)
├── file_path, created_at

─── AUDIT ───

activity_logs
├── id, user_id, action, description
├── auditable_type, auditable_id
├── old_values (JSON), new_values (JSON)
├── ip_address, created_at
```

---

## 5. Recommended Project Structure

```
iaais/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Auth/
│   │   │   ├── Admin/
│   │   │   │   ├── UserController.php
│   │   │   │   ├── DepartmentController.php
│   │   │   │   ├── ProgramController.php
│   │   │   │   ├── AcademicPeriodController.php
│   │   │   │   └── DocumentCategoryController.php
│   │   │   ├── DocumentController.php
│   │   │   ├── DocumentWorkflowController.php
│   │   │   ├── ReportController.php
│   │   │   └── DashboardController.php
│   │   ├── Middleware/
│   │   │   └── RoleMiddleware.php
│   │   └── Requests/
│   │       ├── StoreDocumentRequest.php
│   │       └── WorkflowActionRequest.php
│   ├── Models/
│   │   ├── User.php
│   │   ├── Document.php
│   │   ├── DocumentVersion.php
│   │   ├── DocumentWorkflow.php
│   │   ├── DocumentCategory.php
│   │   ├── Department.php
│   │   ├── AcademicPeriod.php
│   │   └── GeneratedReport.php
│   ├── Policies/
│   │   └── DocumentPolicy.php
│   ├── Services/
│   │   ├── DocumentWorkflowService.php
│   │   └── ReportService.php
│   └── Exports/
├── resources/
│   └── js/
│       ├── Layouts/
│       │   ├── AdminLayout.vue
│       │   ├── AcademicLayout.vue
│       │   └── GuestLayout.vue
│       ├── Pages/
│       │   ├── Admin/
│       │   │   ├── Users/
│       │   │   │   ├── Index.vue
│       │   │   │   ├── Create.vue
│       │   │   │   └── Edit.vue
│       │   │   ├── Departments/
│       │   │   │   ├── Index.vue
│       │   │   │   └── CreateEdit.vue
│       │   │   ├── Programs/
│       │   │   │   ├── Index.vue
│       │   │   │   └── CreateEdit.vue
│       │   │   ├── AcademicPeriods/
│       │   │   │   ├── Index.vue
│       │   │   │   └── CreateEdit.vue
│       │   │   ├── DocumentCategories/
│       │   │   │   ├── Index.vue
│       │   │   │   └── CreateEdit.vue
│       │   │   └── Dashboard.vue
│       │   ├── Dashboard/
│       │   │   ├── DeanDashboard.vue
│       │   │   ├── ChairDashboard.vue
│       │   │   └── FacultyDashboard.vue
│       │   ├── Documents/
│       │   │   ├── Index.vue
│       │   │   ├── Show.vue
│       │   │   ├── Upload.vue
│       │   │   └── Review.vue
│       │   └── Reports/
│       │       ├── Index.vue
│       │       └── Generate.vue
│       └── Components/
│           ├── DataTable.vue
│           ├── FileUploader.vue
│           ├── StatusBadge.vue
│           ├── WorkflowTimeline.vue
│           ├── SearchFilter.vue
│           └── NotificationBell.vue
├── routes/
│   └── web.php
└── storage/
    └── app/documents/
```

---

## 6. Development Phases (Aligned with V-Model)

| Phase | Duration | Deliverables |
|---|---|---|
| **1. Setup & Auth** | Week 1–2 | Laravel + Vue + Inertia scaffold, DB migrations, auth, RBAC middleware, ACTIS/Admin user management module |
| **2. Document Management** | Week 3–5 | Upload, categorize, search, version control, preview, access scoping by role |
| **3. Approval Workflow** | Week 5–7 | Submit → Approve/Return → Transmit → Accept/Return pipeline, remarks, status tracking, notifications |
| **4. Reports & Dashboard** | Week 8–9 | Summary reports, PDF/Excel export, role-specific dashboards, audit log viewer |
| **5. Integration & System Testing** | Week 10 | End-to-end testing, cross-module workflows, bug fixes, performance |
| **6. Acceptance Testing & Evaluation** | Week 11–12 | Deploy to SLCB, user testing, ISO 25010 evaluation, data collection |

---

## 7. Key Laravel Packages

| Package | Purpose |
|---|---|
| `laravel/breeze` (Vue + Inertia stack) | Auth scaffolding + Inertia/Vue setup |
| `spatie/laravel-permission` | Role & permission management |
| `spatie/laravel-activitylog` | Audit trail / activity logging |
| `maatwebsite/laravel-excel` | Excel export for reports |
| `barryvdh/laravel-dompdf` | PDF generation for reports |
| `spatie/laravel-medialibrary` | File uploads with versioning |

---

## 8. Alignment with Thesis Framework

| Thesis Element | System Mapping |
|---|---|
| **TAM — Perceived Ease of Use** | Clean Vue UI, drag-and-drop uploads, one-click approve/return workflow |
| **TAM — Perceived Usefulness** | Replaces manual filing; Faculty submits digitally, Program Chair reviews in-app, Dean receives transmitted docs instantly |
| **TAM — Intention to Use** | Measured via ISO 25010 Usability evaluation post-deployment |
| **TAM — Actual Use** | Tracked via audit logs (login frequency, documents submitted, workflow actions) |
| **ISO 25010 — Functional Suitability** | All modules deliver required features |
| **ISO 25010 — Performance Efficiency** | Response time benchmarks during system testing |
| **ISO 25010 — Usability** | Measured through standardized questionnaire |
| **ISO 25010 — Security** | RBAC, ACTIS/Admin separation, encrypted passwords, audit trail |
| **ISO 25010 — Reliability** | Error handling, validation, version control as data safety net |
| **V-Model Mapping** | Each phase maps to V-Model stage with corresponding test level |
