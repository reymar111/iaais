<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { ChevronLeft } from 'lucide-vue-next';
import { computed, watch } from 'vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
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

interface UserData {
    id: number;
    name: string;
    email: string;
    role: string;
    department_id: number | null;
    is_active: boolean;
    department: Department | null;
}

const props = defineProps<{
    user: UserData;
    departments: Department[];
    roles: Role[];
}>();

const form = useForm({
    name: props.user.name,
    email: props.user.email,
    role: props.user.role,
    department_id: props.user.department_id ?? ('' as string | number),
    is_active: props.user.is_active,
});

const isAdmin = computed(() => form.role === 'admin');

watch(isAdmin, (val: boolean) => {
    if (val) form.department_id = '';
});

function submit() {
    form.put(admin.users.update.url(props.user.id));
}
</script>

<template>
    <AdminLayout>
        <div class="mx-auto max-w-lg">
            <!-- Breadcrumb -->
            <div class="mb-6">
                <Link
                    :href="admin.users.index.url()"
                    class="inline-flex items-center text-sm text-muted-foreground hover:text-foreground"
                >
                    <ChevronLeft class="mr-1 size-4" />
                    Back to User Management
                </Link>
            </div>

            <div class="flex flex-col gap-6">
                <div class="flex items-start justify-between">
                    <div>
                        <h2 class="text-xl font-semibold tracking-tight">Edit User</h2>
                        <p class="text-sm text-muted-foreground">Update account details for {{ user.name }}</p>
                    </div>
                    <Badge
                        variant="secondary"
                        :class="user.is_active
                            ? 'bg-emerald-100 text-emerald-800 border-emerald-200'
                            : 'bg-gray-100 text-gray-600'"
                    >
                        {{ user.is_active ? 'Active' : 'Inactive' }}
                    </Badge>
                </div>

                <form class="flex flex-col gap-5" @submit.prevent="submit">
                    <!-- Name -->
                    <div class="flex flex-col gap-1.5">
                        <Label for="name">Full Name</Label>
                        <Input
                            id="name"
                            v-model="form.name"
                            placeholder="e.g. Juan Dela Cruz"
                            :aria-invalid="!!form.errors.name"
                        />
                        <p v-if="form.errors.name" class="text-xs text-destructive">{{ form.errors.name }}</p>
                    </div>

                    <!-- Email -->
                    <div class="flex flex-col gap-1.5">
                        <Label for="email">Email Address</Label>
                        <Input
                            id="email"
                            v-model="form.email"
                            type="email"
                            :aria-invalid="!!form.errors.email"
                        />
                        <p v-if="form.errors.email" class="text-xs text-destructive">{{ form.errors.email }}</p>
                    </div>

                    <!-- Role -->
                    <div class="flex flex-col gap-1.5">
                        <Label>Role</Label>
                        <Select v-model="form.role">
                            <SelectTrigger :aria-invalid="!!form.errors.role">
                                <SelectValue placeholder="Select a role" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="role in roles" :key="role.value" :value="role.value">
                                    {{ role.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <p v-if="form.errors.role" class="text-xs text-destructive">{{ form.errors.role }}</p>
                    </div>

                    <!-- Department (hidden for admin role) -->
                    <div v-if="!isAdmin" class="flex flex-col gap-1.5">
                        <Label>Department</Label>
                        <Select v-model="form.department_id">
                            <SelectTrigger :aria-invalid="!!form.errors.department_id">
                                <SelectValue placeholder="Select a department" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="dept in departments" :key="dept.id" :value="dept.id">
                                    {{ dept.code }} — {{ dept.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <p v-if="form.errors.department_id" class="text-xs text-destructive">{{ form.errors.department_id }}</p>
                    </div>

                    <!-- Active status toggle -->
                    <div class="flex items-center justify-between rounded-md border px-4 py-3">
                        <div>
                            <p class="text-sm font-medium">Account Status</p>
                            <p class="text-xs text-muted-foreground">
                                Inactive users cannot log in to the system.
                            </p>
                        </div>
                        <button
                            type="button"
                            role="switch"
                            :aria-checked="form.is_active"
                            :class="[
                                'relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors',
                                form.is_active ? 'bg-primary' : 'bg-muted',
                            ]"
                            @click="form.is_active = !form.is_active"
                        >
                            <span
                                :class="[
                                    'pointer-events-none inline-block size-5 rounded-full bg-white shadow-sm transition-transform',
                                    form.is_active ? 'translate-x-5' : 'translate-x-0',
                                ]"
                            />
                        </button>
                    </div>

                    <!-- Actions -->
                    <div class="flex items-center gap-3 pt-2">
                        <Button type="submit" :disabled="form.processing || !form.isDirty">
                            {{ form.processing ? 'Saving…' : 'Save Changes' }}
                        </Button>
                        <Button variant="outline" as-child>
                            <Link :href="admin.users.index.url()">Cancel</Link>
                        </Button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>
