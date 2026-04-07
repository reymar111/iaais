<script setup lang="ts">
import { computed } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { UploadCloud, FolderOpen, ArrowUpCircle } from 'lucide-vue-next';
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
    type?: string | null;
}

interface DocumentRow {
    id: number;
    title: string;
    is_internal: boolean;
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

const isDean = computed(() => props.userRole === 'dean');
const currentType = computed(() => props.filters.type ?? 'all');

const pageTitle = computed(() => {
    if (props.userRole === 'faculty') return 'My Documents';
    if (isDean.value && currentType.value === 'internal') return 'Repository Documents';
    if (isDean.value && currentType.value === 'workflow') return 'Workflow Documents';
    return 'Documents';
});

const pageSubtitle = computed(() => {
    if (props.userRole === 'faculty')       return 'Track and manage your submitted documents';
    if (props.userRole === 'program_chair') return 'Review and manage documents from your department';
    if (currentType.value === 'internal')   return 'Internal reference files saved by the Dean';
    if (currentType.value === 'workflow')   return 'Documents submitted through the approval pipeline';
    return 'All documents across all departments';
});

const canUpload = computed(() => ['faculty', 'program_chair', 'dean'].includes(props.userRole));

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
    const params: Record<string, string> = {};
    for (const [key, value] of Object.entries(filters)) {
        if (!value) continue;
        params[key === 'department_id' ? 'program_id' : key] = value;
    }
    // Preserve the type tab when other filters change
    if (currentType.value !== 'all') params.type = currentType.value;
    router.get(documentRoutes.index.url(), params, { preserveState: true, replace: true });
}

function setType(type: string) {
    const params: Record<string, string> = {};
    // Carry over current search/filter values
    if (props.filters.search)             params.search = props.filters.search;
    if (props.filters.category_id)        params.category_id = props.filters.category_id;
    if (props.filters.academic_period_id) params.academic_period_id = props.filters.academic_period_id;
    if (props.filters.program_id)         params.program_id = props.filters.program_id;
    if (props.filters.status)             params.status = props.filters.status;
    if (type !== 'all')                   params.type = type;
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
                        <template v-if="userRole === 'dean'">Save Document</template>
                        <template v-else>Upload Document</template>
                    </Link>
                </Button>
            </div>

            <!-- Dean tab toggle: All / Workflow / Repository -->
            <div v-if="isDean" class="flex gap-1 rounded-lg border bg-muted/30 p-1 w-fit">
                <button
                    type="button"
                    class="flex items-center gap-1.5 rounded-md px-3 py-1.5 text-sm font-medium transition-colors"
                    :class="currentType === 'all'
                        ? 'bg-background shadow-sm text-foreground'
                        : 'text-muted-foreground hover:text-foreground'"
                    @click="setType('all')"
                >
                    All
                </button>
                <button
                    type="button"
                    class="flex items-center gap-1.5 rounded-md px-3 py-1.5 text-sm font-medium transition-colors"
                    :class="currentType === 'workflow'
                        ? 'bg-background shadow-sm text-foreground'
                        : 'text-muted-foreground hover:text-foreground'"
                    @click="setType('workflow')"
                >
                    <ArrowUpCircle class="size-3.5" />
                    Workflow
                </button>
                <button
                    type="button"
                    class="flex items-center gap-1.5 rounded-md px-3 py-1.5 text-sm font-medium transition-colors"
                    :class="currentType === 'internal'
                        ? 'bg-background shadow-sm text-foreground'
                        : 'text-muted-foreground hover:text-foreground'"
                    @click="setType('internal')"
                >
                    <FolderOpen class="size-3.5" />
                    Repository
                </button>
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
                            <div class="flex items-center gap-2">
                                <span class="font-medium">{{ doc.title }}</span>
                                <span
                                    v-if="doc.is_internal"
                                    class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-1.5 py-0.5 text-xs text-slate-600"
                                >
                                    <FolderOpen class="size-3" />
                                    Repository
                                </span>
                            </div>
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

                        <!-- Status badge — show 'Repository' for internal docs -->
                        <td class="px-4 py-3">
                            <span
                                v-if="doc.is_internal"
                                class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium bg-slate-100 text-slate-700"
                            >
                                Repository
                            </span>
                            <StatusBadge
                                v-else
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
