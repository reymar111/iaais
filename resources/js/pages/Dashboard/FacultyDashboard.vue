<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { AlertCircle, CalendarDays, FileText, Plus } from 'lucide-vue-next';
import AcademicLayout from '@/layouts/AcademicLayout.vue';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import documents from '@/routes/documents';

// ── Types ──────────────────────────────────────────────────────────────────────

interface Stats {
    total: number;
    this_semester: number;
}

interface StatusRow {
    value: string;
    label: string;
    color: string;
    count: number;
}

interface RecentDoc {
    id: number;
    title: string;
    status: string;
    status_label: string;
    status_color: string;
    updated_at: string;
    action_needed: string | null;
}

defineProps<{
    stats: Stats;
    byStatus: StatusRow[];
    recentDocs: RecentDoc[];
    activePeriod: string;
}>();

// ── Helpers ────────────────────────────────────────────────────────────────────

function statusBadgeClass(color: string): string {
    return (
        ({
            gray: 'bg-gray-100 text-gray-700',
            blue: 'bg-blue-100 text-blue-700',
            orange: 'bg-orange-100 text-orange-700',
            green: 'bg-green-100 text-green-700',
            purple: 'bg-purple-100 text-purple-700',
            red: 'bg-red-100 text-red-700',
            emerald: 'bg-emerald-100 text-emerald-700',
        } as Record<string, string>)[color] ?? 'bg-gray-100 text-gray-700'
    );
}

function statusBarClass(color: string): string {
    return (
        ({
            gray: 'bg-gray-400',
            blue: 'bg-blue-500',
            orange: 'bg-orange-500',
            green: 'bg-green-500',
            purple: 'bg-purple-500',
            red: 'bg-red-500',
            emerald: 'bg-emerald-500',
        } as Record<string, string>)[color] ?? 'bg-gray-400'
    );
}
</script>

<template>
    <AcademicLayout>
        <div class="flex flex-col gap-6">

            <!-- Page header -->
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 class="text-xl font-semibold tracking-tight">My Documents</h2>
                    <p class="mt-1 text-sm text-muted-foreground">{{ activePeriod }}</p>
                </div>
                <Button size="sm" @click="router.get(documents.create.url())">
                    <Plus class="mr-1.5 size-4" />
                    Upload Document
                </Button>
            </div>

            <!-- Stat cards -->
            <div class="grid gap-4 sm:grid-cols-2">

                <Card>
                    <CardContent class="flex items-center gap-4 pt-6">
                        <div class="flex size-10 shrink-0 items-center justify-center rounded-full bg-blue-100 text-blue-600">
                            <FileText class="size-5" />
                        </div>
                        <div>
                            <p class="text-2xl font-bold">{{ stats.total }}</p>
                            <p class="text-xs text-muted-foreground">Total Submissions</p>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardContent class="flex items-center gap-4 pt-6">
                        <div class="flex size-10 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-indigo-600">
                            <CalendarDays class="size-5" />
                        </div>
                        <div>
                            <p class="text-2xl font-bold">{{ stats.this_semester }}</p>
                            <p class="text-xs text-muted-foreground">This Semester</p>
                        </div>
                    </CardContent>
                </Card>

            </div>

            <div class="grid gap-4 lg:grid-cols-2">

                <!-- Status breakdown -->
                <Card>
                    <CardHeader class="pb-3">
                        <CardTitle class="text-base">Documents by Status</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div v-if="byStatus.length" class="space-y-3">
                            <div v-for="row in byStatus" :key="row.value" class="space-y-1">
                                <div class="flex items-center justify-between text-sm">
                                    <span
                                        class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium"
                                        :class="statusBadgeClass(row.color)"
                                    >
                                        {{ row.label }}
                                    </span>
                                    <span class="font-semibold">{{ row.count }}</span>
                                </div>
                                <div class="h-1.5 overflow-hidden rounded-full bg-muted">
                                    <div
                                        class="h-full rounded-full transition-all duration-500"
                                        :class="statusBarClass(row.color)"
                                        :style="{
                                            width: stats.total > 0
                                                ? Math.round((row.count / stats.total) * 100) + '%'
                                                : '0%'
                                        }"
                                    />
                                </div>
                            </div>
                        </div>
                        <div v-else class="py-8 text-center text-sm text-muted-foreground">
                            No documents submitted yet.
                        </div>
                    </CardContent>
                </Card>

                <!-- Recent documents -->
                <Card>
                    <CardHeader class="pb-3">
                        <CardTitle class="text-base">Recent Documents</CardTitle>
                    </CardHeader>
                    <CardContent class="p-0">
                        <div v-if="recentDocs.length">
                            <div
                                v-for="doc in recentDocs"
                                :key="doc.id"
                                class="flex cursor-pointer flex-col gap-1 border-b px-6 py-3 last:border-0 hover:bg-muted/30"
                                @click="router.get(documents.show.url(doc.id))"
                            >
                                <div class="flex items-start justify-between gap-2">
                                    <p class="truncate text-sm font-medium">{{ doc.title }}</p>
                                    <span
                                        class="shrink-0 rounded-full px-2 py-0.5 text-xs font-medium"
                                        :class="statusBadgeClass(doc.status_color)"
                                    >
                                        {{ doc.status_label }}
                                    </span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <p
                                        v-if="doc.action_needed"
                                        class="flex items-center gap-1 text-xs text-orange-600"
                                    >
                                        <AlertCircle class="size-3 shrink-0" />
                                        {{ doc.action_needed }}
                                    </p>
                                    <span v-else />
                                    <span class="shrink-0 text-xs text-muted-foreground">{{ doc.updated_at }}</span>
                                </div>
                            </div>
                        </div>
                        <div v-else class="px-6 py-12 text-center text-sm text-muted-foreground">
                            No documents yet.
                        </div>
                    </CardContent>
                </Card>

            </div>

            <!-- Action-needed banner -->
            <div
                v-if="recentDocs.some((d) => d.action_needed)"
                class="flex items-center gap-3 rounded-md border border-orange-200 bg-orange-50 px-4 py-3 text-sm text-orange-800"
            >
                <AlertCircle class="size-4 shrink-0 text-orange-600" />
                <span>You have documents that need your attention.</span>
                <Button
                    variant="outline"
                    size="sm"
                    class="ml-auto shrink-0 border-orange-300 bg-white text-orange-700 hover:bg-orange-100"
                    @click="router.get(documents.index.url())"
                >
                    View All
                </Button>
            </div>

        </div>
    </AcademicLayout>
</template>
