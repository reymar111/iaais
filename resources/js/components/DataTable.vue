<script setup lang="ts">
import { router } from '@inertiajs/vue3';

interface Column {
    label: string;
    class?: string;
}

interface PaginatorLink {
    url: string | null;
    label: string;
    active: boolean;
}

// eslint-disable-next-line @typescript-eslint/no-explicit-any
type AnyRecord = Record<string, any>;

interface Paginator {
    data: AnyRecord[];
    links: PaginatorLink[];
    current_page: number;
    from: number | null;
    to: number | null;
    total: number;
    last_page: number;
    per_page: number;
}

defineProps<{
    columns: Column[];
    paginator?: Paginator;
}>();

function navigate(url: string | null) {
    if (url) router.get(url, {}, { preserveState: true, preserveScroll: true });
}
</script>

<template>
    <div class="flex flex-col gap-4">
        <div class="rounded-md border">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b bg-muted/50">
                        <th
                            v-for="col in columns"
                            :key="col.label"
                            :class="['px-4 py-3 text-left text-xs font-medium uppercase tracking-wide text-muted-foreground', col.class]"
                        >
                            {{ col.label }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <template v-if="(paginator?.data?.length ?? 0) > 0">
                        <slot :rows="paginator?.data ?? []" />
                    </template>
                    <tr v-else>
                        <td :colspan="columns.length" class="px-4 py-10 text-center text-sm text-muted-foreground">
                            No records found.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Footer: summary + pagination -->
        <div class="flex items-center justify-between px-1">
            <p class="text-sm text-muted-foreground">
                <template v-if="(paginator?.total ?? 0) > 0">
                    Showing <span class="font-medium">{{ paginator?.from }}</span>
                    to <span class="font-medium">{{ paginator?.to }}</span>
                    of <span class="font-medium">{{ paginator?.total }}</span> results
                </template>
                <template v-else>
                    No results
                </template>
            </p>

            <div v-if="(paginator?.last_page ?? 0) > 1" class="flex gap-1">
                <button
                    v-for="link in (paginator?.links ?? [])"
                    :key="link.label"
                    :disabled="!link.url"
                    :class="[
                        'inline-flex h-8 min-w-8 items-center justify-center rounded-md px-2 text-xs transition-colors',
                        link.active
                            ? 'bg-primary text-primary-foreground pointer-events-none'
                            : 'border border-input hover:bg-accent disabled:opacity-40 disabled:cursor-not-allowed',
                    ]"
                    @click="navigate(link.url)"
                >
                    {{ link.label.replace(/<[^>]*>/g, '') }}
                </button>
            </div>
        </div>
    </div>
</template>
