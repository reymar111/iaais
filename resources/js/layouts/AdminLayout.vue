<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { BookOpen, Building2, CalendarDays, ChevronDown, LayoutGrid, LogOut, Settings, Tag, Users } from 'lucide-vue-next';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import FlashMessage from '@/components/FlashMessage.vue';
import NavMain from '@/components/NavMain.vue';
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
import admin from '@/routes/admin';
import { logout } from '@/routes';
import { edit } from '@/routes/profile';
import type { NavItem, User } from '@/types';

const page = usePage();
const user = computed(() => page.props.auth.user as User);
const isOpen = computed(() => page.props.sidebarOpen as boolean);

const navItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: admin.dashboard.url(),
        icon: LayoutGrid,
    },
    {
        title: 'User Management',
        href: admin.users.index.url(),
        icon: Users,
    },
    {
        title: 'Departments',
        href: admin.departments.index.url(),
        icon: Building2,
    },
    {
        title: 'Programs',
        href: admin.programs.index.url(),
        icon: BookOpen,
    },
    {
        title: 'Academic Periods',
        href: admin.academicPeriods.index.url(),
        icon: CalendarDays,
    },
    {
        title: 'Document Categories',
        href: admin.documentCategories.index.url(),
        icon: Tag,
    },
];
</script>

<template>
    <SidebarProvider :default-open="isOpen">
        <Sidebar collapsible="icon" variant="inset">
            <!-- Logo -->
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" as-child>
                            <Link :href="admin.dashboard.url()">
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <!-- Navigation -->
            <SidebarContent>
                <NavMain :items="navItems" label="Administration" />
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

                <!-- User dropdown (right side) -->
                <DropdownMenu>
                    <DropdownMenuTrigger
                        class="flex items-center gap-2 rounded-md px-2 py-1.5 text-sm outline-none hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring"
                    >
                        <div class="hidden text-right sm:grid">
                            <span class="truncate text-sm font-medium leading-tight">{{ user?.name }}</span>
                            <span class="truncate text-xs text-muted-foreground">ACUTIS / Admin</span>
                        </div>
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
