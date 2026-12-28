<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';

interface Props {
    class?: string;
}

defineProps<Props>();
</script>

<template>
    <div class="flex aspect-square size-9 items-center justify-center rounded-xl bg-gradient-to-br from-lime-400 to-cyan-400 text-slate-950 shadow-lg shadow-lime-500/30">
        <AppLogoIcon class="size-5 fill-current text-white dark:text-black" />
    </div>
    <div class="ml-1 grid flex-1 text-left text-sm">
        <span class="mb-0.5 truncate font-black leading-none tracking-tight">MyWhoosh<span class="pz-gradient-text">Sync</span></span><span class="truncate text-[10px] font-bold uppercase tracking-[.2em] text-sidebar-foreground/60">Ride · Run · Sync</span>
    </div>
</template>
