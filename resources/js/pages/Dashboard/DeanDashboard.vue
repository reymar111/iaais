<script setup lang="ts">
import { computed } from 'vue';
import { router } from '@inertiajs/vue3';
import { Bar } from 'vue-chartjs';
import {
    Chart as ChartJS,
    CategoryScale,
    LinearScale,
    BarElement,
    Title,
    Tooltip,
} from 'chart.js';
import {
    CalendarDays,
    CheckCircle2,
    Clock,
    FileText,
    RotateCcw,
    TrendingUp,
} from 'lucide-vue-next';
import AcademicLayout from '@/layouts/AcademicLayout.vue';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import documents from '@/routes/documents';

ChartJS.register(CategoryScale, LinearScale, BarElement, Title, Tooltip);

// ── Types ──────────────────────────────────────────────────────────────────────

interface Stats {
    total_docs: number;
    semester_docs: number;
    transmitted: number;
    accepted: number;
    returned_by_dean: number;
    compliance_pct: number;
    total_faculty: number;
    submitted_faculty: number;
}

interface ActivityItem {
    id: number;
    actor: string;
    action: string;
    document_title: string;
    document_id: number;
    to_status: string | null;
    remarks: string | null;
    created_at: string;
}

interface DeptBar {
    name: string;
    label: string;
    count: number;
}

const props = defineProps<{
    stats: Stats;
    recentActivity: ActivityItem[];
    byDepartment: DeptBar[];
    byProgram: DeptBar[];
    activePeriod: string;
}>();

// ── Charts ─────────────────────────────────────────────────────────────────────

function makeChartData(items: DeptBar[], color: string) {
    return computed(() => ({
        labels: items.map((d: DeptBar) => d.name),
        datasets: [
            {
                label: 'Documents',
                data: items.map((d: DeptBar) => d.count),
                backgroundColor: color,
                borderRadius: 4,
            },
        ],
    }));
}

function makeChartOptions(items: DeptBar[]) {
    return {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    title: (ctx: { dataIndex: number; label: string }[]) =>
                        items[ctx[0].dataIndex]?.label ?? ctx[0].label,
                },
            },
        },
        scales: {
            y: { beginAtZero: true, ticks: { precision: 0 } },
        },
    };
}

const deptChartData    = makeChartData(props.byDepartment, '#6366f1');
const deptChartOptions = makeChartOptions(props.byDepartment);

const programChartData    = makeChartData(props.byProgram, '#3b82f6');
const programChartOptions = makeChartOptions(props.byProgram);

// ── Helpers ────────────────────────────────────────────────────────────────────

function actionLabel(action: string): string {
    return (
        ({
            submitted: 'Submitted',
            approved: 'Approved',
            returned: 'Returned',
            transmitted: 'Transmitted',
            accepted: 'Accepted',
            resubmitted: 'Resubmitted',
        } as Record<string, string>)[action] ?? action
    );
}

function actionBadgeClass(action: string): string {
    return (
        ({
            submitted: 'bg-blue-100 text-blue-700',
            approved: 'bg-green-100 text-green-700',
            returned: 'bg-orange-100 text-orange-700',
            transmitted: 'bg-purple-100 text-purple-700',
            accepted: 'bg-emerald-100 text-emerald-700',
            resubmitted: 'bg-blue-100 text-blue-700',
        } as Record<string, string>)[action] ?? 'bg-gray-100 text-gray-700'
    );
}
</script>

<template>
    <AcademicLayout>
        <div class="flex flex-col gap-6">

            <!-- Page header -->
            <div>
                <h2 class="text-xl font-semibold tracking-tight">Dean Dashboard</h2>
                <p class="mt-1 text-sm text-muted-foreground">{{ activePeriod }}</p>
            </div>

            <!-- Stat cards -->
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">

                <Card>
                    <CardContent class="flex items-center gap-4 pt-6">
                        <div class="flex size-10 shrink-0 items-center justify-center rounded-full bg-blue-100 text-blue-600">
                            <FileText class="size-5" />
                        </div>
                        <div>
                            <p class="text-2xl font-bold">{{ stats.total_docs }}</p>
                            <p class="text-xs text-muted-foreground">Total Documents</p>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardContent class="flex items-center gap-4 pt-6">
                        <div class="flex size-10 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-indigo-600">
                            <CalendarDays class="size-5" />
                        </div>
                        <div>
                            <p class="text-2xl font-bold">{{ stats.semester_docs }}</p>
                            <p class="text-xs text-muted-foreground">This Semester</p>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardContent class="flex items-center gap-4 pt-6">
                        <div class="flex size-10 shrink-0 items-center justify-center rounded-full bg-purple-100 text-purple-600">
                            <Clock class="size-5" />
                        </div>
                        <div>
                            <p class="text-2xl font-bold">{{ stats.transmitted }}</p>
                            <p class="text-xs text-muted-foreground">Pending Acceptance</p>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardContent class="flex items-center gap-4 pt-6">
                        <div class="flex size-10 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                            <CheckCircle2 class="size-5" />
                        </div>
                        <div>
                            <p class="text-2xl font-bold">{{ stats.accepted }}</p>
                            <p class="text-xs text-muted-foreground">Accepted</p>
                        </div>
                    </CardContent>
                </Card>

            </div>

            <!-- Compliance + Chart row -->
            <div class="grid gap-4 lg:grid-cols-3">

                <!-- Compliance card -->
                <Card>
                    <CardHeader class="pb-3">
                        <CardTitle class="flex items-center gap-2 text-base">
                            <TrendingUp class="size-4" />
                            Submission Compliance
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="text-center">
                            <p class="text-5xl font-bold text-blue-600">{{ stats.compliance_pct }}%</p>
                            <p class="mt-2 text-sm text-muted-foreground">
                                {{ stats.submitted_faculty }} of {{ stats.total_faculty }} faculty submitted
                            </p>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-muted">
                            <div
                                class="h-full rounded-full bg-blue-500 transition-all duration-500"
                                :style="{ width: stats.compliance_pct + '%' }"
                            />
                        </div>
                        <div class="flex items-center justify-between text-xs text-muted-foreground">
                            <span>Total faculty: {{ stats.total_faculty }}</span>
                            <span class="flex items-center gap-1 text-red-500">
                                <RotateCcw class="size-3" />
                                Returned: {{ stats.returned_by_dean }}
                            </span>
                        </div>
                    </CardContent>
                </Card>

                <!-- Bar chart: docs per department -->
                <Card class="lg:col-span-2">
                    <CardHeader class="pb-3">
                        <CardTitle class="text-base">Documents per Department</CardTitle>
                        <p class="text-xs text-muted-foreground">Current semester only</p>
                    </CardHeader>
                    <CardContent>
                        <div style="height: 200px">
                            <Bar :data="deptChartData" :options="deptChartOptions" />
                        </div>
                    </CardContent>
                </Card>

            </div>

            <!-- Program chart row -->
            <Card>
                <CardHeader class="pb-3">
                    <CardTitle class="text-base">Documents per Program</CardTitle>
                    <p class="text-xs text-muted-foreground">Current semester only</p>
                </CardHeader>
                <CardContent>
                    <div style="height: 220px">
                        <Bar :data="programChartData" :options="programChartOptions" />
                    </div>
                </CardContent>
            </Card>

            <!-- Recent Activity -->
            <Card>
                <CardHeader class="pb-3">
                    <CardTitle class="text-base">Recent Workflow Activity</CardTitle>
                </CardHeader>
                <CardContent class="p-0">

                    <div v-if="recentActivity.length">
                        <div
                            v-for="item in recentActivity"
                            :key="item.id"
                            class="flex cursor-pointer items-start gap-3 border-b px-6 py-3 last:border-0 hover:bg-muted/30"
                            @click="router.get(documents.show.url(item.document_id))"
                        >
                            <span
                                class="mt-0.5 inline-flex shrink-0 items-center rounded-full px-2 py-0.5 text-xs font-medium"
                                :class="actionBadgeClass(item.action)"
                            >
                                {{ actionLabel(item.action) }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium">{{ item.document_title }}</p>
                                <p class="text-xs text-muted-foreground">
                                    {{ item.actor }}
                                    <span v-if="item.to_status"> → {{ item.to_status }}</span>
                                </p>
                                <p v-if="item.remarks" class="mt-0.5 truncate text-xs italic text-muted-foreground">
                                    "{{ item.remarks }}"
                                </p>
                            </div>
                            <span class="shrink-0 whitespace-nowrap text-xs text-muted-foreground">{{ item.created_at }}</span>
                        </div>
                    </div>

                    <div v-else class="py-12 text-center text-sm text-muted-foreground">
                        No workflow activity yet.
                    </div>

                </CardContent>
            </Card>

        </div>
    </AcademicLayout>
</template>
