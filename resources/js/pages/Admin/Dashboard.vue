<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Users, UserCheck, UserX, ShieldCheck, GraduationCap, Briefcase, BookOpen } from 'lucide-vue-next';
import AdminLayout from '@/layouts/AdminLayout.vue';
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
    CardDescription,
} from '@/components/ui/card';
import admin from '@/routes/admin';

interface UserStats {
    total: number;
    active: number;
    inactive: number;
    by_role: {
        admin: number;
        dean: number;
        program_chair: number;
        faculty: number;
    };
}

interface ActivityRow {
    id: number;
    description: string;
    causer_name: string;
    subject_name: string;
    subject_id: number;
    created_at: string;
}

defineProps<{
    userStats: UserStats;
    recentActivity: ActivityRow[];
}>();

const roleCards = [
    { key: 'admin',         label: 'ACUTIS / Admin',  icon: ShieldCheck,    color: 'text-violet-600'  },
    { key: 'dean',          label: 'Dean',            icon: GraduationCap,  color: 'text-blue-600'    },
    { key: 'program_chair', label: 'Program Chair',   icon: Briefcase,      color: 'text-amber-600'   },
    { key: 'faculty',       label: 'Faculty',         icon: BookOpen,       color: 'text-emerald-600' },
] as const;

// Human-readable action labels from activitylog descriptions
function actionLabel(description: string): string {
    const map: Record<string, string> = {
        'created':                  'Account created',
        'updated':                  'Account updated',
        'User account created':     'Account created',
        'User account updated':     'Account updated',
        'User account deactivated': 'Account deactivated',
        'User password reset':      'Password reset',
    };
    return map[description] ?? description;
}

function actionClass(description: string): string {
    if (description.includes('creat')) return 'text-emerald-700 bg-emerald-50';
    if (description.includes('deactivat')) return 'text-red-700 bg-red-50';
    if (description.includes('password') || description.includes('reset')) return 'text-amber-700 bg-amber-50';
    return 'text-blue-700 bg-blue-50';
}
</script>

<template>
    <AdminLayout>
        <div class="flex flex-col gap-6">
            <!-- Page heading -->
            <div>
                <h2 class="text-xl font-semibold tracking-tight">Admin Dashboard</h2>
                <p class="text-sm text-muted-foreground">Overview of user accounts and recent activity</p>
            </div>

            <!-- Summary cards row -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <Card>
                    <CardHeader class="flex flex-row items-center justify-between pb-2">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Total Users</CardTitle>
                        <Users class="size-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <p class="text-3xl font-bold">{{ userStats.total }}</p>
                        <p class="mt-1 text-xs text-muted-foreground">Registered accounts</p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader class="flex flex-row items-center justify-between pb-2">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Active</CardTitle>
                        <UserCheck class="size-4 text-emerald-500" />
                    </CardHeader>
                    <CardContent>
                        <p class="text-3xl font-bold text-emerald-600">{{ userStats.active }}</p>
                        <p class="mt-1 text-xs text-muted-foreground">Can log in to the system</p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader class="flex flex-row items-center justify-between pb-2">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Inactive</CardTitle>
                        <UserX class="size-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <p class="text-3xl font-bold">{{ userStats.inactive }}</p>
                        <p class="mt-1 text-xs text-muted-foreground">Deactivated accounts</p>
                    </CardContent>
                </Card>
            </div>

            <!-- Role breakdown cards -->
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                <Card v-for="role in roleCards" :key="role.key">
                    <CardHeader class="flex flex-row items-center justify-between pb-2">
                        <CardTitle class="text-sm font-medium text-muted-foreground">{{ role.label }}</CardTitle>
                        <component :is="role.icon" :class="['size-4', role.color]" />
                    </CardHeader>
                    <CardContent>
                        <p class="text-3xl font-bold">{{ userStats.by_role[role.key] }}</p>
                    </CardContent>
                </Card>
            </div>

            <!-- Recent activity -->
            <Card>
                <CardHeader class="flex flex-row items-center justify-between">
                    <div>
                        <CardTitle>Recent User Activity</CardTitle>
                        <CardDescription>Last 10 user account actions</CardDescription>
                    </div>
                    <Link
                        :href="admin.users.index.url()"
                        class="text-sm text-muted-foreground hover:text-foreground"
                    >
                        View all users →
                    </Link>
                </CardHeader>
                <CardContent class="p-0">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b bg-muted/50">
                                    <th class="px-5 py-3 text-left text-xs font-medium uppercase tracking-wide text-muted-foreground">
                                        Action
                                    </th>
                                    <th class="px-5 py-3 text-left text-xs font-medium uppercase tracking-wide text-muted-foreground">
                                        Affected User
                                    </th>
                                    <th class="px-5 py-3 text-left text-xs font-medium uppercase tracking-wide text-muted-foreground">
                                        Performed By
                                    </th>
                                    <th class="px-5 py-3 text-left text-xs font-medium uppercase tracking-wide text-muted-foreground">
                                        When
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="activity in recentActivity"
                                    :key="activity.id"
                                    class="border-b last:border-0 hover:bg-muted/40 transition-colors"
                                >
                                    <td class="px-5 py-3">
                                        <span
                                            :class="['inline-flex rounded-full px-2 py-0.5 text-xs font-medium', actionClass(activity.description)]"
                                        >
                                            {{ actionLabel(activity.description) }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3 font-medium">
                                        <Link
                                            :href="admin.users.edit.url(activity.subject_id)"
                                            class="hover:underline"
                                        >
                                            {{ activity.subject_name }}
                                        </Link>
                                    </td>
                                    <td class="px-5 py-3 text-muted-foreground">
                                        {{ activity.causer_name }}
                                    </td>
                                    <td class="px-5 py-3 text-muted-foreground">
                                        {{ activity.created_at }}
                                    </td>
                                </tr>
                                <tr v-if="recentActivity.length === 0">
                                    <td colspan="4" class="px-5 py-10 text-center text-muted-foreground">
                                        No user activity recorded yet.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AdminLayout>
</template>
