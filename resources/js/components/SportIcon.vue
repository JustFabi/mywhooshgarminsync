<script setup lang="ts">
import { computed } from 'vue';

// Original hand-drawn bike / runner glyphs (not MyWhoosh assets or logos),
// in the same spirit as the sport markers.
const props = withDefaults(defineProps<{ sport: 'ride' | 'run' | 'cycling' | 'running'; label?: string }>(), { label: '' });
const isRide = computed(() => props.sport === 'ride' || props.sport === 'cycling');
const text = computed(() => props.label || (isRide.value ? 'Ride' : 'Run'));
</script>

<template>
    <span class="inline-flex shrink-0 items-center" :title="text" role="img" :aria-label="text">
        <!-- Bike: two wheels + simple frame -->
        <svg v-if="isRide" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="size-[1.15em]" aria-hidden="true">
            <circle cx="5.5" cy="16.5" r="3.5" />
            <circle cx="18.5" cy="16.5" r="3.5" />
            <path d="M5.5 16.5 9 9h6l3.5 7.5M9 9 12 16.5h6.5M7.5 6.5H10l1.5 3M15 9l-1-3h-2" />
        </svg>
        <!-- Runner: head, torso, swinging arms and legs -->
        <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="size-[1.15em]" aria-hidden="true">
            <circle cx="15" cy="4" r="2" />
            <path d="M13.5 7 10 11l2.5 3-1 6M10 11l-3.5 1.5M12.5 14l3.5 2 1 4.5M13.5 7l3 2 3 .5M10 11l4-1" />
        </svg>
        <span class="sr-only">{{ text }}</span>
    </span>
</template>
