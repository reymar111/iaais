<script setup lang="ts">
import {
    ArrowUpRight,
    CheckCircle2,
    RefreshCw,
    RotateCcw,
    Send,
    ShieldCheck,
} from 'lucide-vue-next';
import StatusBadge from '@/components/StatusBadge.vue';

interface Actor {
    id: number;
    name: string;
}

interface WorkflowEntry {
    id: number;
    action: string;
    from_status: string | null;
    from_label: string | null;
    to_status: string;
    to_label: string;
    to_color: string;
    remarks: string | null;
    created_at: string;
    actor: Actor | null;
}

defineProps<{
    workflows: WorkflowEntry[];
}>();

// Map action → icon component
const ACTION_ICONS: Record<string, unknown> = {
    submitted:        Send,
    resubmitted:      RefreshCw,
    approved:         CheckCircle2,
    return_by_chair:  RotateCcw,
    returned:         RotateCcw,
    transmitted:      ArrowUpRight,
    accepted:         ShieldCheck,
    return_by_dean:   RotateCcw,
};

function iconFor(action: string): unknown {
    return ACTION_ICONS[action] ?? Send;
}

// Map action → a human-readable verb
const ACTION_LABELS: Record<string, string> = {
    submitted:       'Submitted',
    resubmitted:     'Resubmitted',
    approved:        'Approved',
    return_by_chair: 'Returned by Chair',
    returned:        'Returned',
    transmitted:     'Transmitted',
    accepted:        'Accepted',
    return_by_dean:  'Returned by Dean',
};

function labelFor(action: string): string {
    return ACTION_LABELS[action] ?? action;
}
</script>

<template>
    <div class="relative flex flex-col">

        <!-- Empty state -->
        <p v-if="!workflows.length" class="text-sm text-muted-foreground">
            No workflow activity yet.
        </p>

        <div
            v-for="(entry, i) in workflows"
            :key="entry.id"
            class="relative flex gap-3 pb-6 last:pb-0"
        >
            <!-- Vertical connecting line (hidden on last item) -->
            <div
                v-if="i < workflows.length - 1"
                class="absolute left-3.5 top-8 bottom-0 w-px bg-border"
            />

            <!-- Icon bubble -->
            <div
                class="relative z-10 flex size-7 shrink-0 items-center justify-center rounded-full border bg-muted"
            >
                <component :is="iconFor(entry.action)" class="size-3.5 text-muted-foreground" />
            </div>

            <!-- Content -->
            <div class="min-w-0 flex-1 pt-0.5">
                <!-- Header row: actor + timestamp -->
                <div class="flex items-start justify-between gap-2">
                    <span class="text-sm font-medium leading-tight">
                        {{ labelFor(entry.action) }}
                        <span class="font-normal text-muted-foreground">
                            by {{ entry.actor?.name ?? 'System' }}
                        </span>
                    </span>
                    <span class="shrink-0 text-xs text-muted-foreground whitespace-nowrap">
                        {{ entry.created_at }}
                    </span>
                </div>

                <!-- Status transition -->
                <div class="mt-1 flex flex-wrap items-center gap-1.5 text-xs text-muted-foreground">
                    <span v-if="entry.from_label">{{ entry.from_label }}</span>
                    <span v-if="entry.from_label">→</span>
                    <StatusBadge
                        :status="entry.to_status"
                        :label="entry.to_label"
                        :color="entry.to_color"
                    />
                </div>

                <!-- Remarks -->
                <blockquote
                    v-if="entry.remarks"
                    class="mt-2 rounded-md border-l-2 border-muted-foreground/30 bg-muted px-3 py-1.5 text-sm italic text-muted-foreground"
                >
                    {{ entry.remarks }}
                </blockquote>
            </div>
        </div>

    </div>
</template>
