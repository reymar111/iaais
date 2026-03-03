<script setup lang="ts">
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { UploadCloud } from 'lucide-vue-next';
import AcademicLayout from '@/layouts/AcademicLayout.vue';
import DataTable from '@/components/DataTable.vue';
import SearchFilter from '@/components/SearchFilter.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import documentRoutes from '@/routes/documents';

// ── Types ─────────────────────────────────────────────────────────────────────

interface IdLabel {
    id: number | string;
    label: string;
}

interface Filters {
    search?: string | null;
    category_id?: string | null;
    academic_period_id?: string | null;
    program_id?: string | null;
    status?: string | null;
}

interface DocumentRow {
    id: number;
    title: string;
    status: string;
    status_label: string;
    status_color: string;
    created_at: string;
    category: { id: number; name: string } | null;
    program: { id: number; name: string; code: string } | null;
    academic_period: { id: number; label: string } | null;
    uploader: { id: number; name: string } | null;
}

interface PaginatorLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface Paginator {
    data: DocumentRow[];
    links: PaginatorLink[];
    current_page: number;
    from: number | null;
    to: number | null;
    total: number;
    last_page: number;
    per_page: number;
}

const props = defineProps<{
    documents: Paginator;
    categories: IdLabel[];
    academicPeriods: IdLabel[];
    programs: IdLabel[];
    filters: Filters;
    userRole: string;
}>();

// ── Status options (static — mirrors DocumentStatus enum) ────────────────────

const STATUS_OPTIONS: IdLabel[] = [
    { id: 'draft',              label: 'Draft' },
    { id: 'submitted',          label: 'Submitted' },
    { id: 'returned_by_chair',  label: 'Returned by Chair' },
    { id: 'approved_by_chair',  label: 'Approved by Chair' },
    { id: 'transmitted',        label: 'Transmitted' },
    { id: 'returned_by_dean',   label: 'Returned by Dean' },
    { id: 'accepted',           label: 'Accepted' },
];

// ── Page meta ────────────────────────────────────────────────────────────────

const page = usePage();
const flash = page.props.flash;

const pageTitle = computed(() =>
    props.userRole === 'faculty' ? 'My Documents' : 'Documents',
);
const pageSubtitle = computed(() => {
    if (props.userRole === 'faculty')      return 'Track and manage your submitted documents';
    if (props.userRole === 'program_chair') return 'Review and manage documents from your department';
    return 'All documents across all departments';
});

const canUpload = computed(() => props.userRole === 'faculty');

// ── Table columns ─────────────────────────────────────────────────────────────

const columns = [
    { label: 'Title' },
    { label: 'Category', class: 'w-36' },
    { label: 'Program',  class: 'w-24' },
    { label: 'Semester', class: 'w-48' },
    { label: 'Status',   class: 'w-44' },
    { label: 'Uploaded By' },
    { label: 'Date',     class: 'w-28' },
];

// ── Filter handling ───────────────────────────────────────────────────────────

function handleFilterChange(filters: Record<string, string | null | undefined>) {
    // Strip null/empty values; remap SearchFilter's department_id → program_id
    const params: Record<string, string> = {};
    for (const [key, value] of Object.entries(filters)) {
        if (!value) continue;
        params[key === 'department_id' ? 'program_id' : key] = value;
    }
    router.get(documentRoutes.index.url(), params, { preserveState: true, replace: true });
}

// ── Row navigation ────────────────────────────────────────────────────────────

function goToDocument(id: number) {
    router.get(documentRoutes.show.url(id));
}
</script>

<template>
    <AcademicLayout>
        <div class="flex flex-col gap-6">

            <!-- Page header -->
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-semibold tracking-tight">{{ pageTitle }}</h2>
                    <p class="text-sm text-muted-foreground">{{ pageSubtitle }}</p>
                </div>
                <Button v-if="canUpload" as-child>
                    <Link :href="documentRoutes.create.url()">
                        <UploadCloud class="mr-2 size-4" />
                        Upload Document
                    </Link>
                </Button>
            </div>

            <!-- Flash messages -->
            <div
                v-if="flash?.success"
                class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800"
            >
                {{ flash.success }}
            </div>
            <div
                v-if="flash?.error"
                class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
            >
                {{ flash.error }}
            </div>

            <!-- Filters -->
            <SearchFilter
                :categories="categories"
                :academic-periods="academicPeriods"
                :departments="programs"
                :statuses="STATUS_OPTIONS"
                :filters="filters"
                @change="handleFilterChange"
            />

            <!-- Document table -->
            <DataTable :columns="columns" :paginator="documents">
                <template #default="{ rows }">
                    <tr
                        v-for="doc in rows"
                        :key="doc.id"
                        class="cursor-pointer border-b last:border-0 transition-colors hover:bg-muted/40"
                        @click="goToDocument(doc.id)"
                    >
                        <!-- Title -->
                        <td class="px-4 py-3">
                            <span class="font-medium">{{ doc.title }}</span>
                        </td>

                        <!-- Category -->
                        <td class="px-4 py-3 text-sm text-muted-foreground">
                            {{ doc.category?.name ?? '—' }}
                        </td>

                        <!-- Program -->
                        <td class="px-4 py-3 text-sm text-muted-foreground">
                            {{ doc.program?.code ?? '—' }}
                        </td>

                        <!-- Semester / Academic Period -->
                        <td class="px-4 py-3 text-sm text-muted-foreground">
                            {{ doc.academic_period?.label ?? '—' }}
                        </td>

                        <!-- Status badge -->
                        <td class="px-4 py-3">
                            <StatusBadge
                                :status="doc.status"
                                :label="doc.status_label"
                                :color="doc.status_color"
                            />
                        </td>

                        <!-- Uploader -->
                        <td class="px-4 py-3 text-sm text-muted-foreground">
                            {{ doc.uploader?.name ?? '—' }}
                        </td>

                        <!-- Date -->
                        <td class="px-4 py-3 text-sm text-muted-foreground">
                            {{ doc.created_at }}
                        </td>
                    </tr>
                </template>
            </DataTable>

        </div>
    </AcademicLayout>
</template>
