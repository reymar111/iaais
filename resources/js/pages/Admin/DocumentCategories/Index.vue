<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { PlusIcon, SearchIcon } from 'lucide-vue-next';
import { ref, watch } from 'vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import DataTable from '@/components/DataTable.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import admin from '@/routes/admin';

interface DocumentCategory {
    id: number;
    name: string;
    slug: string;
    documents_count: number;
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
    filters: { search?: string };
}>();

const search = ref(props.filters.search ?? '');

watch(search, (val) => {
    router.get(admin.documentCategories.index.url(), { search: val || undefined }, {
        preserveState: true,
        replace: true,
    });
});

const columns = [
    { key: 'name',            label: 'Category Name' },
    { key: 'slug',            label: 'Slug' },
    { key: 'documents_count', label: 'Documents' },
    { key: 'actions',         label: '' },
];

function confirmDelete(cat: DocumentCategory) {
    if (confirm(`Delete category "${cat.name}"? This cannot be undone.`)) {
        router.delete(admin.documentCategories.destroy.url(cat.id), {
            preserveScroll: true,
        });
    }
}
</script>

<template>
    <AdminLayout>
        <div class="space-y-6">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight">Document Categories</h1>
                    <p class="text-sm text-muted-foreground">Manage document category types.</p>
                </div>
                <Button as-child size="sm">
                    <Link :href="admin.documentCategories.create.url()">
                        <PlusIcon class="mr-1.5 size-4" />
                        Add Category
                    </Link>
                </Button>
            </div>

            <!-- Search -->
            <div class="flex items-center gap-2">
                <div class="relative w-64">
                    <SearchIcon class="absolute left-2.5 top-2.5 size-4 text-muted-foreground" />
                    <Input v-model="search" placeholder="Search by name…" class="pl-8" />
                </div>
            </div>

            <!-- Table -->
            <DataTable :columns="columns" :paginator="categories">
                <template #default="{ rows }">
                    <tr
                        v-for="cat in (rows as DocumentCategory[])"
                        :key="cat.id"
                        class="border-b transition-colors hover:bg-muted/40"
                    >
                        <td class="px-4 py-3 text-sm font-medium">{{ cat.name }}</td>
                        <td class="px-4 py-3 font-mono text-xs text-muted-foreground">{{ cat.slug }}</td>
                        <td class="px-4 py-3 text-sm text-muted-foreground">{{ cat.documents_count }}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-2">
                                <Button as-child size="sm" variant="outline">
                                    <Link :href="admin.documentCategories.edit.url(cat.id)">Edit</Link>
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
    </AdminLayout>
</template>
