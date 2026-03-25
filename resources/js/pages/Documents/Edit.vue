<script setup lang="ts">
import { ref } from 'vue';
import { Link, useForm, router } from '@inertiajs/vue3';
import { ChevronLeft, Plus, Trash2, FileText } from 'lucide-vue-next';
import AcademicLayout from '@/layouts/AcademicLayout.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import FileUploader from '@/components/FileUploader.vue';
import documents from '@/routes/documents';

interface Category {
    id: number;
    name: string;
    slug: string;
}

interface Period {
    id: number;
    label: string;
    is_active: boolean;
}

interface ExistingVersion {
    id: number;
    version_number: number;
    file_name: string;
    created_at: string;
    uploader: { id: number; name: string } | null;
}

interface DocumentData {
    id: number;
    title: string;
    description: string | null;
    category_id: number;
    academic_period_id: number;
    versions: ExistingVersion[];
}

const props = defineProps<{
    document: DocumentData;
    categories: Category[];
    academicPeriods: Period[];
}>();

const form = useForm<{
    _method: string;
    title: string;
    description: string;
    category_id: string | number;
    academic_period_id: string | number;
    new_files: (File | null)[];
    remove_versions: number[];
}>({
    _method: 'PUT',
    title: props.document.title,
    description: props.document.description ?? '',
    category_id: props.document.category_id,
    academic_period_id: props.document.academic_period_id,
    new_files: [],
    remove_versions: [],
});

// Track which existing versions are marked for removal
const markedForRemoval = ref<Set<number>>(new Set());

function toggleRemoveVersion(versionId: number) {
    const remaining = props.document.versions.length - markedForRemoval.value.size;
    if (markedForRemoval.value.has(versionId)) {
        markedForRemoval.value.delete(versionId);
        form.remove_versions = form.remove_versions.filter((id: number) => id !== versionId);
    } else {
        // Ensure at least 1 file remains (existing or new)
        const newFileCount = form.new_files.filter((f: File | null) => f !== null).length;
        if (remaining <= 1 && newFileCount === 0) {
            return;
        }
        markedForRemoval.value.add(versionId);
        form.remove_versions.push(versionId);
    }
}

function isMarkedForRemoval(versionId: number): boolean {
    return markedForRemoval.value.has(versionId);
}

// New file attachments
function addFile() {
    form.new_files.push(null);
}

function removeNewFile(index: number) {
    form.new_files.splice(index, 1);
}

function setNewFile(index: number, file: File | null) {
    (form.new_files as (File | null)[])[index] = file;
}

function newFileError(index: number): string {
    return (form.errors as Record<string, string>)[`new_files.${index}`] ?? '';
}

// Delete document
const showDeleteDialog = ref(false);

function confirmDelete() {
    router.delete(documents.destroy.url(props.document.id), {
        onSuccess: () => {
            showDeleteDialog.value = false;
        },
    });
}

function submit() {
    form.post(documents.update.url(props.document.id));
}
</script>

<template>
    <AcademicLayout>
        <div class="mx-auto max-w-2xl">
            <!-- Breadcrumb -->
            <div class="mb-6">
                <Link
                    :href="documents.show.url(document.id)"
                    class="inline-flex items-center text-sm text-muted-foreground hover:text-foreground"
                >
                    <ChevronLeft class="mr-1 size-4" />
                    Back to Document
                </Link>
            </div>

            <div class="flex flex-col gap-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-xl font-semibold tracking-tight">Edit Document</h2>
                        <p class="text-sm text-muted-foreground">Update the document details and manage file attachments.</p>
                    </div>
                    <Button
                        variant="destructive"
                        size="sm"
                        @click="showDeleteDialog = true"
                    >
                        <Trash2 class="mr-1.5 size-4" />
                        Delete
                    </Button>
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
                                placeholder="e.g. Grade Report for 1st Semester"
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
                                    <SelectItem
                                        v-for="cat in categories"
                                        :key="cat.id"
                                        :value="cat.id"
                                    >
                                        {{ cat.name }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError :message="form.errors.category_id" />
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

                    <!-- Existing File Attachments -->
                    <div class="flex flex-col gap-3">
                        <h3 class="text-sm font-medium">Current File Attachments</h3>

                        <div
                            v-for="version in document.versions"
                            :key="version.id"
                            :class="[
                                'rounded-lg border p-4 flex items-center gap-3 transition-colors',
                                isMarkedForRemoval(version.id) ? 'bg-destructive/5 border-destructive/30 opacity-60' : 'bg-muted/30',
                            ]"
                        >
                            <FileText class="size-8 shrink-0 text-muted-foreground" />
                            <div class="min-w-0 flex-1">
                                <p :class="['truncate text-sm font-medium', isMarkedForRemoval(version.id) && 'line-through']">
                                    v{{ version.version_number }} — {{ version.file_name }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    Uploaded by {{ version.uploader?.name ?? '—' }} · {{ version.created_at }}
                                </p>
                            </div>
                            <Button
                                type="button"
                                :variant="isMarkedForRemoval(version.id) ? 'outline' : 'ghost'"
                                size="sm"
                                class="shrink-0"
                                @click="toggleRemoveVersion(version.id)"
                            >
                                <template v-if="isMarkedForRemoval(version.id)">Undo</template>
                                <template v-else>
                                    <Trash2 class="mr-1 size-3.5 text-destructive" />
                                    Remove
                                </template>
                            </Button>
                        </div>

                        <p v-if="!document.versions.length" class="text-sm text-muted-foreground">
                            No file attachments found.
                        </p>
                    </div>

                    <!-- New File Attachments -->
                    <div v-if="form.new_files.length" class="flex flex-col gap-3">
                        <h3 class="text-sm font-medium">New Files</h3>

                        <div
                            v-for="(_, index) in form.new_files"
                            :key="index"
                            class="rounded-lg border p-4 flex flex-col gap-3"
                        >
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-medium text-muted-foreground">New File {{ index + 1 }}</span>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    class="h-7 w-7 p-0 text-destructive hover:text-destructive"
                                    @click="removeNewFile(index)"
                                >
                                    <Trash2 class="size-4" />
                                </Button>
                            </div>
                            <FileUploader
                                :model-value="form.new_files[index]"
                                @update:model-value="(f) => setNewFile(index, f)"
                                :error="newFileError(index)"
                            />
                        </div>

                        <InputError :message="(form.errors as Record<string, string>).new_files" />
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
                            {{ form.processing ? 'Saving…' : 'Save Changes' }}
                        </Button>
                        <Button variant="outline" as-child>
                            <Link :href="documents.show.url(document.id)">Cancel</Link>
                        </Button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Delete confirmation dialog -->
        <Dialog v-model:open="showDeleteDialog">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Delete Document</DialogTitle>
                    <DialogDescription>
                        Are you sure you want to delete "{{ document.title }}"? This action cannot be undone.
                        All file attachments will be permanently removed.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button variant="outline" @click="showDeleteDialog = false">Cancel</Button>
                    <Button variant="destructive" @click="confirmDelete">
                        Delete Document
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AcademicLayout>
</template>
