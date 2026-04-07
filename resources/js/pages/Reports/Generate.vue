<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { FileBarChart2 } from 'lucide-vue-next';
import AcademicLayout from '@/layouts/AcademicLayout.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import reports from '@/routes/reports';

// ── Types ──────────────────────────────────────────────────────────────────────

interface Option { id: number; label?: string; name?: string; code?: string }
interface ReportType { value: string; label: string }

const props = defineProps<{
    academicPeriods: Option[];
    departments: Option[];
    categories: Option[];
    reportTypes: ReportType[];
}>();

// ── Form ───────────────────────────────────────────────────────────────────────

const form = useForm({
    type:    '',
    filters: {
        academic_period_id:   null as number | null,
        department_id:        null as number | null,
        document_category_id: null as number | null,
    },
});


function submit() {
    form.post(reports.store.url());
}

function goToIndex() {
    router.get(reports.index.url());
}
</script>

<template>
    <AcademicLayout>
        <div class="flex flex-col gap-6">

            <!-- Page header -->
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 class="text-xl font-semibold tracking-tight">Generate Report</h2>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Select a report type and apply filters to generate a PDF and Excel file.
                    </p>
                </div>
                <Button variant="outline" size="sm" @click="goToIndex">
                    View Report Archive
                </Button>
            </div>

            <div class="grid gap-6 lg:grid-cols-3">

                <!-- Form card -->
                <Card class="lg:col-span-2">
                    <CardHeader>
                        <CardTitle class="text-base">Report Configuration</CardTitle>
                        <CardDescription>All filters are optional except the report type.</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form class="flex flex-col gap-5" @submit.prevent="submit">

                            <!-- Report type -->
                            <div class="flex flex-col gap-1.5">
                                <Label>Report Type <span class="text-destructive">*</span></Label>
                                <Select v-model="form.type">
                                    <SelectTrigger>
                                        <SelectValue placeholder="Select a report type…" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem
                                            v-for="rt in reportTypes"
                                            :key="rt.value"
                                            :value="rt.value"
                                        >
                                            {{ rt.label }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                <p v-if="form.errors.type" class="text-xs text-destructive">
                                    {{ form.errors.type }}
                                </p>
                            </div>

                            <!-- Academic Period -->
                            <div class="flex flex-col gap-1.5">
                                <Label>Academic Period</Label>
                                <Select
                                    :model-value="form.filters.academic_period_id?.toString() ?? 'all'"
                                    @update:model-value="form.filters.academic_period_id = ($event && $event !== 'all') ? Number($event) : null"
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="All periods" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">All periods</SelectItem>
                                        <SelectItem
                                            v-for="p in academicPeriods"
                                            :key="p.id"
                                            :value="p.id.toString()"
                                        >
                                            {{ p.label }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>

                            <!-- Department -->
                            <div class="flex flex-col gap-1.5">
                                <Label>Department</Label>
                                <Select
                                    :model-value="form.filters.department_id?.toString() ?? 'all'"
                                    @update:model-value="form.filters.department_id = ($event && $event !== 'all') ? Number($event) : null"
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="All departments" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">All departments</SelectItem>
                                        <SelectItem
                                            v-for="d in departments"
                                            :key="d.id"
                                            :value="d.id.toString()"
                                        >
                                            {{ d.code }} — {{ d.name }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>

                            <!-- Document Category -->
                            <div class="flex flex-col gap-1.5">
                                <Label>Document Category</Label>
                                <Select
                                    :model-value="form.filters.document_category_id?.toString() ?? 'all'"
                                    @update:model-value="form.filters.document_category_id = ($event && $event !== 'all') ? Number($event) : null"
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="All categories" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">All categories</SelectItem>
                                        <SelectItem
                                            v-for="c in categories"
                                            :key="c.id"
                                            :value="c.id.toString()"
                                        >
                                            {{ c.name }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>

                            <div class="pt-2">
                                <Button
                                    type="submit"
                                    :disabled="!form.type || form.processing"
                                    class="w-full sm:w-auto"
                                >
                                    <FileBarChart2 class="mr-1.5 size-4" />
                                    {{ form.processing ? 'Generating…' : 'Generate Report' }}
                                </Button>
                            </div>

                        </form>
                    </CardContent>
                </Card>

                <!-- Info card -->
                <Card class="h-fit">
                    <CardHeader>
                        <CardTitle class="text-base">Report Types</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4 text-sm">
                        <div>
                            <p class="font-medium">Document Summary</p>
                            <p class="text-muted-foreground">
                                Counts of all documents broken down by status, category, and department.
                            </p>
                        </div>
                        <div>
                            <p class="font-medium">Submission Compliance</p>
                            <p class="text-muted-foreground">
                                Faculty compliance listing per department — who has submitted documents and who hasn't.
                            </p>
                        </div>
                        <div>
                            <p class="font-medium">Department Report</p>
                            <p class="text-muted-foreground">
                                Per-department breakdown of document counts by status and category.
                            </p>
                        </div>
                        <div>
                            <p class="font-medium">Faculty Submission Checklist</p>
                            <p class="text-muted-foreground">
                                A checklist matrix showing each faculty member against every workflow document category.
                                ✓ = accepted by Dean, ! = submitted/pending, blank = not submitted.
                            </p>
                        </div>
                        <p class="pt-2 text-xs text-muted-foreground">
                            Both PDF and Excel versions are generated automatically.
                        </p>
                    </CardContent>
                </Card>

            </div>
        </div>
    </AcademicLayout>
</template>
