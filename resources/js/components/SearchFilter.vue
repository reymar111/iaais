<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { RotateCcw, SearchIcon } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

interface IdLabel {
    id: number | string;
    label: string;
}

interface Filters {
    search?: string | null;
    category_id?: string | null;
    academic_period_id?: string | null;
    department_id?: string | null;
    program_id?: string | null;
    status?: string | null;
}

const props = defineProps<{
    categories: IdLabel[];
    academicPeriods: IdLabel[];
    departments?: IdLabel[];
    statuses: IdLabel[];
    filters: Filters;
}>();

const emit = defineEmits<{
    change: [filters: Filters];
}>();

const ALL = 'all';

const search     = ref(props.filters.search ?? '');
const categoryId = ref(props.filters.category_id ?? ALL);
const periodId   = ref(props.filters.academic_period_id ?? ALL);
const deptId     = ref(props.filters.department_id ?? props.filters.program_id ?? ALL);
const status     = ref(props.filters.status ?? ALL);

const showDepts = computed(() => (props.departments?.length ?? 0) > 0);
const hasFilters = computed(() =>
    !!(search.value || categoryId.value !== ALL || periodId.value !== ALL || deptId.value !== ALL || status.value !== ALL),
);

function toFilter(val: string): string | null {
    return val === ALL ? null : val;
}

function emitChange() {
    emit('change', {
        search:             search.value || null,
        category_id:        toFilter(categoryId.value),
        academic_period_id: toFilter(periodId.value),
        department_id:      toFilter(deptId.value),
        status:             toFilter(status.value),
    });
}

function resetFilters() {
    search.value     = '';
    categoryId.value = ALL;
    periodId.value   = ALL;
    deptId.value     = ALL;
    status.value     = ALL;
    emitChange();
}

let debounceTimer: ReturnType<typeof setTimeout>;
watch(search, () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(emitChange, 400);
});

watch([categoryId, periodId, deptId, status], emitChange);
</script>

<template>
    <div class="flex flex-wrap items-center gap-3">
        <!-- Text search -->
        <div class="relative min-w-48 flex-1">
            <SearchIcon class="absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
            <Input
                v-model="search"
                placeholder="Search title or description…"
                class="pl-9"
            />
        </div>

        <!-- Category filter -->
        <Select v-model="categoryId">
            <SelectTrigger class="w-44">
                <SelectValue placeholder="All categories" />
            </SelectTrigger>
            <SelectContent>
                <SelectItem :value="ALL">All categories</SelectItem>
                <SelectItem v-for="cat in categories" :key="cat.id" :value="String(cat.id)">
                    {{ cat.label }}
                </SelectItem>
            </SelectContent>
        </Select>

        <!-- Academic period filter -->
        <Select v-model="periodId">
            <SelectTrigger class="w-52">
                <SelectValue placeholder="All periods" />
            </SelectTrigger>
            <SelectContent>
                <SelectItem :value="ALL">All periods</SelectItem>
                <SelectItem v-for="period in academicPeriods" :key="period.id" :value="String(period.id)">
                    {{ period.label }}
                </SelectItem>
            </SelectContent>
        </Select>

        <!-- Department filter — only shown when departments are provided (Dean only) -->
        <Select v-if="showDepts" v-model="deptId">
            <SelectTrigger class="w-52">
                <SelectValue placeholder="All departments" />
            </SelectTrigger>
            <SelectContent>
                <SelectItem :value="ALL">All departments</SelectItem>
                <SelectItem v-for="dept in departments" :key="dept.id" :value="String(dept.id)">
                    {{ dept.label }}
                </SelectItem>
            </SelectContent>
        </Select>

        <!-- Status filter -->
        <Select v-model="status">
            <SelectTrigger class="w-44">
                <SelectValue placeholder="All statuses" />
            </SelectTrigger>
            <SelectContent>
                <SelectItem :value="ALL">All statuses</SelectItem>
                <SelectItem v-for="s in statuses" :key="s.id" :value="String(s.id)">
                    {{ s.label }}
                </SelectItem>
            </SelectContent>
        </Select>

        <!-- Clear filters -->
        <Button v-if="hasFilters" variant="ghost" size="sm" @click="resetFilters">
            <RotateCcw class="mr-1.5 size-3.5" />
            Clear
        </Button>
    </div>
</template>
