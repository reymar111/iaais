<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { EditIcon, Trash2Icon, ArrowLeftIcon } from 'lucide-vue-next';
import { computed } from 'vue';
import AcademicLayout from '@/layouts/AcademicLayout.vue';
import { Button } from '@/components/ui/button';
import advisories from '@/routes/advisories';
import type { User } from '@/types';

interface Advisory {
    id: number;
    title: string;
    content: string;
    is_active: boolean;
    created_at: string;
    updated_at: string;
    poster: { id: number; name: string } | null;
}

defineProps<{ advisory: Advisory }>();

const page = usePage();
const user = computed(() => page.props.auth.user as User);
const isDean = computed(() => user.value?.role === 'dean');

function confirmDelete(advisory: Advisory) {
    if (confirm(`Delete advisory "${advisory.title}"? This cannot be undone.`)) {
        router.delete(advisories.destroy.url(advisory.id));
    }
}
</script>

<template>
    <AcademicLayout>
        <div class="mx-auto max-w-3xl space-y-6">
            <!-- Back -->
            <Button variant="ghost" size="sm" as-child class="-ml-2">
                <Link :href="advisories.index.url()">
                    <ArrowLeftIcon class="mr-1.5 size-4" />
                    Back to Advisories
                </Link>
            </Button>

            <!-- Content card -->
            <div class="rounded-lg border bg-card p-6 shadow-sm space-y-4">
                <div class="flex items-start justify-between gap-4">
                    <h1 class="text-2xl font-semibold tracking-tight">{{ advisory.title }}</h1>
                    <div v-if="isDean" class="flex items-center gap-2 shrink-0">
                        <Button as-child size="sm" variant="outline">
                            <Link :href="advisories.edit.url(advisory.id)">
                                <EditIcon class="mr-1.5 size-4" />
                                Edit
                            </Link>
                        </Button>
                        <Button size="sm" variant="destructive" @click="confirmDelete(advisory)">
                            <Trash2Icon class="mr-1.5 size-4" />
                            Delete
                        </Button>
                    </div>
                </div>

                <div class="flex items-center gap-2 text-xs text-muted-foreground border-b pb-4">
                    <span>Posted by {{ advisory.poster?.name ?? 'Dean' }}</span>
                    <span>·</span>
                    <span>{{ advisory.created_at }}</span>
                    <span v-if="advisory.created_at !== advisory.updated_at">
                        · Updated {{ advisory.updated_at }}
                    </span>
                </div>

                <div class="prose prose-sm max-w-none text-sm leading-relaxed whitespace-pre-wrap">
                    {{ advisory.content }}
                </div>
            </div>
        </div>
    </AcademicLayout>
</template>
