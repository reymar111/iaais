<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { ChevronLeft, Plus, Trash2 } from 'lucide-vue-next';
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

const props = defineProps<{
    categories: Category[];
    academicPeriods: Period[];
    activePeriodId: number | null;
}>();

const form = useForm<{
    title: string;
    description: string;
    category_id: string | number;
    academic_period_id: string | number;
    files: (File | null)[];
}>({
    title: '',
    description: '',
    category_id: '',
    academic_period_id: props.activePeriodId ?? '',
    files: [null],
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
                    <h2 class="text-xl font-semibold tracking-tight">Upload Document</h2>
                    <p class="text-sm text-muted-foreground">Submit a document with one or more file attachments.</p>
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
                            {{ form.processing ? 'Uploading…' : 'Upload Document' }}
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
