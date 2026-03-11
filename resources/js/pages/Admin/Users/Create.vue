<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { ChevronLeft } from 'lucide-vue-next';
import { computed, watch } from 'vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import admin from '@/routes/admin';

interface Program {
    id: number;
    name: string;
    code: string;
    department_id: number;
}

interface Role {
    value: string;
    label: string;
}

const props = defineProps<{
    programs: Program[];
    roles: Role[];
}>();

const form = useForm({
    name: '',
    email: '',
    password: '',
    role: '',
    program_id: '' as string | number,
});

// Clear program when admin role is selected (admin has no program)
const isAdmin = computed(() => form.role === 'admin');
watch(isAdmin, (val: boolean) => {
    if (val) form.program_id = '';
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
                        <Label for="role">Role</Label>
                        <select
                            id="role"
                            v-model="form.role"
                            required
                            :aria-invalid="!!form.errors.role"
                            class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <option value="">Select a role</option>
                            <option v-for="role in roles" :key="role.value" :value="role.value">
                                {{ role.label }}
                            </option>
                        </select>
                        <p v-if="form.errors.role" class="text-xs text-destructive">{{ form.errors.role }}</p>
                    </div>

                    <!-- Program (hidden for admin role) -->
                    <div v-if="!isAdmin" class="flex flex-col gap-1.5">
                        <Label for="program">Program</Label>
                        <select
                            id="program"
                            v-model="form.program_id"
                            required
                            :aria-invalid="!!form.errors.program_id"
                            class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <option value="">Select a program</option>
                            <option v-for="prog in programs" :key="prog.id" :value="prog.id">
                                {{ prog.code }} — {{ prog.name }}
                            </option>
                        </select>
                        <p v-if="form.errors.program_id" class="text-xs text-destructive">{{ form.errors.program_id }}</p>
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
