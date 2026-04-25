<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import AcademicLayout from '@/layouts/AcademicLayout.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import documentCategories from '@/routes/document-categories';

interface DocumentCategory {
    id: number;
    name: string;
    slug: string;
    section: string;
    requires_workflow: boolean;
}

interface SectionOption {
    value: string;
    label: string;
}

const props = defineProps<{
    mode: 'create' | 'edit';
    category?: DocumentCategory;
    sections: SectionOption[];
}>();

const form = useForm({
    name:              props.category?.name ?? '',
    section:           props.category?.section ?? '',
    requires_workflow: props.category?.requires_workflow ?? true,
});

function submit() {
    if (props.mode === 'edit' && props.category) {
        form.put(documentCategories.update.url(props.category.id));
    } else {
        form.post(documentCategories.store.url());
    }
}

function fieldError(key: string): string {
    return (form.errors as Record<string, string>)[key] ?? '';
}
</script>

<template>
    <AcademicLayout>
        <div class="max-w-lg space-y-6">
            <!-- Header -->
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">
                    {{ mode === 'create' ? 'Add Document Category' : 'Edit Document Category' }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    {{ mode === 'create'
                        ? 'Create a new document category. The slug is auto-generated from the name.'
                        : 'Update the category details. The slug will be regenerated from the name.' }}
                </p>
            </div>

            <form @submit.prevent="submit" class="space-y-5 rounded-lg border p-6">
                <!-- Name -->
                <div class="grid gap-2">
                    <Label for="name">Category Name</Label>
                    <Input
                        id="name"
                        v-model="form.name"
                        placeholder="e.g. Course Syllabi / TDS"
                        required
                    />
                    <InputError :message="form.errors.name" />
                    <p v-if="category?.slug" class="text-xs text-muted-foreground">
                        Current slug: <span class="font-mono">{{ category.slug }}</span>
                    </p>
                </div>

                <!-- Section -->
                <div class="grid gap-2">
                    <Label>Section</Label>
                    <Select v-model="form.section">
                        <SelectTrigger :aria-invalid="!!form.errors.section">
                            <SelectValue placeholder="Select a section…" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="s in sections"
                                :key="s.value"
                                :value="s.value"
                            >
                                {{ s.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.section" />
                </div>

                <!-- Requires Workflow -->
                <div class="grid gap-2">
                    <Label>Document Type</Label>
                    <div class="flex gap-3">
                        <label class="flex cursor-pointer items-center gap-2 rounded-md border px-4 py-2.5 text-sm transition-colors"
                            :class="form.requires_workflow ? 'border-emerald-500 bg-emerald-50 text-emerald-700' : 'border-input bg-background text-muted-foreground'"
                        >
                            <input
                                type="radio"
                                :value="true"
                                v-model="form.requires_workflow"
                                class="sr-only"
                            />
                            <span class="font-medium">Workflow (+)</span>
                            <span class="text-xs">Faculty / Chair submits</span>
                        </label>
                        <label class="flex cursor-pointer items-center gap-2 rounded-md border px-4 py-2.5 text-sm transition-colors"
                            :class="!form.requires_workflow ? 'border-slate-500 bg-slate-50 text-slate-700' : 'border-input bg-background text-muted-foreground'"
                        >
                            <input
                                type="radio"
                                :value="false"
                                v-model="form.requires_workflow"
                                class="sr-only"
                            />
                            <span class="font-medium">Repository</span>
                            <span class="text-xs">Dean saves internally</span>
                        </label>
                    </div>
                    <InputError :message="fieldError('requires_workflow')" />
                </div>

                <div class="flex items-center gap-3 pt-2">
                    <Button type="submit" :disabled="form.processing">
                        <Spinner v-if="form.processing" class="mr-2" />
                        {{ mode === 'create' ? 'Create Category' : 'Save Changes' }}
                    </Button>
                    <Button type="button" variant="outline" as-child>
                        <Link :href="documentCategories.index.url()">Cancel</Link>
                    </Button>
                </div>
            </form>
        </div>
    </AcademicLayout>
</template>
