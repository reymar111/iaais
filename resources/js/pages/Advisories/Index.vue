<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { PlusIcon } from 'lucide-vue-next';
import { computed } from 'vue';
import AcademicLayout from '@/layouts/AcademicLayout.vue';
import { Button } from '@/components/ui/button';
import advisoryRoutes from '@/routes/advisories';
import type { User } from '@/types';

interface Advisory {
    id: number;
    title: string;
    content: string;
    is_active: boolean;
    created_at: string;
    poster: { id: number; name: string } | null;
}

interface Paginator {
    data: Advisory[];
    links: { url: string | null; label: string; active: boolean }[];
    current_page: number;
    from: number | null;
    to: number | null;
    total: number;
    last_page: number;
    per_page: number;
}

defineProps<{ advisories: Paginator }>();

const page = usePage();
const user = computed(() => page.props.auth.user as User);
const isDean = computed(() => user.value?.role === 'dean');
</script>

<template>
    <AcademicLayout>
        <div class="space-y-6">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight">Advisories</h1>
                    <p class="text-sm text-muted-foreground">Announcements from the Dean of Academic Affairs.</p>
                </div>
                <Button v-if="isDean" as-child size="sm">
                    <Link :href="advisoryRoutes.create.url()">
                        <PlusIcon class="mr-1.5 size-4" />
                        Post Advisory
                    </Link>
                </Button>
            </div>

            <!-- Empty state -->
            <div v-if="advisories.data.length === 0" class="rounded-lg border border-dashed p-12 text-center">
                <p class="text-sm text-muted-foreground">No advisories have been posted yet.</p>
            </div>

            <!-- Advisory cards -->
            <div v-else class="space-y-4">
                <div
                    v-for="advisory in advisories.data"
                    :key="advisory.id"
                    class="rounded-lg border bg-card p-5 shadow-sm transition-shadow hover:shadow-md"
                >
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex-1 min-w-0">
                            <Link
                                :href="advisoryRoutes.show.url(advisory.id)"
                                class="text-base font-semibold hover:underline line-clamp-1"
                            >
                                {{ advisory.title }}
                            </Link>
                            <p class="mt-1 text-sm text-muted-foreground line-clamp-2">{{ advisory.content }}</p>
                        </div>
                        <Button as-child size="sm" variant="outline" class="shrink-0">
                            <Link :href="advisoryRoutes.show.url(advisory.id)">Read</Link>
                        </Button>
                    </div>
                    <div class="mt-3 flex items-center gap-2 text-xs text-muted-foreground">
                        <span>Posted by {{ advisory.poster?.name ?? 'Dean' }}</span>
                        <span>·</span>
                        <span>{{ advisory.created_at }}</span>
                    </div>
                </div>
            </div>

            <!-- Pagination -->
            <div v-if="advisories.last_page > 1" class="flex justify-center gap-1 pt-2">
                <template v-for="link in advisories.links" :key="link.label">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        class="rounded px-3 py-1 text-sm"
                        :class="link.active
                            ? 'bg-primary text-primary-foreground font-medium'
                            : 'hover:bg-muted'"
                        v-html="link.label"
                    />
                    <span
                        v-else
                        class="rounded px-3 py-1 text-sm text-muted-foreground opacity-50"
                        v-html="link.label"
                    />
                </template>
            </div>
        </div>
    </AcademicLayout>
</template>
