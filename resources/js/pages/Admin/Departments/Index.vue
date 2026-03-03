<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { PlusIcon, SearchIcon } from 'lucide-vue-next';
import { ref, watch } from 'vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import DataTable from '@/components/DataTable.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import admin from '@/routes/admin';

interface Department {
    id: number;
    name: string;
    code: string;
    programs_count: number;
}

interface Paginator {
    data: Department[];
    links: { url: string | null; label: string; active: boolean }[];
    current_page: number;
    from: number | null;
    to: number | null;
    total: number;
    last_page: number;
    per_page: number;
}

const props = defineProps<{
    departments: Paginator;
    filters: { search?: string };
}>();

const search = ref(props.filters.search ?? '');

watch(search, (val) => {
    router.get(admin.departments.index.url(), { search: val || undefined }, {
        preserveState: true,
        replace: true,
    });
});

const columns = [
    { key: 'code',           label: 'Code' },
    { key: 'name',           label: 'Department Name' },
    { key: 'programs_count', label: 'Programs' },
    { key: 'actions',        label: '' },
];

function confirmDelete(dept: Department) {
    if (confirm(`Delete department "${dept.name}"? This cannot be undone.`)) {
        router.delete(admin.departments.destroy.url(dept.id), {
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
                    <h1 class="text-2xl font-semibold tracking-tight">Departments</h1>
                    <p class="text-sm text-muted-foreground">Manage top-level organizational units.</p>
                </div>
                <Button as-child size="sm">
                    <Link :href="admin.departments.create.url()">
                        <PlusIcon class="mr-1.5 size-4" />
                        Add Department
                    </Link>
                </Button>
            </div>

            <!-- Search -->
            <div class="flex items-center gap-2">
                <div class="relative w-64">
                    <SearchIcon class="absolute left-2.5 top-2.5 size-4 text-muted-foreground" />
                    <Input v-model="search" placeholder="Search by name or code…" class="pl-8" />
                </div>
            </div>

            <!-- Table -->
            <DataTable :columns="columns" :paginator="departments">
                <template #default="{ rows }">
                    <tr
                        v-for="dept in (rows as Department[])"
                        :key="dept.id"
                        class="border-b transition-colors hover:bg-muted/40"
                    >
                        <td class="px-4 py-3 font-mono text-sm font-medium">{{ dept.code }}</td>
                        <td class="px-4 py-3 text-sm">{{ dept.name }}</td>
                        <td class="px-4 py-3 text-sm text-muted-foreground">{{ dept.programs_count }}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-2">
                                <Button as-child size="sm" variant="outline">
                                    <Link :href="admin.departments.edit.url(dept.id)">Edit</Link>
                                </Button>
                                <Button
                                    size="sm"
                                    variant="destructive"
                                    @click="confirmDelete(dept)"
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
