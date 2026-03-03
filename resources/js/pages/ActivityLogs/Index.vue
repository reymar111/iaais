<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ExternalLink, History, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import AcademicLayout from '@/layouts/AcademicLayout.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import activityLogs from '@/routes/activity-logs';

// ── Types ──────────────────────────────────────────────────────────────────────

interface ActivityRow {
    id: number;
    log_name: string;
    description: string;
    change_summary: string;
    causer_name: string;
    subject_label: string;
    subject_url: string | null;
    created_at: string;
}

interface UserOption {
    id: number;
    name: string;
}

interface Paginator {
    data: ActivityRow[];
    links: { url: string | null; label: string; active: boolean }[];
    from: number | null;
    to: number | null;
    total: number;
}

const props = defineProps<{
    activities: Paginator;
    users: UserOption[];
    filters: {
        module?: string;
        causer_id?: string;
        description?: string;
        date_from?: string;
        date_to?: string;
    };
}>();

// ── Filter state ───────────────────────────────────────────────────────────────

const module      = ref(props.filters.module      ?? '');
const causerId    = ref(props.filters.causer_id   ?? '');
const actionType  = ref(props.filters.description ?? '');
const dateFrom    = ref(props.filters.date_from   ?? '');
const dateTo      = ref(props.filters.date_to     ?? '');

const hasFilters = computed(
    () => !!(module.value || causerId.value || actionType.value || dateFrom.value || dateTo.value),
);

function applyFilters() {
    router.get(
        activityLogs.index.url(),
        {
            ...(module.value     && { module:       module.value }),
            ...(causerId.value   && { causer_id:    causerId.value }),
            ...(actionType.value && { description:  actionType.value }),
            ...(dateFrom.value   && { date_from:    dateFrom.value }),
            ...(dateTo.value     && { date_to:      dateTo.value }),
        },
        { preserveState: true, replace: true },
    );
}

function clearFilters() {
    module.value     = '';
    causerId.value   = '';
    actionType.value = '';
    dateFrom.value   = '';
    dateTo.value     = '';
    router.get(activityLogs.index.url());
}

// ── Badge helpers ──────────────────────────────────────────────────────────────

function moduleBadge(logName: string): string {
    return (
        ({
            document: 'bg-blue-100 text-blue-700',
            user:     'bg-purple-100 text-purple-700',
        } as Record<string, string>)[logName] ?? 'bg-gray-100 text-gray-700'
    );
}

function moduleLabel(logName: string): string {
    return (
        ({
            document: 'Documents',
            user:     'Users',
        } as Record<string, string>)[logName] ?? logName
    );
}

function actionBadge(desc: string): string {
    return (
        ({
            created: 'bg-green-100 text-green-700',
            updated: 'bg-orange-100 text-orange-700',
            deleted: 'bg-red-100 text-red-700',
        } as Record<string, string>)[desc] ?? 'bg-gray-100 text-gray-700'
    );
}
</script>

<template>
    <AcademicLayout>
        <div class="flex flex-col gap-6">

            <!-- Page header -->
            <div>
                <h2 class="text-xl font-semibold tracking-tight">Activity Logs</h2>
                <p class="mt-1 text-sm text-muted-foreground">Full audit trail of all system activity.</p>
            </div>

            <!-- Filter bar -->
            <Card>
                <CardContent class="flex flex-wrap items-end gap-3 pt-5">

                    <!-- Module -->
                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-medium text-muted-foreground">Module</label>
                        <select
                            v-model="module"
                            class="h-9 rounded-md border border-input bg-background px-3 text-sm shadow-sm focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                            @change="applyFilters"
                        >
                            <option value="">All Modules</option>
                            <option value="document">Documents</option>
                            <option value="user">Users</option>
                        </select>
                    </div>

                    <!-- Actor -->
                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-medium text-muted-foreground">Actor</label>
                        <select
                            v-model="causerId"
                            class="h-9 rounded-md border border-input bg-background px-3 text-sm shadow-sm focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                            @change="applyFilters"
                        >
                            <option value="">All Users</option>
                            <option v-for="u in users" :key="u.id" :value="u.id">{{ u.name }}</option>
                        </select>
                    </div>

                    <!-- Action type -->
                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-medium text-muted-foreground">Action</label>
                        <select
                            v-model="actionType"
                            class="h-9 rounded-md border border-input bg-background px-3 text-sm shadow-sm focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                            @change="applyFilters"
                        >
                            <option value="">All Actions</option>
                            <option value="created">Created</option>
                            <option value="updated">Updated</option>
                        </select>
                    </div>

                    <!-- Date from -->
                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-medium text-muted-foreground">From</label>
                        <input
                            v-model="dateFrom"
                            type="date"
                            class="h-9 rounded-md border border-input bg-background px-3 text-sm shadow-sm focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                            @change="applyFilters"
                        />
                    </div>

                    <!-- Date to -->
                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-medium text-muted-foreground">To</label>
                        <input
                            v-model="dateTo"
                            type="date"
                            class="h-9 rounded-md border border-input bg-background px-3 text-sm shadow-sm focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                            @change="applyFilters"
                        />
                    </div>

                    <!-- Clear filters -->
                    <Button
                        v-if="hasFilters"
                        variant="ghost"
                        size="sm"
                        class="self-end text-muted-foreground"
                        @click="clearFilters"
                    >
                        <X class="mr-1.5 size-4" />
                        Clear
                    </Button>

                </CardContent>
            </Card>

            <!-- Activity table -->
            <Card>
                <CardHeader class="pb-3">
                    <CardTitle class="flex items-center gap-2 text-base">
                        <History class="size-4" />
                        System Activity
                    </CardTitle>
                </CardHeader>
                <CardContent class="p-0">

                    <div v-if="activities.data.length">

                        <!-- Scrollable table -->
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-160 text-sm">
                                <thead>
                                    <tr class="border-b bg-muted/40 text-xs font-medium uppercase tracking-wide text-muted-foreground">
                                        <th class="px-6 py-2 text-left font-medium">Time</th>
                                        <th class="px-4 py-2 text-left font-medium">Actor</th>
                                        <th class="px-4 py-2 text-left font-medium">Module</th>
                                        <th class="px-4 py-2 text-left font-medium">Action</th>
                                        <th class="px-4 py-2 text-left font-medium">Description</th>
                                        <th class="px-4 py-2 text-left font-medium">Subject</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="item in activities.data"
                                        :key="item.id"
                                        class="border-b last:border-0 hover:bg-muted/30"
                                    >
                                        <!-- Timestamp -->
                                        <td class="whitespace-nowrap px-6 py-3 text-xs text-muted-foreground">
                                            {{ item.created_at }}
                                        </td>

                                        <!-- Actor -->
                                        <td class="px-4 py-3 text-sm font-medium">
                                            {{ item.causer_name }}
                                        </td>

                                        <!-- Module badge -->
                                        <td class="px-4 py-3">
                                            <span
                                                class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium"
                                                :class="moduleBadge(item.log_name)"
                                            >
                                                {{ moduleLabel(item.log_name) }}
                                            </span>
                                        </td>

                                        <!-- Action badge -->
                                        <td class="px-4 py-3">
                                            <span
                                                class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium capitalize"
                                                :class="actionBadge(item.description)"
                                            >
                                                {{ item.description }}
                                            </span>
                                        </td>

                                        <!-- Change summary -->
                                        <td class="max-w-xs px-4 py-3 text-xs text-muted-foreground">
                                            <span class="line-clamp-2">{{ item.change_summary }}</span>
                                        </td>

                                        <!-- Subject -->
                                        <td class="px-4 py-3">
                                            <a
                                                v-if="item.subject_url"
                                                class="flex max-w-40 cursor-pointer items-center gap-1 text-xs text-blue-600 hover:underline"
                                                @click="router.get(item.subject_url || '')"
                                            >
                                                <span class="truncate">{{ item.subject_label }}</span>
                                                <ExternalLink class="size-3 shrink-0" />
                                            </a>
                                            <span v-else class="text-xs text-muted-foreground">
                                                {{ item.subject_label }}
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                    </div>

                    <!-- Empty state -->
                    <div v-else class="flex flex-col items-center gap-3 py-16 text-center">
                        <History class="size-12 text-muted-foreground/40" />
                        <div>
                            <p class="text-sm font-medium">No activity found</p>
                            <p class="text-xs text-muted-foreground">
                                {{ hasFilters ? 'Try adjusting your filters.' : 'Activity will appear here once users start using the system.' }}
                            </p>
                        </div>
                        <Button v-if="hasFilters" variant="outline" size="sm" @click="clearFilters">
                            <X class="mr-1.5 size-4" />
                            Clear filters
                        </Button>
                    </div>

                    <!-- Pagination -->
                    <div v-if="activities.total > activities.data.length" class="flex justify-center gap-1 border-t px-6 py-3">
                        <template v-for="link in activities.links" :key="link.label">
                            <button
                                v-if="link.url"
                                class="inline-flex h-8 min-w-8 items-center justify-center rounded-md border px-2 text-sm transition-colors hover:bg-accent"
                                :class="link.active ? 'bg-primary text-primary-foreground border-primary' : 'bg-background'"
                                @click="router.get(link.url)"
                                v-html="link.label"
                            />
                            <span
                                v-else
                                class="flex h-8 min-w-8 items-center justify-center px-2 text-sm text-muted-foreground"
                                v-html="link.label"
                            />
                        </template>
                    </div>

                </CardContent>
            </Card>

            <!-- Result count -->
            <p v-if="activities.total" class="text-xs text-muted-foreground">
                Showing {{ activities.from }}–{{ activities.to }} of {{ activities.total }} log entr{{ activities.total === 1 ? 'y' : 'ies' }}
            </p>

        </div>
    </AcademicLayout>
</template>
