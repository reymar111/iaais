<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import AcademicLayout from '@/layouts/AcademicLayout.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import advisories from '@/routes/advisories';

interface Advisory {
    id: number;
    title: string;
    content: string;
    is_active: boolean;
}

const props = defineProps<{
    mode: 'create' | 'edit';
    advisory?: Advisory;
}>();

const form = useForm({
    title:     props.advisory?.title ?? '',
    content:   props.advisory?.content ?? '',
    is_active: props.advisory?.is_active ?? true,
});

function submit() {
    if (props.mode === 'edit' && props.advisory) {
        form.put(advisories.update.url(props.advisory.id));
    } else {
        form.post(advisories.store.url());
    }
}
</script>

<template>
    <AcademicLayout>
        <div class="mx-auto max-w-2xl space-y-6">
            <!-- Header -->
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">
                    {{ mode === 'create' ? 'Post Advisory' : 'Edit Advisory' }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    {{ mode === 'create'
                        ? 'Post an announcement for program chairs and faculty.'
                        : 'Update the advisory content.' }}
                </p>
            </div>

            <form @submit.prevent="submit" class="space-y-5 rounded-lg border p-6">
                <!-- Title -->
                <div class="grid gap-2">
                    <Label for="title">Title</Label>
                    <Input
                        id="title"
                        v-model="form.title"
                        placeholder="e.g. Grade Submission Reminder for 1st Semester AY 2025-2026"
                        required
                    />
                    <InputError :message="form.errors.title" />
                </div>

                <!-- Content -->
                <div class="grid gap-2">
                    <Label for="content">Content</Label>
                    <textarea
                        id="content"
                        v-model="form.content"
                        placeholder="Write the advisory details here…"
                        rows="8"
                        required
                        class="flex min-h-[120px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                    />
                    <InputError :message="form.errors.content" />
                </div>

                <!-- Active toggle (edit only) -->
                <div v-if="mode === 'edit'" class="flex items-center gap-3">
                    <input
                        id="is_active"
                        type="checkbox"
                        v-model="form.is_active"
                        class="h-4 w-4 rounded border-input accent-primary"
                    />
                    <Label for="is_active" class="cursor-pointer font-normal">
                        Published (visible to all users)
                    </Label>
                </div>

                <div class="flex items-center gap-3 pt-2">
                    <Button type="submit" :disabled="form.processing">
                        <Spinner v-if="form.processing" class="mr-2" />
                        {{ mode === 'create' ? 'Post Advisory' : 'Save Changes' }}
                    </Button>
                    <Button type="button" variant="outline" as-child>
                        <Link :href="advisories.index.url()">Cancel</Link>
                    </Button>
                </div>
            </form>
        </div>
    </AcademicLayout>
</template>
