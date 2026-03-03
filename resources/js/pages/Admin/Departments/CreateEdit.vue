<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import admin from '@/routes/admin';

interface Department {
    id: number;
    name: string;
    code: string;
}

const props = defineProps<{
    mode: 'create' | 'edit';
    department?: Department;
}>();

const form = useForm({
    name: props.department?.name ?? '',
    code: props.department?.code ?? '',
});

function submit() {
    if (props.mode === 'edit' && props.department) {
        form.put(admin.departments.update.url(props.department.id));
    } else {
        form.post(admin.departments.store.url());
    }
}
</script>

<template>
    <AdminLayout>
        <div class="max-w-lg space-y-6">
            <!-- Header -->
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">
                    {{ mode === 'create' ? 'Add Department' : 'Edit Department' }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    {{ mode === 'create' ? 'Create a new top-level organizational unit.' : 'Update department details.' }}
                </p>
            </div>

            <form @submit.prevent="submit" class="space-y-5 rounded-lg border p-6">
                <div class="grid gap-2">
                    <Label for="name">Department Name</Label>
                    <Input
                        id="name"
                        v-model="form.name"
                        placeholder="e.g. College of Arts and Sciences"
                        required
                    />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="code">Code</Label>
                    <Input
                        id="code"
                        v-model="form.code"
                        placeholder="e.g. CAS"
                        class="uppercase"
                        required
                    />
                    <InputError :message="form.errors.code" />
                </div>

                <div class="flex items-center gap-3 pt-2">
                    <Button type="submit" :disabled="form.processing">
                        <Spinner v-if="form.processing" class="mr-2" />
                        {{ mode === 'create' ? 'Create Department' : 'Save Changes' }}
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        as-child
                    >
                        <Link :href="admin.departments.index.url()">Cancel</Link>
                    </Button>
                </div>
            </form>
        </div>
    </AdminLayout>
</template>
