<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { PlusIcon, SearchIcon } from 'lucide-vue-next';
import { ref, watch } from 'vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import DataTable from '@/components/DataTable.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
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
    users_count: number;
    department: Department | null;
}

interface Paginator {
    data: Program[];
    links: { url: string | null; label: string; active: boolean }[];
    current_page: number;
    from: number | null;
    to: number | null;
    total: number;
    last_page: number;
    per_page: number;
}

const props = defineProps<{
    programs: Paginator;
    departments: Department[];
    filters: { search?: string; department_id?: string };
}>();

const search       = ref(props.filters.search ?? '');
const departmentId = ref(props.filters.department_id ?? '');

function applyFilters() {
    router.get(admin.programs.index.url(), {
        search:        search.value || undefined,
        department_id: departmentId.value || undefined,
    }, { preserveState: true, replace: true });
}

watch(search, applyFilters);
watch(departmentId, applyFilters);

const columns = [
    { key: 'code',        label: 'Code' },
    { key: 'name',        label: 'Program Name' },
    { key: 'department',  label: 'Department' },
    { key: 'users_count', label: 'Users' },
    { key: 'actions',     label: '' },
];

function confirmDelete(prog: Program) {
    if (confirm(`Delete program "${prog.name}"? This cannot be undone.`)) {
        router.delete(admin.programs.destroy.url(prog.id), {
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
                    <h1 class="text-2xl font-semibold tracking-tight">Programs</h1>
                    <p class="text-sm text-muted-foreground">Manage academic programs within departments.</p>
                </div>
                <Button as-child size="sm">
                    <Link :href="admin.programs.create.url()">
                        <PlusIcon class="mr-1.5 size-4" />
                        Add Program
                    </Link>
                </Button>
            </div>

            <!-- Filters -->
            <div class="flex flex-wrap items-center gap-2">
                <div class="relative w-64">
                    <SearchIcon class="absolute left-2.5 top-2.5 size-4 text-muted-foreground" />
                    <Input v-model="search" placeholder="Search by name or code…" class="pl-8" />
                </div>
                <Select v-model="departmentId">
                    <SelectTrigger class="w-48">
                        <SelectValue placeholder="All Departments" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="">All Departments</SelectItem>
                        <SelectItem v-for="dept in departments" :key="dept.id" :value="String(dept.id)">
                            {{ dept.code }} — {{ dept.name }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </div>

            <!-- Table -->
            <DataTable :columns="columns" :paginator="programs">
                <template #default="{ rows }">
                    <tr
                        v-for="prog in (rows as Program[])"
                        :key="prog.id"
                        class="border-b transition-colors hover:bg-muted/40"
                    >
                        <td class="px-4 py-3 font-mono text-sm font-medium">{{ prog.code }}</td>
                        <td class="px-4 py-3 text-sm">{{ prog.name }}</td>
                        <td class="px-4 py-3 text-sm text-muted-foreground">
                            {{ prog.department ? `${prog.department.code} — ${prog.department.name}` : '—' }}
                        </td>
                        <td class="px-4 py-3 text-sm text-muted-foreground">{{ prog.users_count }}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-2">
                                <Button as-child size="sm" variant="outline">
                                    <Link :href="admin.programs.edit.url(prog.id)">Edit</Link>
                                </Button>
                                <Button
                                    size="sm"
                                    variant="destructive"
                                    @click="confirmDelete(prog)"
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
