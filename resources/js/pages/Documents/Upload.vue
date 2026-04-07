<script setup lang="ts">
import { computed } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import { ChevronLeft, Plus, Trash2, FolderOpen, ArrowUpCircle } from 'lucide-vue-next';
import AcademicLayout from '@/layouts/AcademicLayout.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectLabel,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import FileUploader from '@/components/FileUploader.vue';
import documents from '@/routes/documents';

interface Category {
    id: number;
    name: string;
    slug: string;
    section: string;
    requires_workflow: boolean;
}

interface Period {
    id: number;
    label: string;
    is_active: boolean;
}

interface ProgramOption {
    id: number;
    label: string;
}

const SECTION_LABELS: Record<string, string> = {
    academic_policies:      'I — Academic Policies & Mandates',
    curriculum_program:     'II — Curriculum & Program Documents',
    faculty_records:        'III — Faculty Records & Development Files',
    academic_planning:      'IV — Academic Planning & Reports',
    student_records:        'V — Student Academic Records',
    qa_accreditation:       'VI — Quality Assurance & Accreditation',
    ched_compliance:        'VII — CHED Compliance',
    instructional_resources:'VIII — Instructional & Learning Resources',
    admin_governance:       'IX — Administrative & Governance Documents',
    monitoring_tools:       'X — Special Monitoring Tools',
};

const props = defineProps<{
    categories: Category[];
    academicPeriods: Period[];
    activePeriodId: number | null;
    userRole: string;
    programs: ProgramOption[];
}>();

const form = useForm<{
    title: string;
    description: string;
    category_id: string | number;
    program_id: string | number;
    academic_period_id: string | number;
    files: (File | null)[];
}>({
    title: '',
    description: '',
    category_id: '',
    program_id: '',
    academic_period_id: props.activePeriodId ?? '',
    files: [null],
});

// Group categories by section for the dropdown
const categoriesBySection = computed(() => {
    const groups: Record<string, Category[]> = {};
    for (const cat of props.categories) {
        if (!groups[cat.section]) groups[cat.section] = [];
        groups[cat.section].push(cat);
    }
    return groups;
});

// Determine if the selected category is internal (no workflow)
const selectedCategory = computed(() =>
    props.categories.find((c) => c.id === Number(form.category_id)) ?? null,
);

const isInternalUpload = computed(
    () => props.userRole === 'dean' && selectedCategory.value !== null && !selectedCategory.value.requires_workflow,
);

const pageTitle = computed(() =>
    isInternalUpload.value ? 'Save to Repository' : 'Upload Document',
);

const submitLabel = computed(() => {
    if (form.processing) return isInternalUpload.value ? 'Saving…' : 'Uploading…';
    if (isInternalUpload.value) return 'Save to Repository';
    if (props.userRole === 'program_chair') return 'Upload & Transmit to Dean';
    return 'Upload Document';
});

function addFile() {
    form.files.push(null);
}

function removeFile(index: number) {
    if (form.files.length > 1) {
        form.files.splice(index, 1);
    }
}

function setFile(index: number, file: File | null) {
    (form.files as (File | null)[])[index] = file;
}

function fileError(index: number): string {
    return (form.errors as Record<string, string>)[`files.${index}`] ?? '';
}

function fieldError(key: string): string {
    return (form.errors as Record<string, string>)[key] ?? '';
}

function submit() {
    form.post(documents.store.url());
}
</script>

<template>
    <AcademicLayout>
        <div class="mx-auto max-w-2xl">
            <!-- Breadcrumb -->
            <div class="mb-6">
                <Link
                    :href="documents.index.url()"
                    class="inline-flex items-center text-sm text-muted-foreground hover:text-foreground"
                >
                    <ChevronLeft class="mr-1 size-4" />
                    Back to Documents
                </Link>
            </div>

            <div class="flex flex-col gap-6">
                <div>
                    <h2 class="text-xl font-semibold tracking-tight">{{ pageTitle }}</h2>
                    <p class="text-sm text-muted-foreground">
                        <template v-if="userRole === 'dean'">
                            Select a category — workflow (+) documents go through the approval pipeline; repository categories are saved directly.
                        </template>
                        <template v-else-if="userRole === 'program_chair'">
                            Submit a document. Your upload will be transmitted directly to the Dean.
                        </template>
                        <template v-else>
                            Submit a document with one or more file attachments to your Program Chair.
                        </template>
                    </p>
                </div>

                <form class="flex flex-col gap-6" @submit.prevent="submit">
                    <!-- Document Metadata -->
                    <div class="rounded-lg border p-5 flex flex-col gap-4">
                        <h3 class="text-sm font-medium">Document Details</h3>

                        <!-- Title -->
                        <div class="flex flex-col gap-1.5">
                            <Label for="title">
                                Title
                                <span class="text-destructive">*</span>
                            </Label>
                            <Input
                                id="title"
                                v-model="form.title"
                                placeholder="e.g. Course Syllabi — BSIT 2025-2026"
                                :aria-invalid="!!form.errors.title"
                            />
                            <InputError :message="form.errors.title" />
                        </div>

                        <!-- Description -->
                        <div class="flex flex-col gap-1.5">
                            <Label for="description">
                                Description
                                <span class="text-xs font-normal text-muted-foreground">(optional)</span>
                            </Label>
                            <textarea
                                id="description"
                                v-model="form.description"
                                rows="3"
                                placeholder="Brief description of the document content..."
                                class="flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 resize-none"
                            />
                            <InputError :message="form.errors.description" />
                        </div>

                        <!-- Category -->
                        <div class="flex flex-col gap-1.5">
                            <Label>
                                Category
                                <span class="text-destructive">*</span>
                            </Label>
                            <Select v-model="form.category_id">
                                <SelectTrigger :aria-invalid="!!form.errors.category_id">
                                    <SelectValue placeholder="Select a document category" />
                                </SelectTrigger>
                                <SelectContent>
                                    <template v-for="(cats, section) in categoriesBySection" :key="section">
                                        <SelectGroup>
                                            <SelectLabel class="text-xs">{{ SECTION_LABELS[section] ?? section }}</SelectLabel>
                                            <SelectItem
                                                v-for="cat in cats"
                                                :key="cat.id"
                                                :value="cat.id"
                                            >
                                                {{ cat.name }}
                                            </SelectItem>
                                        </SelectGroup>
                                    </template>
                                </SelectContent>
                            </Select>
                            <InputError :message="form.errors.category_id" />

                            <!-- Dean: show badge when category is internal -->
                            <div
                                v-if="userRole === 'dean' && selectedCategory"
                                class="flex items-center gap-1.5 text-xs mt-0.5"
                                :class="isInternalUpload ? 'text-slate-500' : 'text-emerald-600'"
                            >
                                <FolderOpen v-if="isInternalUpload" class="size-3.5" />
                                <ArrowUpCircle v-else class="size-3.5" />
                                <span v-if="isInternalUpload">
                                    This document will be saved to the <strong>repository</strong> (Dean-only, no workflow).
                                </span>
                                <span v-else>
                                    This document will go through the <strong>approval workflow</strong>.
                                </span>
                            </div>
                        </div>

                        <!-- Program (Dean + workflow category only) -->
                        <div
                            v-if="userRole === 'dean' && selectedCategory && !isInternalUpload"
                            class="flex flex-col gap-1.5"
                        >
                            <Label>
                                Program
                                <span class="text-destructive">*</span>
                            </Label>
                            <Select v-model="form.program_id">
                                <SelectTrigger :aria-invalid="!!form.errors.program_id">
                                    <SelectValue placeholder="Select the program this document belongs to" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="prog in programs"
                                        :key="prog.id"
                                        :value="prog.id"
                                    >
                                        {{ prog.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError :message="fieldError('program_id')" />
                        </div>

                        <!-- Academic Period -->
                        <div class="flex flex-col gap-1.5">
                            <Label>
                                Academic Period
                                <span class="text-destructive">*</span>
                            </Label>
                            <Select v-model="form.academic_period_id">
                                <SelectTrigger :aria-invalid="!!form.errors.academic_period_id">
                                    <SelectValue placeholder="Select an academic period" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="period in academicPeriods"
                                        :key="period.id"
                                        :value="period.id"
                                    >
                                        {{ period.label }}
                                        <span v-if="period.is_active" class="ml-1 text-xs text-emerald-600">(Current)</span>
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError :message="form.errors.academic_period_id" />
                        </div>
                    </div>

                    <!-- File Attachments -->
                    <div class="flex flex-col gap-3">
                        <h3 class="text-sm font-medium">
                            File Attachments
                            <span class="text-destructive">*</span>
                        </h3>

                        <div
                            v-for="(_, index) in form.files"
                            :key="index"
                            class="rounded-lg border p-4 flex flex-col gap-3"
                        >
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-medium text-muted-foreground">File {{ index + 1 }}</span>
                                <Button
                                    v-if="form.files.length > 1"
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    class="h-7 w-7 p-0 text-destructive hover:text-destructive"
                                    @click="removeFile(index)"
                                >
                                    <Trash2 class="size-4" />
                                </Button>
                            </div>
                            <FileUploader
                                :model-value="form.files[index]"
                                @update:model-value="(f) => setFile(index, f)"
                                :error="fileError(index)"
                            />
                        </div>

                        <InputError :message="(form.errors as Record<string, string>).files" />
                    </div>

                    <!-- Add Another File -->
                    <Button
                        type="button"
                        variant="outline"
                        class="w-full"
                        @click="addFile"
                    >
                        <Plus class="mr-2 size-4" />
                        Add Another File
                    </Button>

                    <!-- Submit -->
                    <div class="flex items-center gap-3">
                        <Button type="submit" :disabled="form.processing">
                            {{ submitLabel }}
                        </Button>
                        <Button variant="outline" as-child>
                            <Link :href="documents.index.url()">Cancel</Link>
                        </Button>
                    </div>
                </form>
            </div>
        </div>
    </AcademicLayout>
</template>
