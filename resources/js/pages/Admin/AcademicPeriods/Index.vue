<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import { PlusIcon, CheckCircle2, Circle } from 'lucide-vue-next';
import AdminLayout from '@/layouts/AdminLayout.vue';
import DataTable from '@/components/DataTable.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import admin from '@/routes/admin';

interface AcademicPeriod {
    id: number;
    school_year: string;
    semester: string;
    is_active: boolean;
    documents_count: number;
    full_label: string;
}

interface Paginator {
    data: AcademicPeriod[];
    links: { url: string | null; label: string; active: boolean }[];
    current_page: number;
    from: number | null;
    to: number | null;
    total: number;
    last_page: number;
    per_page: number;
}

defineProps<{
    periods: Paginator;
}>();

const columns = [
    { key: 'school_year',      label: 'School Year' },
    { key: 'semester',         label: 'Semester' },
    { key: 'status',           label: 'Status' },
    { key: 'documents_count',  label: 'Documents' },
    { key: 'actions',          label: '' },
];

function semesterLabel(semester: string): string {
    return { '1st': '1st Semester', '2nd': '2nd Semester', summer: 'Summer' }[semester] ?? semester;
}

function toggleActive(period: AcademicPeriod) {
    router.patch(admin.academicPeriods.toggleActive.url(period.id), {}, {
        preserveScroll: true,
    });
}

function confirmDelete(period: AcademicPeriod) {
    if (confirm(`Delete "${period.school_year} — ${semesterLabel(period.semester)}"? This cannot be undone.`)) {
        router.delete(admin.academicPeriods.destroy.url(period.id), {
            preserveScroll: true,
        });
    }
}
</script>

<template>
    <AdminLayout>
        <div class="space-y-6">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight">Academic Periods</h1>
                    <p class="text-sm text-muted-foreground">Manage school years and semesters. Only one period can be active at a time.</p>
                </div>
                <Button as-child size="sm">
                    <Link :href="admin.academicPeriods.create.url()">
                        <PlusIcon class="mr-1.5 size-4" />
                        Add Period
                    </Link>
                </Button>
            </div>

            <!-- Table -->
            <DataTable :columns="columns" :paginator="periods">
                <template #default="{ rows }">
                    <tr
                        v-for="period in (rows as AcademicPeriod[])"
                        :key="period.id"
                        class="border-b transition-colors hover:bg-muted/40"
                    >
                        <td class="px-4 py-3 text-sm font-medium">{{ period.school_year }}</td>
                        <td class="px-4 py-3 text-sm">{{ semesterLabel(period.semester) }}</td>
                        <td class="px-4 py-3">
                            <Badge
                                :variant="period.is_active ? 'default' : 'outline'"
                                class="flex w-fit items-center gap-1"
                            >
                                <CheckCircle2 v-if="period.is_active" class="size-3" />
                                <Circle v-else class="size-3" />
                                {{ period.is_active ? 'Active' : 'Inactive' }}
                            </Badge>
                        </td>
                        <td class="px-4 py-3 text-sm text-muted-foreground">{{ period.documents_count }}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-2">
                                <Button
                                    v-if="!period.is_active"
                                    size="sm"
                                    variant="outline"
                                    @click="toggleActive(period)"
                                >
                                    Set Active
                                </Button>
                                <Button as-child size="sm" variant="outline">
                                    <Link :href="admin.academicPeriods.edit.url(period.id)">Edit</Link>
                                </Button>
                                <Button
                                    size="sm"
                                    variant="destructive"
                                    :disabled="period.is_active"
                                    @click="confirmDelete(period)"
                                >
                                    Delete
                                </Button>
                            </div>
                        </td>
                    </tr>
                </template>
            </DataTable>
        </div>
    </AdminLayout>
</template>
