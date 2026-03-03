<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import admin from '@/routes/admin';

interface DocumentCategory {
    id: number;
    name: string;
    slug: string;
}

const props = defineProps<{
    mode: 'create' | 'edit';
    category?: DocumentCategory;
}>();

const form = useForm({
    name: props.category?.name ?? '',
});

function submit() {
    if (props.mode === 'edit' && props.category) {
        form.put(admin.documentCategories.update.url(props.category.id));
    } else {
        form.post(admin.documentCategories.store.url());
    }
}
</script>

<template>
    <AdminLayout>
        <div class="max-w-lg space-y-6">
            <!-- Header -->
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">
                    {{ mode === 'create' ? 'Add Document Category' : 'Edit Document Category' }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    {{ mode === 'create' ? 'Create a new document category. The slug is auto-generated from the name.' : 'Update the category name. The slug will be regenerated.' }}
                </p>
            </div>

            <form @submit.prevent="submit" class="space-y-5 rounded-lg border p-6">
                <div class="grid gap-2">
                    <Label for="name">Category Name</Label>
                    <Input
                        id="name"
                        v-model="form.name"
                        placeholder="e.g. Grade Report"
                        required
                    />
                    <InputError :message="form.errors.name" />
                    <p v-if="category?.slug" class="text-xs text-muted-foreground">
                        Current slug: <span class="font-mono">{{ category.slug }}</span>
                    </p>
                </div>

                <div class="flex items-center gap-3 pt-2">
                    <Button type="submit" :disabled="form.processing">
                        <Spinner v-if="form.processing" class="mr-2" />
                        {{ mode === 'create' ? 'Create Category' : 'Save Changes' }}
                    </Button>
                    <Button type="button" variant="outline" as-child>
                        <Link :href="admin.documentCategories.index.url()">Cancel</Link>
                    </Button>
                </div>
            </form>
        </div>
    </AdminLayout>
</template>
