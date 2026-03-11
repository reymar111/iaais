<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import AdminLayout from '@/layouts/AdminLayout.vue';
import admin from '@/routes/admin';

interface AcademicPeriod {
    id: number;
    school_year: string;
    semester: string;
    is_active: boolean;
}

const props = defineProps<{
    mode: 'create' | 'edit';
    period?: AcademicPeriod;
}>();

const form = useForm({
    school_year: props.period?.school_year ?? '',
    semester:    props.period?.semester ?? '',
    is_active:   props.period?.is_active ?? false,
});

const semesterOptions = [
    { value: '1st',    label: '1st Semester' },
    { value: '2nd',    label: '2nd Semester' },
    { value: 'summer', label: 'Summer' },
];

function submit() {
    if (props.mode === 'edit' && props.period) {
        form.put(admin.academicPeriods.update.url(props.period.id));
    } else {
        form.post(admin.academicPeriods.store.url());
    }
}
</script>

<template>
    <AdminLayout>
        <div class="max-w-lg space-y-6">
            <!-- Header -->
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">
                    {{ mode === 'create' ? 'Add Academic Period' : 'Edit Academic Period' }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    {{ mode === 'create' ? 'Define a new school year and semester.' : 'Update academic period details.' }}
                </p>
            </div>

            <form @submit.prevent="submit" class="space-y-5 rounded-lg border p-6">
                <div class="grid gap-2">
                    <Label for="school_year">School Year</Label>
                    <Input
                        id="school_year"
                        v-model="form.school_year"
                        placeholder="e.g. 2025-2026"
                        required
                    />
                    <p class="text-xs text-muted-foreground">Format: YYYY-YYYY (e.g. 2025-2026)</p>
                    <InputError :message="form.errors.school_year" />
                </div>

                <div class="grid gap-2">
                    <Label for="semester">Semester</Label>
                    <select
                        id="semester"
                        v-model="form.semester"
                        required
                        class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2"
                    >
                        <option value="" disabled>Select semester</option>
                        <option v-for="opt in semesterOptions" :key="opt.value" :value="opt.value">
                            {{ opt.label }}
                        </option>
                    </select>
                    <InputError :message="form.errors.semester" />
                </div>

                <Label class="flex items-center gap-2 text-sm font-normal">
                    <Checkbox v-model:checked="form.is_active" />
                    Set as active period
                    <span class="text-xs text-muted-foreground">(deactivates all other periods)</span>
                </Label>

                <div class="flex items-center gap-3 pt-2">
                    <Button type="submit" :disabled="form.processing">
                        <Spinner v-if="form.processing" class="mr-2" />
                        {{ mode === 'create' ? 'Create Period' : 'Save Changes' }}
                    </Button>
                    <Button type="button" variant="outline" as-child>
                        <Link :href="admin.academicPeriods.index.url()">Cancel</Link>
                    </Button>
                </div>
            </form>
        </div>
    </AdminLayout>
</template>
