<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { PlusIcon, SearchIcon } from 'lucide-vue-next';
import { ref, watch } from 'vue';
import AcademicLayout from '@/layouts/AcademicLayout.vue';
import DataTable from '@/components/DataTable.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import documentCategories from '@/routes/document-categories';

interface DocumentCategory {
    id: number;
    name: string;
    slug: string;
    section: string;
    requires_workflow: boolean;
    documents_count: number;
}

interface SectionOption {
    value: string;
    label: string;
}

interface Paginator {
    data: DocumentCategory[];
    links: { url: string | null; label: string; active: boolean }[];
    current_page: number;
    from: number | null;
    to: number | null;
    total: number;
    last_page: number;
    per_page: number;
}

const props = defineProps<{
    categories: Paginator;
    filters: { search?: string; section?: string };
    sections: SectionOption[];
}>();

const search  = ref(props.filters.search ?? '');
const section = ref(props.filters.section ?? '');

function applyFilters() {
    router.get(documentCategories.index.url(), {
        search:  search.value  || undefined,
        section: (section.value && section.value !== 'all') ? section.value : undefined,
    }, { preserveState: true, replace: true });
}

watch(search,  applyFilters);
watch(section, applyFilters);

const columns = [
    { key: 'name',              label: 'Category Name' },
    { key: 'section',           label: 'Section',          class: 'w-72' },
    { key: 'requires_workflow', label: 'Type',             class: 'w-32' },
    { key: 'documents_count',   label: 'Documents',        class: 'w-24' },
    { key: 'actions',           label: '',                 class: 'w-32' },
];

function confirmDelete(cat: DocumentCategory) {
    if (confirm(`Delete category "${cat.name}"? This cannot be undone.`)) {
        router.delete(documentCategories.destroy.url(cat.id), {
            preserveScroll: true,
        });
    }
}
</script>

<template>
    <AcademicLayout>
        <div class="space-y-6">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight">Document Categories</h1>
                    <p class="text-sm text-muted-foreground">Manage document category types and their sections.</p>
                </div>
                <Button as-child size="sm">
                    <Link :href="documentCategories.create.url()">
                        <PlusIcon class="mr-1.5 size-4" />
                        Add Category
                    </Link>
                </Button>
            </div>

            <!-- Filters -->
            <div class="flex items-center gap-2">
                <div class="relative w-64">
                    <SearchIcon class="absolute left-2.5 top-2.5 size-4 text-muted-foreground" />
                    <Input v-model="search" placeholder="Search by name…" class="pl-8" />
                </div>
                <Select v-model="section">
                    <SelectTrigger class="w-72">
                        <SelectValue placeholder="Filter by section…" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">All Sections</SelectItem>
                        <SelectItem
                            v-for="s in sections"
                            :key="s.value"
                            :value="s.value"
                        >
                            {{ s.label }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </div>

            <!-- Table -->
            <DataTable :columns="columns" :paginator="categories">
                <template #default="{ rows }">
                    <tr
                        v-for="cat in (rows as DocumentCategory[])"
                        :key="cat.id"
                        class="border-b transition-colors hover:bg-muted/40"
                    >
                        <td class="px-4 py-3">
                            <div class="text-sm font-medium">{{ cat.name }}</div>
                            <div class="font-mono text-xs text-muted-foreground">{{ cat.slug }}</div>
                        </td>
                        <td class="px-4 py-3 text-sm text-muted-foreground">
                            {{ sections.find((s) => s.value === cat.section)?.label ?? cat.section }}
                        </td>
                        <td class="px-4 py-3">
                            <span
                                class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium"
                                :class="cat.requires_workflow
                                    ? 'bg-emerald-100 text-emerald-700'
                                    : 'bg-slate-100 text-slate-600'"
                            >
                                {{ cat.requires_workflow ? 'Workflow (+)' : 'Repository' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-sm text-muted-foreground">{{ cat.documents_count }}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-2">
                                <Button as-child size="sm" variant="outline">
                                    <Link :href="documentCategories.edit.url(cat.id)">Edit</Link>
                                </Button>
                                <Button
                                    size="sm"
                                    variant="destructive"
                                    @click="confirmDelete(cat)"
                                >
                                    Delete
                                </Button>
                            </div>
                        </td>
                    </tr>
                </template>
            </DataTable>
        </div>
    </AcademicLayout>
</template>
