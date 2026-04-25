<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    BarChart3,
    Bell,
    ChevronDown,
    FileText,
    History,
    LayoutGrid,
    LogOut,
    Settings,
    Tag,
} from 'lucide-vue-next';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import FlashMessage from '@/components/FlashMessage.vue';
import NavMain from '@/components/NavMain.vue';
import NotificationBell from '@/components/NotificationBell.vue';
import UserInfo from '@/components/UserInfo.vue';
import { Toaster } from '@/components/ui/sonner';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarInset,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarProvider,
    SidebarTrigger,
} from '@/components/ui/sidebar';
import activityLogs from '@/routes/activity-logs';
import advisories from '@/routes/advisories';
import documentCategories from '@/routes/document-categories';
import documents from '@/routes/documents';
import { dashboard, logout } from '@/routes';
import { edit } from '@/routes/profile';
import reports from '@/routes/reports';
import type { NavItem, User } from '@/types';

const page = usePage();
const user = computed(() => page.props.auth.user as User);
const isOpen = computed(() => page.props.sidebarOpen as boolean);
const pendingReviewCount = computed(() => (page.props.pendingReviewCount as number) ?? 0);

// Human-readable role labels
const roleLabels: Record<string, string> = {
    admin: 'ACUTIS / Admin',
    dean: 'Dean',
    program_chair: 'Program Chair',
    faculty: 'Faculty',
};
const roleLabel = computed(() => roleLabels[user.value?.role] ?? user.value?.role ?? '');

// Role-aware sidebar navigation
const navItems = computed((): NavItem[] => {
    const role = user.value?.role;

    if (role === 'dean') {
        return [
            { title: 'Dashboard',            href: dashboard.url(),                    icon: LayoutGrid },
            { title: 'Documents',            href: documents.index.url(),               icon: FileText },
            { title: 'Advisories',           href: advisories.index.url(),              icon: Bell },
            { title: 'Document Categories',  href: documentCategories.index.url(),      icon: Tag },
            { title: 'Reports',              href: reports.index.url(),                 icon: BarChart3 },
            { title: 'Activity Logs',        href: activityLogs.index.url(),            icon: History },
        ];
    }

    if (role === 'program_chair') {
        return [
            { title: 'Dashboard',  href: dashboard.url(),       icon: LayoutGrid },
            {
                title: 'Documents',
                href: documents.index.url(),
                icon: FileText,
                badge: pendingReviewCount.value > 0 ? pendingReviewCount.value : undefined,
            },
            { title: 'Advisories', href: advisories.index.url(), icon: Bell },
        ];
    }

    // Faculty
    return [
        { title: 'Dashboard',    href: dashboard.url(),        icon: LayoutGrid },
        { title: 'My Documents', href: documents.index.url(),  icon: FileText },
        { title: 'Advisories',   href: advisories.index.url(), icon: Bell },
    ];
});
</script>

<template>
    <SidebarProvider :default-open="isOpen">
        <Sidebar collapsible="icon" variant="inset">
            <!-- Logo -->
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" as-child>
                            <Link :href="dashboard.url()">
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <!-- Navigation -->
            <SidebarContent>
                <NavMain :items="navItems" label="Navigation" />
            </SidebarContent>

            <!-- Footer -->
            <SidebarFooter>
                <div class="px-3 py-2 text-xs text-sidebar-foreground/40 group-data-[collapsible=icon]:hidden">
                    Saint Louis College of Bulanao
                </div>
            </SidebarFooter>
        </Sidebar>

        <SidebarInset>
            <!-- Top header bar -->
            <header class="flex h-14 shrink-0 items-center justify-between gap-2 border-b border-sidebar-border/70 px-4 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12">
                <div class="flex items-center gap-2">
                    <SidebarTrigger class="-ml-1" />
                    Integrated Academic Affairs Information System
                </div>

                <!-- Right-side header actions -->
                <div class="flex items-center gap-1">
                    <NotificationBell />

                    <!-- User dropdown -->
                    <DropdownMenu>
                        <DropdownMenuTrigger
                            class="flex items-center gap-2 rounded-md px-2 py-1.5 text-sm outline-none hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring"
                        >
                            <UserInfo :user="user" />
                            <ChevronDown class="size-3.5 text-muted-foreground" />
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" class="min-w-56">
                            <DropdownMenuLabel class="p-0 font-normal">
                                <div class="flex items-center gap-2 px-2 py-1.5">
                                    <UserInfo :user="user" :show-email="true" />
                                </div>
                            </DropdownMenuLabel>
                            <DropdownMenuSeparator />
                            <DropdownMenuGroup>
                                <DropdownMenuItem as-child>
                                    <Link :href="edit()" class="flex w-full cursor-pointer items-center">
                                        <Settings class="mr-2 size-4" />
                                        Settings
                                    </Link>
                                </DropdownMenuItem>
                            </DropdownMenuGroup>
                            <DropdownMenuSeparator />
                            <DropdownMenuItem as-child>
                                <Link
                                    :href="logout()"
                                    as="button"
                                    class="flex w-full cursor-pointer items-center"
                                    @click="router.flushAll()"
                                >
                                    <LogOut class="mr-2 size-4" />
                                    Log out
                                </Link>
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </header>

            <!-- Page content -->
            <main class="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <slot />
            </main>
        </SidebarInset>

        <Toaster />
        <FlashMessage />
    </SidebarProvider>
</template>
