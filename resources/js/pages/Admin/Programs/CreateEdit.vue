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

interface Program {
    id: number;
    name: string;
    code: string;
    department_id: number;
}

const props = defineProps<{
    mode: 'create' | 'edit';
    program?: Program;
    departments: Department[];
}>();

const form = useForm({
    name:          props.program?.name ?? '',
    code:          props.program?.code ?? '',
    department_id: props.program?.department_id ? String(props.program.department_id) : '0',
});

function submit() {
    const payload = {
        ...form.data(),
        department_id: form.department_id && form.department_id !== '0' ? Number(form.department_id) : null,
    };

    if (props.mode === 'edit' && props.program) {
        form.transform(() => payload).put(admin.programs.update.url(props.program.id));
    } else {
        form.transform(() => payload).post(admin.programs.store.url());
    }
}
</script>

<template>
    <AdminLayout>
        <div class="max-w-lg space-y-6">
            <!-- Header -->
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">
                    {{ mode === 'create' ? 'Add Program' : 'Edit Program' }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    {{ mode === 'create' ? 'Create a new academic program.' : 'Update program details.' }}
                </p>
            </div>

            <form @submit.prevent="submit" class="space-y-5 rounded-lg border p-6">
                <div class="grid gap-2">
                    <Label for="name">Program Name</Label>
                    <Input
                        id="name"
                        v-model="form.name"
                        placeholder="e.g. Bachelor of Science in Information Technology"
                        required
                    />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="code">Code</Label>
                    <Input
                        id="code"
                        v-model="form.code"
                        placeholder="e.g. BSIT"
                        class="uppercase"
                        required
                    />
                    <InputError :message="form.errors.code" />
                </div>

                <div class="grid gap-2">
                    <Label for="department">Department</Label>
                    <select
                        id="department"
                        v-model="form.department_id"
                        required
                        class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <option value="0" disabled>Select a department</option>
                        <option v-for="dept in departments" :key="dept.id" :value="String(dept.id)">
                            {{ dept.code }} — {{ dept.name }}
                        </option>
                    </select>
                    <InputError :message="form.errors.department_id" />
                </div>

                <div class="flex items-center gap-3 pt-2">
                    <Button type="submit" :disabled="form.processing">
                        <Spinner v-if="form.processing" class="mr-2" />
                        {{ mode === 'create' ? 'Create Program' : 'Save Changes' }}
                    </Button>
                    <Button type="button" variant="outline" as-child>
                        <Link :href="admin.programs.index.url()">Cancel</Link>
                    </Button>
                </div>
            </form>
        </div>
    </AdminLayout>
</template>
