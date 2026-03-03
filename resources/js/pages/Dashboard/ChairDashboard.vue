<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { CheckCircle2, Clock, FileCheck2, Send } from 'lucide-vue-next';
import AcademicLayout from '@/layouts/AcademicLayout.vue';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import documents from '@/routes/documents';

// ── Types ──────────────────────────────────────────────────────────────────────

interface Stats {
    pending_review: number;
    transmitted: number;
    approved_by_chair: number;
    semester_total: number;
    semester_submitted: number;
    semester_accepted: number;
}

defineProps<{
    stats: Stats;
    activePeriod: string;
    department: string;
}>();
</script>

<template>
    <AcademicLayout>
        <div class="flex flex-col gap-6">

            <!-- Page header -->
            <div>
                <h2 class="text-xl font-semibold tracking-tight">Program Chair Dashboard</h2>
                <p class="mt-1 text-sm text-muted-foreground">{{ department }} — {{ activePeriod }}</p>
            </div>

            <!-- Stat cards -->
            <div class="grid gap-4 sm:grid-cols-3">

                <!-- Pending Review -->
                <Card
                    class="cursor-pointer transition-shadow hover:shadow-md"
                    @click="router.get(documents.index.url({ query: { status: 'submitted' } }))"
                >
                    <CardContent class="flex items-center gap-4 pt-6">
                        <div class="flex size-10 shrink-0 items-center justify-center rounded-full bg-blue-100 text-blue-600">
                            <Clock class="size-5" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-2xl font-bold">{{ stats.pending_review }}</p>
                            <p class="text-xs text-muted-foreground">Pending Review</p>
                        </div>
                        <span
                            v-if="stats.pending_review > 0"
                            class="shrink-0 rounded-full bg-blue-500 px-2 py-0.5 text-xs font-medium text-white"
                        >
                            Action needed
                        </span>
                    </CardContent>
                </Card>

                <!-- Approved — ready to transmit -->
                <Card
                    class="cursor-pointer transition-shadow hover:shadow-md"
                    @click="router.get(documents.index.url({ query: { status: 'approved_by_chair' } }))"
                >
                    <CardContent class="flex items-center gap-4 pt-6">
                        <div class="flex size-10 shrink-0 items-center justify-center rounded-full bg-green-100 text-green-600">
                            <FileCheck2 class="size-5" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-2xl font-bold">{{ stats.approved_by_chair }}</p>
                            <p class="text-xs text-muted-foreground">Approved — Ready to Transmit</p>
                        </div>
                        <span
                            v-if="stats.approved_by_chair > 0"
                            class="shrink-0 rounded-full bg-green-500 px-2 py-0.5 text-xs font-medium text-white"
                        >
                            Transmit
                        </span>
                    </CardContent>
                </Card>

                <!-- Transmitted to Dean -->
                <Card
                    class="cursor-pointer transition-shadow hover:shadow-md"
                    @click="router.get(documents.index.url({ query: { status: 'transmitted' } }))"
                >
                    <CardContent class="flex items-center gap-4 pt-6">
                        <div class="flex size-10 shrink-0 items-center justify-center rounded-full bg-purple-100 text-purple-600">
                            <Send class="size-5" />
                        </div>
                        <div>
                            <p class="text-2xl font-bold">{{ stats.transmitted }}</p>
                            <p class="text-xs text-muted-foreground">Transmitted to Dean</p>
                        </div>
                    </CardContent>
                </Card>

            </div>

            <!-- Semester stats card -->
            <Card>
                <CardHeader class="pb-3">
                    <CardTitle class="text-base">Department Submission Stats</CardTitle>
                    <p class="text-xs text-muted-foreground">{{ activePeriod }}</p>
                </CardHeader>
                <CardContent>
                    <div class="grid gap-6 sm:grid-cols-3">

                        <div class="space-y-1 text-center">
                            <p class="text-3xl font-bold">{{ stats.semester_total }}</p>
                            <p class="text-sm text-muted-foreground">Total Documents</p>
                        </div>

                        <div class="space-y-1 text-center">
                            <p class="text-3xl font-bold text-blue-600">{{ stats.semester_submitted }}</p>
                            <p class="text-sm text-muted-foreground">Submitted (excl. drafts)</p>
                        </div>

                        <div class="space-y-1 text-center">
                            <p class="text-3xl font-bold text-emerald-600">{{ stats.semester_accepted }}</p>
                            <p class="text-sm text-muted-foreground">Accepted by Dean</p>
                        </div>

                    </div>

                    <!-- Progress bar: accepted vs total submitted -->
                    <div v-if="stats.semester_submitted > 0" class="mt-6 space-y-1">
                        <div class="flex justify-between text-xs text-muted-foreground">
                            <span>Acceptance rate</span>
                            <span>
                                {{ Math.round((stats.semester_accepted / stats.semester_submitted) * 100) }}%
                            </span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-muted">
                            <div
                                class="h-full rounded-full bg-emerald-500 transition-all duration-500"
                                :style="{ width: Math.round((stats.semester_accepted / stats.semester_submitted) * 100) + '%' }"
                            />
                        </div>
                    </div>

                </CardContent>
            </Card>

            <!-- Quick action -->
            <div class="flex gap-3">
                <Button
                    variant="outline"
                    size="sm"
                    @click="router.get(documents.index.url())"
                >
                    <CheckCircle2 class="mr-1.5 size-4" />
                    View All Department Documents
                </Button>
            </div>

        </div>
    </AcademicLayout>
</template>
