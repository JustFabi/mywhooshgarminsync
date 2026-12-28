<script setup lang="ts">
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem } from '@/types';
import { Link } from '@inertiajs/vue3';
import { Activity, Github, LayoutGrid, Link2, Moon, Sparkles, Sun, Watch } from 'lucide-vue-next';
import { useAppearance } from '@/composables/useAppearance';
import AppLogo from './AppLogo.vue';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
        icon: LayoutGrid,
    },
    {
        title: 'Activities',
        href: '/activities',
        icon: Activity,
    },
    {
        title: 'Devices',
        href: '/watches',
        icon: Watch,
    },
    {
        title: 'Setup',
        href: '/setup',
        icon: Sparkles,
    },
    {
        title: 'Connections',
        href: '/connections',
        icon: Link2,
    },
];

const { appearance, updateAppearance } = useAppearance();
function toggleTheme() { updateAppearance(appearance.value === 'dark' ? 'light' : 'dark'); }

const footerNavItems: NavItem[] = [
    {
        title: 'Original Go tool',
        href: 'https://github.com/jdelrue/mywoosh2garmin',
        icon: Github,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="route('dashboard')">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <button type="button" class="mx-2 mb-1 flex items-center gap-2 rounded-xl border border-sidebar-border px-3 py-2 text-sm font-semibold text-sidebar-foreground transition hover:bg-sidebar-accent" @click="toggleTheme">
                <Sun v-if="appearance === 'dark'" class="size-4 text-amber-300" />
                <Moon v-else class="size-4 text-cyan-500" />
                {{ appearance === 'dark' ? 'Light mode' : 'Dark mode' }}
            </button>
            <NavFooter :items="footerNavItems" />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
