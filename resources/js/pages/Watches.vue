<script setup lang="ts">
import FlashAlert from '@/components/FlashAlert.vue';
import SportIcon from '@/components/SportIcon.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem, DeviceSummary } from '@/types';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Check, Search, Watch } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Props {
    devices: DeviceSummary[];
    selected: number | null;
    selectedRide: number | null;
    selectedRun: number | null;
    sport: 'ride' | 'run';
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Devices', href: '/watches' }];

const query = ref('');

/** Which picker the catalog grid applies to: ride or run device. */
const picker = ref<'ride' | 'run'>(props.sport);

const rideDevice = computed(() => props.devices.find((d) => d.id === props.selectedRide) ?? null);
const runDevice = computed(() => props.devices.find((d) => d.id === props.selectedRun) ?? null);

/** Optional brand filter chips. */
const familyFilter = ref<string | null>(null);

const families = computed(() => {
    const names = props.devices.map((d) => d.name);
    const set = new Set(names.map((n) => n.split(' ').slice(0, 2).join(' ')));
    return Array.from(set).sort();
});

const filtered = computed(() =>
    props.devices.filter(
        (d) =>
            d.name.toLowerCase().includes(query.value.toLowerCase()) &&
            (familyFilter.value === null || d.name.startsWith(familyFilter.value)),
    ),
);

function select(device: DeviceSummary) {
    const form = useForm({
        device_id: device.id,
        sport: picker.value === 'ride' ? 'cycling' : 'running',
    });
    form.post(route('watches.select'), {
        preserveState: true,
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Devices" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="pz-rise flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <FlashAlert />

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold">Spoof devices</h2>
                    <p class="text-sm text-muted-foreground">
                        Garmin Connect sees the recording device. Rides and runs each get their
                        own spoof device — pick one for each below. Selections are saved and
                        apply to every sync afterwards.
                    </p>
                </div>

                <div class="relative">
                    <Search class="absolute left-2.5 top-2.5 size-4 text-muted-foreground" />
                    <Input v-model="query" placeholder="Filter…" class="w-56 pl-8" />
                </div>
            </div>

            <div class="grid gap-3 md:grid-cols-2">
                <button
                    id="ride-picker"
                    type="button"
                    class="rounded-xl border p-4 text-left transition hover:border-ring hover:bg-accent/50"
                    :class="picker === 'ride' ? 'border-ring ring-ring ring-1' : ''"
                    @click="picker = 'ride'"
                >
                    <span class="flex items-center gap-2 text-xs font-medium uppercase tracking-wide text-muted-foreground"><SportIcon sport="ride" label="Ride device" class="text-xl text-primary" /> device</span>
                    <span class="mt-1 block break-words text-base font-semibold leading-tight">{{ rideDevice ? rideDevice.name : 'Not picked' }}</span>
                    <span class="text-xs text-muted-foreground">
                        {{ rideDevice ? 'product ' + rideDevice.product_id + ' — synced rides pretend to be recorded by this device' : 'Pick from the catalog below' }}
                    </span>
                </button>
                <button
                    id="run-picker"
                    type="button"
                    class="rounded-xl border p-4 text-left transition hover:border-ring hover:bg-accent/50"
                    :class="picker === 'run' ? 'border-ring ring-ring ring-1' : ''"
                    @click="picker = 'run'"
                >
                    <span class="flex items-center gap-2 text-xs font-medium uppercase tracking-wide text-muted-foreground"><SportIcon sport="run" label="Run device" class="text-xl text-cyan-400" /> device</span>
                    <span class="mt-1 block break-words text-base font-semibold leading-tight">{{ runDevice ? runDevice.name : 'Not picked' }}</span>
                    <span class="text-xs text-muted-foreground">
                        {{ runDevice ? 'product ' + runDevice.product_id + ' — synced runs pretend to be recorded by this device' : 'Pick from the catalog below' }}
                    </span>
                </button>
            </div>

            <p class="flex flex-wrap items-center gap-1.5 text-sm">
                Picking for:
                <SportIcon v-if="picker === 'ride'" sport="ride" label="Ride device" class="text-xl text-primary" />
                <SportIcon v-else sport="run" label="Run device" class="text-xl text-cyan-400" />
                <strong>device</strong>
                — click a device in the catalog to save it.
            </p>

            <div class="flex flex-wrap gap-1.5">
                <button
                    class="rounded-full border px-3 py-1 text-xs transition"
                    :class="familyFilter === null ? 'bg-primary text-primary-foreground' : 'hover:bg-accent'"
                    @click="familyFilter = null"
                >
                    All ({{ props.devices.length }})
                </button>
                <button
                    v-for="family in families"
                    :key="family"
                    class="rounded-full border px-3 py-1 text-xs transition"
                    :class="familyFilter === family ? 'bg-primary text-primary-foreground' : 'hover:bg-accent'"
                    @click="familyFilter = family"
                >
                    {{ family }}
                </button>
            </div>

            <div class="grid gap-3 md:grid-cols-2 lg:grid-cols-3">
                <button
                    v-for="device in filtered"
                    :key="device.id"
                    class="relative flex items-start gap-3 rounded-xl border p-4 text-left transition hover:border-ring hover:bg-accent/50"
                    :class="(picker === 'ride' ? props.selectedRide : props.selectedRun) === device.id ? 'border-ring ring-ring ring-1' : ''"
                    type="button"
                    @click="select(device)"
                >
                    <Watch
                        class="mt-0.5 size-4 shrink-0"
                        :class="props.selectedRide === device.id || props.selectedRun === device.id ? 'text-primary' : 'text-muted-foreground'"
                    />

                    <span class="min-w-0">
                        <span class="block break-words text-sm font-medium leading-tight">{{ device.name }}</span>
                        <span class="text-xs text-muted-foreground">product {{ device.product_id }}</span>
                        <span v-if="props.selectedRide === device.id" class="ml-2 inline-flex rounded-full border px-2 py-0.5 text-sm text-primary"><SportIcon sport="ride" label="Selected ride device" /></span>
                        <span v-if="props.selectedRun === device.id" class="ml-2 inline-flex rounded-full border px-2 py-0.5 text-sm text-cyan-400"><SportIcon sport="run" label="Selected run device" /></span>
                    </span>

                    <Check
                        v-if="(picker === 'ride' ? props.selectedRide : props.selectedRun) === device.id"
                        class="absolute right-3 top-3 size-4 text-primary"
                    />
                </button>
            </div>

            <p class="text-xs text-muted-foreground">
                Selections apply to every sync afterwards (rides use the ride device, runs the
                run device). Already-synced activities keep the device they were synced with;
                use the per-activity "fix" action to rewrite its FIT.
            </p>
        </div>
    </AppLayout>
</template>
