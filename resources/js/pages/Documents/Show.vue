<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Download,
    FileText,
    Pencil,
} from 'lucide-vue-next';
import AcademicLayout from '@/layouts/AcademicLayout.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import WorkflowTimeline from '@/components/WorkflowTimeline.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Separator } from '@/components/ui/separator';
import documents from '@/routes/documents';

// ── Types ──────────────────────────────────────────────────────────────────────

interface NamedRef { id: number; name: string }
interface CodedRef extends NamedRef { code: string }

interface WorkflowEntry {
    id: number;
    action: string;
    from_status: string | null;
    from_label: string | null;
    to_status: string;
    to_label: string;
    to_color: string;
    remarks: string | null;
    created_at: string;
    actor: NamedRef | null;
}

interface DocumentVersion {
    id: number;
    version_number: number;
    file_name: string;
    file_type: string | null;
    created_at: string;
    uploader: NamedRef | null;
    download_url: string;
    preview_url: string;
}

interface DocumentDetail {
    id: number;
    title: string;
    description: string | null;
    status: string;
    status_label: string;
    status_color: string;
    file_name: string;
    file_size: number;
    file_type: string;
    preview_url: string;
    download_url: string;
    created_at: string;
    updated_at: string;
    category: NamedRef | null;
    department: CodedRef | null;
    academic_period: { id: number; label: string } | null;
    uploader: NamedRef | null;
    current_handler: NamedRef | null;
    versions: DocumentVersion[];
    workflows: WorkflowEntry[];
}

const props = defineProps<{
    document: DocumentDetail;
    availableActions: string[];
    reviewUrl: string;
    editUrl: string | null;
}>();

// ── Active preview state ──────────────────────────────────────────────────────

const activeVersionId = ref<number | null>(null);

const activePreview = computed(() => {
    const ver = activeVersionId.value !== null
        ? props.document.versions.find(v => v.id === activeVersionId.value)
        : null;

    if (ver) {
        return {
            url: ver.preview_url,
            fileName: ver.file_name,
            fileType: ver.file_type ?? '',
            label: `v${ver.version_number} — ${ver.file_name}`,
        };
    }

    return {
        url: props.document.preview_url,
        fileName: props.document.file_name,
        fileType: props.document.file_type,
        label: props.document.file_name,
    };
});

const previewIsPdf   = computed(() => activePreview.value.fileType === 'application/pdf');
const previewIsImage = computed(() => activePreview.value.fileType.startsWith('image/'));

function isPreviewable(fileType: string | null): boolean {
    if (!fileType) return false;
    return fileType === 'application/pdf' || fileType.startsWith('image/');
}

function selectVersion(version: DocumentVersion) {
    if (!isPreviewable(version.file_type)) return;
    activeVersionId.value = version.id === activeVersionId.value ? null : version.id;
}

function formatBytes(bytes: number): string {
    if (bytes < 1024)       return `${bytes} B`;
    if (bytes < 1_048_576)  return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / 1_048_576).toFixed(1)} MB`;
}

// ── Navigation ─────────────────────────────────────────────────────────────────

function goBack() {
    router.get(documents.index.url());
}

function goToReview() {
    router.get(props.reviewUrl);
}
</script>

<template>
    <AcademicLayout>
        <div class="flex flex-col gap-6">

            <!-- Page header -->
            <div class="flex flex-wrap items-start gap-4">
                <Button variant="ghost" size="sm" class="-ml-1 shrink-0" @click="goBack">
                    <ArrowLeft class="mr-1.5 size-4" />
                    Back
                </Button>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-3">
                        <h2 class="truncate text-xl font-semibold tracking-tight">
                            {{ document.title }}
                        </h2>
                        <StatusBadge
                            :status="document.status"
                            :label="document.status_label"
                            :color="document.status_color"
                        />
                    </div>
                    <p v-if="document.description" class="mt-1 text-sm text-muted-foreground">
                        {{ document.description }}
                    </p>
                </div>
                <div class="flex shrink-0 gap-2">
                    <!-- Edit button — only for faculty viewing their own drafts -->
                    <Button
                        v-if="editUrl"
                        as-child
                        size="sm"
                        variant="outline"
                    >
                        <Link :href="editUrl">
                            <Pencil class="mr-1.5 size-4" />
                            Edit Document
                        </Link>
                    </Button>
                    <!-- Review / take action button — only shown when actions are available -->
                    <Button
                        v-if="availableActions.length"
                        size="sm"
                        @click="goToReview"
                    >
                        <Pencil class="mr-1.5 size-4" />
                        Review Document
                    </Button>
                    <Button as-child variant="outline" size="sm">
                        <a :href="document.download_url" download>
                            <Download class="mr-1.5 size-4" />
                            Download
                        </a>
                    </Button>
                </div>
            </div>

            <!-- Main grid -->
            <div class="grid gap-6 lg:grid-cols-3">

                <!-- ── Left column: preview + version history ── -->
                <div class="flex flex-col gap-6 lg:col-span-2">

                    <!-- File preview -->
                    <Card>
                        <CardHeader class="pb-3">
                            <div class="flex items-center justify-between">
                                <CardTitle class="text-base">File Preview</CardTitle>
                                <p v-if="activeVersionId !== null" class="text-xs text-muted-foreground">
                                    Viewing: {{ activePreview.label }}
                                    <button class="ml-1 text-primary underline" @click="activeVersionId = null">
                                        Reset
                                    </button>
                                </p>
                            </div>
                        </CardHeader>
                        <CardContent>

                            <!-- PDF: embedded viewer -->
                            <iframe
                                v-if="previewIsPdf"
                                :key="'pdf-' + activePreview.url"
                                :src="activePreview.url"
                                class="h-150 w-full rounded-md border"
                                :title="activePreview.fileName"
                            />

                            <!-- Image: inline display -->
                            <img
                                v-else-if="previewIsImage"
                                :key="'img-' + activePreview.url"
                                :src="activePreview.url"
                                :alt="activePreview.fileName"
                                class="max-h-150 w-full rounded-md border object-contain"
                            />

                            <!-- Other file types: download prompt -->
                            <div
                                v-else
                                class="flex flex-col items-center gap-3 rounded-md border border-dashed py-12 text-center"
                            >
                                <FileText class="size-12 text-muted-foreground/50" />
                                <div>
                                    <p class="text-sm font-medium">{{ activePreview.fileName }}</p>
                                    <p class="text-xs text-muted-foreground">
                                        {{ activePreview.fileType }} · {{ formatBytes(document.file_size) }}
                                    </p>
                                </div>
                                <Button as-child variant="outline" size="sm">
                                    <a :href="document.download_url" download>
                                        <Download class="mr-1.5 size-4" />
                                        Download to view
                                    </a>
                                </Button>
                            </div>

                        </CardContent>
                    </Card>

                    <!-- Version history -->
                    <Card>
                        <CardHeader class="pb-3">
                            <CardTitle class="text-base">Version History</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div v-if="document.versions.length" class="divide-y">
                                <div
                                    v-for="v in document.versions"
                                    :key="v.id"
                                    class="flex items-center justify-between gap-4 py-3 first:pt-0 last:pb-0"
                                    :class="[
                                        isPreviewable(v.file_type) ? 'cursor-pointer rounded-md px-2 -mx-2 transition-colors hover:bg-accent' : '',
                                        activeVersionId === v.id ? 'bg-accent' : '',
                                    ]"
                                    @click="selectVersion(v)"
                                >
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium">
                                            v{{ v.version_number }} — {{ v.file_name }}
                                            <span v-if="isPreviewable(v.file_type)" class="ml-1 text-xs text-primary">(click to preview)</span>
                                        </p>
                                        <p class="text-xs text-muted-foreground">
                                            Uploaded by {{ v.uploader?.name ?? '—' }}
                                            · {{ v.created_at }}
                                        </p>
                                    </div>
                                    <Button as-child variant="ghost" size="sm" class="shrink-0" @click.stop>
                                        <a :href="v.download_url" download>
                                            <Download class="mr-1.5 size-3.5" />
                                            Download
                                        </a>
                                    </Button>
                                </div>
                            </div>
                            <p v-else class="text-sm text-muted-foreground">
                                No versions on record.
                            </p>
                        </CardContent>
                    </Card>

                </div>

                <!-- ── Right column: metadata + timeline ── -->
                <div class="flex flex-col gap-6">

                    <!-- Document metadata -->
                    <Card>
                        <CardHeader class="pb-3">
                            <CardTitle class="text-base">Document Info</CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-3 text-sm">

                            <div>
                                <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Category</p>
                                <p class="mt-0.5">{{ document.category?.name ?? '—' }}</p>
                            </div>

                            <Separator />

                            <div>
                                <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Department</p>
                                <p class="mt-0.5">
                                    {{ document.department
                                        ? `${document.department.code} — ${document.department.name}`
                                        : '—' }}
                                </p>
                            </div>

                            <Separator />

                            <div>
                                <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Academic Period</p>
                                <p class="mt-0.5">{{ document.academic_period?.label ?? '—' }}</p>
                            </div>

                            <Separator />

                            <div>
                                <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Uploaded By</p>
                                <p class="mt-0.5">{{ document.uploader?.name ?? '—' }}</p>
                            </div>

                            <Separator />

                            <div>
                                <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Current Handler</p>
                                <p class="mt-0.5">{{ document.current_handler?.name ?? 'Unassigned' }}</p>
                            </div>

                            <Separator />

                            <div>
                                <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Uploaded</p>
                                <p class="mt-0.5">{{ document.created_at }}</p>
                            </div>

                            <div>
                                <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Last Updated</p>
                                <p class="mt-0.5">{{ document.updated_at }}</p>
                            </div>

                            <Separator />

                            <div>
                                <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">File</p>
                                <p class="mt-0.5 truncate">{{ document.file_name }}</p>
                                <p class="text-xs text-muted-foreground">{{ formatBytes(document.file_size) }}</p>
                            </div>

                        </CardContent>
                    </Card>

                    <!-- Workflow timeline -->
                    <Card>
                        <CardHeader class="pb-3">
                            <CardTitle class="text-base">Workflow Timeline</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <WorkflowTimeline :workflows="document.workflows" />
                        </CardContent>
                    </Card>

                </div>
            </div>

        </div>
    </AcademicLayout>
</template>
