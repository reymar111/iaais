<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { ChevronLeft } from 'lucide-vue-next';
import { computed, watch } from 'vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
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

const props = defineProps<{
    departments: Department[];
    roles: Role[];
}>();

const form = useForm({
    name: '',
    email: '',
    password: '',
    role: '',
    department_id: '' as string | number,
});

// Clear department when admin role is selected (admin has no department)
const isAdmin = computed(() => form.role === 'admin');
watch(isAdmin, (val: boolean) => {
    if (val) form.department_id = '';
});

function submit() {
    form.post(admin.users.store.url(), {
        onSuccess: () => form.reset(),
    });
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
                <div>
                    <h2 class="text-xl font-semibold tracking-tight">Add User</h2>
                    <p class="text-sm text-muted-foreground">Create a new IAAIS user account</p>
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
                            placeholder="e.g. jdelacruz@slcb.edu.ph"
                            :aria-invalid="!!form.errors.email"
                        />
                        <p v-if="form.errors.email" class="text-xs text-destructive">{{ form.errors.email }}</p>
                    </div>

                    <!-- Password -->
                    <div class="flex flex-col gap-1.5">
                        <Label for="password">Password</Label>
                        <Input
                            id="password"
                            v-model="form.password"
                            type="password"
                            placeholder="Minimum 8 characters"
                            :aria-invalid="!!form.errors.password"
                        />
                        <p v-if="form.errors.password" class="text-xs text-destructive">{{ form.errors.password }}</p>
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

                    <!-- Actions -->
                    <div class="flex items-center gap-3 pt-2">
                        <Button type="submit" :disabled="form.processing">
                            {{ form.processing ? 'Creating…' : 'Create User' }}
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
