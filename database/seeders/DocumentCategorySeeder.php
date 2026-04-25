<?php

namespace Database\Seeders;

use App\Models\DocumentCategory;
use Illuminate\Database\Seeder;

class DocumentCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            // ── Section I: Academic Policies & Mandates (Dean internal) ──────────
            ['name' => 'Student Handbook',                  'slug' => 'student_handbook',                 'section' => 'academic_policies',    'requires_workflow' => false],
            ['name' => 'Faculty Manual',                    'slug' => 'faculty_manual',                   'section' => 'academic_policies',    'requires_workflow' => false],
            ['name' => 'Academic Policies (Grading, Retention, Promotion, Honors)', 'slug' => 'academic_policies_grading', 'section' => 'academic_policies', 'requires_workflow' => false],
            ['name' => 'Curriculum & Instructional Policies', 'slug' => 'curriculum_instructional_policies', 'section' => 'academic_policies', 'requires_workflow' => false],
            ['name' => 'Research & Extension Policies',     'slug' => 'research_extension_policies',      'section' => 'academic_policies',    'requires_workflow' => false],
            ['name' => 'Code of Conduct (Students & Faculty)', 'slug' => 'code_of_conduct',              'section' => 'academic_policies',    'requires_workflow' => false],

            // ── Section II: Curriculum & Program Documents (mixed) ────────────────
            ['name' => 'Approved Curriculum per Program',   'slug' => 'approved_curriculum',              'section' => 'curriculum_program',   'requires_workflow' => false],
            ['name' => 'Course Syllabi / TDS',              'slug' => 'course_syllabi',                   'section' => 'curriculum_program',   'requires_workflow' => true],
            ['name' => 'Program Outcomes (POs) & Course Outcomes (COs)', 'slug' => 'program_course_outcomes', 'section' => 'curriculum_program', 'requires_workflow' => true],
            ['name' => 'CHED Compliance Documents (CMOs, PSGA)', 'slug' => 'ched_compliance_documents',  'section' => 'curriculum_program',   'requires_workflow' => false],

            // ── Section III: Faculty Records & Development Files (all workflow) ────
            ['name' => 'Faculty Profiles (CVs, OTRs, Licenses)', 'slug' => 'faculty_profiles',           'section' => 'faculty_records',      'requires_workflow' => true],
            ['name' => 'Teaching Loads / Class Assignments', 'slug' => 'teaching_loads',                 'section' => 'faculty_records',      'requires_workflow' => true],
            ['name' => 'Faculty Evaluation Results',        'slug' => 'faculty_evaluation_results',      'section' => 'faculty_records',      'requires_workflow' => true],
            ['name' => 'Training Seminars',                 'slug' => 'training_seminars',                'section' => 'faculty_records',      'requires_workflow' => true],
            ['name' => 'FDPs & MOAs / Return Service Agreements', 'slug' => 'fdps_moas',                'section' => 'faculty_records',      'requires_workflow' => true],

            // ── Section IV: Academic Planning & Reports (mixed) ──────────────────
            ['name' => 'Approved Academic Plans',           'slug' => 'approved_academic_plans',          'section' => 'academic_planning',    'requires_workflow' => false],
            ['name' => 'Departmental Action Plans',         'slug' => 'departmental_action_plans',        'section' => 'academic_planning',    'requires_workflow' => true],
            ['name' => 'Accomplishment Reports (Monthly, Semestral, Annual)', 'slug' => 'accomplishment_reports', 'section' => 'academic_planning', 'requires_workflow' => true],
            ['name' => 'Enrollment Data and Trend',         'slug' => 'enrollment_data',                  'section' => 'academic_planning',    'requires_workflow' => false],
            ['name' => 'Graduation & Retention Reports',    'slug' => 'graduation_retention_reports',     'section' => 'academic_planning',    'requires_workflow' => false],
            ['name' => 'Board Exam Performance Report',     'slug' => 'board_exam_performance',           'section' => 'academic_planning',    'requires_workflow' => false],

            // ── Section V: Student Academic Records (Dean internal) ───────────────
            ['name' => 'List of Enrolled Students per Program', 'slug' => 'enrolled_students_list',      'section' => 'student_records',      'requires_workflow' => false],
            ['name' => 'Academic Performance Summaries',    'slug' => 'academic_performance_summaries',   'section' => 'student_records',      'requires_workflow' => false],
            ['name' => 'At-Risk Students Monitoring Report', 'slug' => 'at_risk_monitoring',             'section' => 'student_records',      'requires_workflow' => false],
            ['name' => 'Honors & Awards List',              'slug' => 'honors_awards_list',               'section' => 'student_records',      'requires_workflow' => false],
            ['name' => 'Completion & Graduation List',      'slug' => 'completion_graduation_list',       'section' => 'student_records',      'requires_workflow' => false],

            // ── Section VI: Quality Assurance & Accreditation (Dean internal) ─────
            ['name' => 'QA & Accreditation Documents',      'slug' => 'qa_accreditation_documents',       'section' => 'qa_accreditation',     'requires_workflow' => false],

            // ── Section VII: CHED Compliance (Dean internal) ──────────────────────
            ['name' => 'CHED Compliance (General)',         'slug' => 'ched_compliance_general',          'section' => 'ched_compliance',      'requires_workflow' => false],

            // ── Section VIII: Instructional & Learning Resources (mixed) ─────────
            ['name' => 'Learning Modules / IMs',                        'slug' => 'learning_modules',                 'section' => 'instructional_resources', 'requires_workflow' => true],
            ['name' => 'Library Holdings ',    'slug' => 'library_holdings',             'section' => 'instructional_resources', 'requires_workflow' => true],
            ['name' => 'Learning Modules / IMs',    'slug' => 'learn_ims',             'section' => 'instructional_resources', 'requires_workflow' => true],
            ['name' => 'LMS Content',                       'slug' => 'lms_content',                      'section' => 'instructional_resources', 'requires_workflow' => false],
            ['name' => 'Assessment Tools (Exams, Rubrics, TDS)', 'slug' => 'assessment_tools',           'section' => 'instructional_resources', 'requires_workflow' => false],
            ['name' => 'Research Output',                   'slug' => 'research_output',                  'section' => 'instructional_resources', 'requires_workflow' => false],

            // ── Section IX: Administrative & Governance Documents (Dean internal) ─
            ['name' => 'Organizational Structure',          'slug' => 'organizational_structure',         'section' => 'admin_governance',     'requires_workflow' => false],
            ['name' => 'Minutes of Academic Council Meeting', 'slug' => 'academic_council_minutes',       'section' => 'admin_governance',     'requires_workflow' => false],
            ['name' => 'Memorandum and Office Orders',      'slug' => 'memorandum_office_orders',         'section' => 'admin_governance',     'requires_workflow' => false],
            ['name' => 'Strategic Plan of the Institution', 'slug' => 'strategic_plan',                   'section' => 'admin_governance',     'requires_workflow' => false],
            ['name' => 'Risk Management and Contingency Plans', 'slug' => 'risk_management_plans',        'section' => 'admin_governance',     'requires_workflow' => false],

            // ── Section X: Special Monitoring Tools (Dean internal) ───────────────
            ['name' => 'Class Observation Report',          'slug' => 'class_observation_report',         'section' => 'monitoring_tools',     'requires_workflow' => false],
            ['name' => 'Instructional Supervision Reports', 'slug' => 'instructional_supervision_reports', 'section' => 'monitoring_tools',    'requires_workflow' => false],
            ['name' => 'Student Feedback and Complaint Reports', 'slug' => 'student_feedback_complaints', 'section' => 'monitoring_tools',     'requires_workflow' => false],
            ['name' => 'Compliance Tracking Sheet (Faculty & Department)', 'slug' => 'compliance_tracking_sheet', 'section' => 'monitoring_tools', 'requires_workflow' => false],
        ];

        foreach ($categories as $data) {
            DocumentCategory::updateOrCreate(['slug' => $data['slug']], $data);
        }
    }
}
