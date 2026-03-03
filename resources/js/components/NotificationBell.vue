<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Bell, Check } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

// ── Types ──────────────────────────────────────────────────────────────────────

interface NotificationItem {
    id: string;
    message: string;
    url: string;
    action_type: string | null;
    read: boolean;
    created_at: string;
}

// ── State ──────────────────────────────────────────────────────────────────────

const page = usePage();
const serverCount = computed(() => (page.props.unreadNotificationCount as number) ?? 0);

const notifications = ref<NotificationItem[]>([]);
const loading       = ref(false);
const loaded        = ref(false);
const localUnread   = ref(serverCount.value);

// Keep localUnread in sync when a new Inertia visit updates shared props
// (e.g. after a page navigation that refreshes the count server-side)
import { watch } from 'vue';
watch(serverCount, (val) => { localUnread.value = val; });

// ── Helpers ────────────────────────────────────────────────────────────────────

function csrfToken(): string {
    return (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content ?? '';
}

async function loadNotifications() {
    if (loaded.value) return;
    loading.value = true;
    try {
        const res = await fetch('/notifications', {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        });
        notifications.value = await res.json();
        localUnread.value   = notifications.value.filter((n) => !n.read).length;
    } finally {
        loading.value = false;
        loaded.value  = true;
    }
}

async function handleClick(notification: NotificationItem) {
    if (!notification.read) {
        notification.read = true;
        localUnread.value = Math.max(0, localUnread.value - 1);
        await fetch(`/notifications/${notification.id}/read`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
            credentials: 'same-origin',
        });
    }
    router.get(notification.url);
}

async function markAllRead() {
    notifications.value.forEach((n) => (n.read = true));
    localUnread.value = 0;
    await fetch('/notifications/read-all', {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
        credentials: 'same-origin',
    });
}

// ── Action badge color ─────────────────────────────────────────────────────────

function actionColor(type: string | null): string {
    return (
        ({
            submitted:       'bg-blue-100 text-blue-700',
            resubmitted:     'bg-blue-100 text-blue-700',
            approved:        'bg-green-100 text-green-700',
            transmitted:     'bg-purple-100 text-purple-700',
            accepted:        'bg-emerald-100 text-emerald-700',
            returned_by_chair: 'bg-orange-100 text-orange-700',
            returned_by_dean:  'bg-red-100 text-red-700',
        } as Record<string, string>)[type ?? ''] ?? 'bg-gray-100 text-gray-700'
    );
}
</script>

<template>
    <DropdownMenu @update:open="(open) => open && loadNotifications()">
        <DropdownMenuTrigger as-child>
            <button
                class="relative flex size-9 items-center justify-center rounded-md text-muted-foreground outline-none hover:bg-accent hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring"
                aria-label="Notifications"
            >
                <Bell class="size-4.5" />
                <span
                    v-if="localUnread > 0"
                    class="absolute right-1.5 top-1.5 flex size-4 items-center justify-center rounded-full bg-destructive text-[10px] font-bold leading-none text-destructive-foreground"
                >
                    {{ localUnread > 9 ? '9+' : localUnread }}
                </span>
            </button>
        </DropdownMenuTrigger>

        <DropdownMenuContent align="end" class="w-80 p-0">

            <!-- Header -->
            <div class="flex items-center justify-between border-b px-4 py-2.5">
                <span class="text-sm font-semibold">Notifications</span>
                <Button
                    v-if="localUnread > 0"
                    variant="ghost"
                    size="sm"
                    class="h-7 gap-1 px-2 text-xs text-muted-foreground"
                    @click="markAllRead"
                >
                    <Check class="size-3" />
                    Mark all read
                </Button>
            </div>

            <!-- Loading state -->
            <div v-if="loading" class="flex items-center justify-center py-10">
                <span class="text-xs text-muted-foreground">Loading…</span>
            </div>

            <!-- Empty state -->
            <div
                v-else-if="notifications.length === 0"
                class="flex flex-col items-center gap-2 py-10 text-center"
            >
                <Bell class="size-8 text-muted-foreground/40" />
                <p class="text-xs text-muted-foreground">No notifications yet</p>
            </div>

            <!-- Notification list -->
            <ul v-else class="max-h-96 divide-y overflow-y-auto">
                <li
                    v-for="n in notifications"
                    :key="n.id"
                    class="flex cursor-pointer items-start gap-3 px-4 py-3 transition-colors hover:bg-muted/50"
                    :class="{ 'bg-muted/30': !n.read }"
                    @click="handleClick(n)"
                >
                    <!-- Unread dot -->
                    <span
                        class="mt-1.5 size-2 shrink-0 rounded-full"
                        :class="n.read ? 'bg-transparent' : 'bg-primary'"
                    />

                    <div class="min-w-0 flex-1">
                        <p class="text-xs leading-snug" :class="n.read ? 'text-muted-foreground' : 'font-medium text-foreground'">
                            {{ n.message }}
                        </p>
                        <div class="mt-1 flex items-center gap-1.5">
                            <span
                                v-if="n.action_type"
                                class="inline-flex items-center rounded-full px-1.5 py-0.5 text-[10px] font-medium capitalize"
                                :class="actionColor(n.action_type)"
                            >
                                {{ n.action_type.replace(/_/g, ' ') }}
                            </span>
                            <span class="text-[10px] text-muted-foreground">{{ n.created_at }}</span>
                        </div>
                    </div>
                </li>
            </ul>

        </DropdownMenuContent>
    </DropdownMenu>
</template>
