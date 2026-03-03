<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { PlusIcon, SearchIcon, RotateCcw, UserX, KeyRound } from 'lucide-vue-next';
import { ref, watch } from 'vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import DataTable from '@/components/DataTable.vue';
import { Badge } from '@/components/ui/badge';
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

interface Role {
    value: string;
    label: string;
}

interface UserRow {
    id: number;
    name: string;
    email: string;
    role: string;
    department_id: number | null;
    is_active: boolean;
    department: Department | null;
}

interface PaginatorLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface Paginator {
    data: UserRow[];
    links: PaginatorLink[];
    current_page: number;
    from: number | null;
    to: number | null;
    total: number;
    last_page: number;
    per_page: number;
}

const props = defineProps<{
    users: Paginator;
    departments: Department[];
    roles: Role[];
    filters: { search?: string; role?: string; department_id?: string };
}>();

const page = usePage();
const flash = page.props.flash;

const search = ref(props.filters.search ?? '');
const roleFilter = ref(props.filters.role ?? '');
const deptFilter = ref(props.filters.department_id ?? '');

const roleLabels: Record<string, string> = {
    admin: 'ACUTIS / Admin',
    dean: 'Dean',
    program_chair: 'Program Chair',
    faculty: 'Faculty',
};

function applyFilters() {
    router.get(
        admin.users.index.url(),
        {
            search: search.value || undefined,
            role: roleFilter.value || undefined,
            department_id: deptFilter.value || undefined,
        },
        { preserveState: true, replace: true },
    );
}

let debounceTimer: ReturnType<typeof setTimeout>;
watch(search, () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(applyFilters, 400);
});

watch([roleFilter, deptFilter], applyFilters);

function resetFilters() {
    search.value = '';
    roleFilter.value = '';
    deptFilter.value = '';
    router.get(admin.users.index.url(), {}, { preserveState: false });
}

function deactivateUser(user: UserRow) {
    if (!confirm(`Deactivate "${user.name}"? They will lose access to the system.`)) return;
    router.delete(admin.users.destroy.url(user.id));
}

function resetPassword(user: UserRow) {
    if (!confirm(`Reset password for "${user.name}"? A temporary password will be generated.`)) return;
    router.post(`/admin/users/${user.id}/reset-password`);
}

const columns = [
    { label: 'Name' },
    { label: 'Email' },
    { label: 'Role' },
    { label: 'Department' },
    { label: 'Status', class: 'w-24' },
    { label: 'Actions', class: 'w-36 text-right' },
];
</script>

<template>
    <AdminLayout>
        <div class="flex flex-col gap-6">
            <!-- Page header -->
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-semibold tracking-tight">User Management</h2>
                    <p class="text-sm text-muted-foreground">Manage IAAIS user accounts</p>
                </div>
                <Button as-child>
                    <Link :href="admin.users.create.url()">
                        <PlusIcon class="mr-2 size-4" />
                        Add User
                    </Link>
                </Button>
            </div>

            <!-- Flash messages -->
            <div
                v-if="flash?.success"
                class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800"
            >
                {{ flash.success }}
            </div>
            <div
                v-if="flash?.error"
                class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
            >
                {{ flash.error }}
            </div>

            <!-- Filters -->
            <div class="flex flex-wrap items-center gap-3">
                <div class="relative flex-1 min-w-48">
                    <SearchIcon class="absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        v-model="search"
                        placeholder="Search by name or email…"
                        class="pl-9"
                    />
                </div>

                <Select v-model="roleFilter">
                    <SelectTrigger class="w-44">
                        <SelectValue placeholder="All roles" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="">All roles</SelectItem>
                        <SelectItem v-for="role in roles" :key="role.value" :value="role.value">
                            {{ role.label }}
                        </SelectItem>
                    </SelectContent>
                </Select>

                <Select v-model="deptFilter">
                    <SelectTrigger class="w-52">
                        <SelectValue placeholder="All departments" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="">All departments</SelectItem>
                        <SelectItem v-for="dept in departments" :key="dept.id" :value="String(dept.id)">
                            {{ dept.code }} — {{ dept.name }}
                        </SelectItem>
                    </SelectContent>
                </Select>

                <Button
                    v-if="search || roleFilter || deptFilter"
                    variant="ghost"
                    size="sm"
                    @click="resetFilters"
                >
                    <RotateCcw class="mr-1.5 size-3.5" />
                    Clear
                </Button>
            </div>

            <!-- Data table -->
            <DataTable :columns="columns" :paginator="users">
                <template #default="{ rows }">
                    <tr
                        v-for="user in rows"
                        :key="user.id"
                        class="border-b last:border-0 hover:bg-muted/40 transition-colors"
                    >
                        <td class="px-4 py-3 font-medium">{{ user.name }}</td>
                        <td class="px-4 py-3 text-muted-foreground">{{ user.email }}</td>
                        <td class="px-4 py-3">{{ roleLabels[user.role] ?? user.role }}</td>
                        <td class="px-4 py-3 text-muted-foreground">
                            {{ user.department?.code ?? '—' }}
                        </td>
                        <td class="px-4 py-3">
                            <Badge
                                variant="secondary"
                                :class="user.is_active
                                    ? 'bg-emerald-100 text-emerald-800 border-emerald-200'
                                    : 'bg-gray-100 text-gray-600'"
                            >
                                {{ user.is_active ? 'Active' : 'Inactive' }}
                            </Badge>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-1">
                                <Button variant="ghost" size="sm" as-child>
                                    <Link :href="admin.users.edit.url(user.id)">Edit</Link>
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    class="text-muted-foreground hover:text-foreground"
                                    :title="`Reset password for ${user.name}`"
                                    @click="resetPassword(user)"
                                >
                                    <KeyRound class="size-3.5" />
                                </Button>
                                <Button
                                    v-if="user.is_active"
                                    variant="ghost"
                                    size="sm"
                                    class="text-destructive hover:text-destructive"
                                    :title="`Deactivate ${user.name}`"
                                    @click="deactivateUser(user)"
                                >
                                    <UserX class="size-3.5" />
                                </Button>
                            </div>
                        </td>
                    </tr>
                </template>
            </DataTable>
        </div>
    </AdminLayout>
</template>
