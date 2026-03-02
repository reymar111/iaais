<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { ChevronLeft } from 'lucide-vue-next';
import AcademicLayout from '@/layouts/AcademicLayout.vue';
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

const form = useForm({
    title:              '',
    description:        '',
    category_id:        '' as string | number,
    academic_period_id: props.activePeriodId ?? ('' as string | number),
    file:               null as File | null,
});

function submit() {
    form.post(documents.store.url());
}
</script>

<template>
    <AcademicLayout>
        <div class="mx-auto max-w-lg">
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
                    <p class="text-sm text-muted-foreground">Submit a new document for review</p>
                </div>

                <form class="flex flex-col gap-5" @submit.prevent="submit">
                    <!-- Title -->
                    <div class="flex flex-col gap-1.5">
                        <Label for="title">
                            Document Title
                            <span class="text-destructive">*</span>
                        </Label>
                        <Input
                            id="title"
                            v-model="form.title"
                            placeholder="e.g. Grade Report for 1st Semester"
                            :aria-invalid="!!form.errors.title"
                        />
                        <p v-if="form.errors.title" class="text-xs text-destructive">{{ form.errors.title }}</p>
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
                        <p v-if="form.errors.description" class="text-xs text-destructive">{{ form.errors.description }}</p>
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
                        <p v-if="form.errors.category_id" class="text-xs text-destructive">{{ form.errors.category_id }}</p>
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
                        <p v-if="form.errors.academic_period_id" class="text-xs text-destructive">{{ form.errors.academic_period_id }}</p>
                    </div>

                    <!-- File Upload -->
                    <div class="flex flex-col gap-1.5">
                        <Label>
                            File
                            <span class="text-destructive">*</span>
                        </Label>
                        <FileUploader
                            v-model="form.file"
                            :progress="form.progress?.percentage ?? null"
                            :error="form.errors.file"
                        />
                    </div>

                    <!-- Actions -->
                    <div class="flex items-center gap-3 pt-2">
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
