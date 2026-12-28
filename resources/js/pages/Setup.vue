<script setup lang="ts">
import FlashAlert from '@/components/FlashAlert.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem, ConnectionInfo, DeviceSummary } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, Bike, Check, Clock, Footprints, Hand, LoaderCircle, PartyPopper, RefreshCw, Sparkles, Trophy, Watch, Zap } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Props {
    mywhoosh: ConnectionInfo | null;
    garmin: ConnectionInfo | null;
    sportMode: 'ride' | 'run' | 'both';
    devices: DeviceSummary[];
    selectedRide: number | null;
    selectedRun: number | null;
    scheduler: { enabled: boolean; interval_minutes: number; intervals: number[]; last_run_at: string | null; next_run_at: string | null; last_status: string | null; last_message: string | null };
    stats: { total: number; synced: number; pending: number };
}
const props = defineProps<Props>();
const breadcrumbs: BreadcrumbItem[] = [{ title: 'Setup', href: '/setup' }];

const step = ref(1);
const mode = ref<'ride' | 'run' | 'both'>(props.sportMode);
const fetching = ref(false);
const fetched = ref(false);
const steps = ['Your sports', 'MyWhoosh', 'Garmin', 'Devices', 'First sync', 'Auto-sync'];
const progress = computed(() => (step.value / steps.length) * 100);

const mwForm = useForm({ email: props.mywhoosh?.email ?? '', password: '', remember: true });
const gaForm = useForm({ email: props.garmin?.email ?? '', password: '', remember: true });
const rideId = ref<number | null>(props.selectedRide);
const runId = ref<number | null>(props.selectedRun);

function chooseMode(m: 'ride' | 'run' | 'both') {
    mode.value = m;
    router.post(route('setup.sport-mode'), { sport_mode: m }, { preserveState: true, preserveScroll: true });
}
function connect(kind: 'mywhoosh' | 'garmin') {
    const form = kind === 'mywhoosh' ? mwForm : gaForm;
    const url = route(kind === 'mywhoosh' ? 'connections.mywhoosh.connect' : 'connections.garmin.connect');
    form.post(url, {
        preserveScroll: true,
        onSuccess: () => { form.password = ''; step.value = Math.min(6, step.value + 1); },
    });
}
function saveDevice(sport: 'cycling' | 'running', id: number | null) {
    if (!id) return;
    router.post(route('watches.select'), { device_id: id, sport }, { preserveState: true, preserveScroll: true });
}
function firstFetch() {
    fetching.value = true;
    router.post(route('activities.fetch'), { days: 30 }, {
        preserveScroll: true,
        onFinish: () => { fetching.value = false; fetched.value = true; },
    });
}
const schedChoice = ref<number | 'manual'>(props.scheduler.enabled ? props.scheduler.interval_minutes : 'manual');
const schedOptions: { value: number | 'manual'; label: string; blurb: string; recommended?: boolean }[] = [
    { value: 15, label: 'Every 15 min', blurb: 'Fresh in Garmin soon after you finish', recommended: true },
    { value: 30, label: 'Every 30 min', blurb: 'A relaxed pace' },
    { value: 60, label: 'Every hour', blurb: 'Same-day, low-key' },
    { value: 120, label: 'Every 2 hours', blurb: 'Barely-there checking' },
    { value: 'manual', label: 'Manual only', blurb: 'Sync when you press the button' },
];
function chooseSched(v: number | 'manual') {
    schedChoice.value = v;
    router.post(route('scheduler.update'), {
        enabled: v !== 'manual',
        interval_minutes: v === 'manual' ? props.scheduler.interval_minutes : v,
    }, { preserveState: true, preserveScroll: true });
}
const inputCls = 'h-11 w-full rounded-xl border border-input bg-background/70 px-3 text-sm placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring';
</script>

<template>
    <Head title="Setup" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto flex w-full max-w-4xl flex-1 flex-col gap-5 p-4">
            <FlashAlert />
            <section class="pz-hero pz-rise p-6 md:p-10">
                <div class="relative z-10">
                    <p class="flex items-center gap-2 text-xs font-bold uppercase tracking-[.25em] text-lime-300">
                        <Sparkles class="size-4" /> Ride · Run · Sync
                    </p>
                    <h1 class="mt-3 text-4xl font-black leading-none md:text-6xl">
                        Your training,<br /><span class="pz-gradient-text">everywhere it counts.</span>
                    </h1>
                    <p class="mt-4 max-w-xl text-sm text-slate-300 md:text-base">
                        MyWhoosh rides and treadmill runs, delivered to Garmin Connect with the
                        right device identity for each sport. Six quick steps.
                    </p>
                    <div class="mt-6 flex flex-wrap gap-2 text-xs font-semibold">
                        <span class="rounded-full bg-white/10 px-3 py-1.5">{{ props.stats.total }} activities</span>
                        <span class="rounded-full bg-white/10 px-3 py-1.5">{{ props.stats.synced }} synced</span>
                        <span class="rounded-full bg-white/10 px-3 py-1.5">{{ props.stats.pending }} pending</span>
                    </div>
                </div>
            </section>

            <div class="pz-rise pz-rise-1">
                <div class="mb-2 flex justify-between text-[11px] font-bold uppercase tracking-wider text-muted-foreground">
                    <span v-for="(label, i) in steps" :key="label" :class="step === i + 1 ? 'text-primary' : step > i + 1 ? 'text-foreground' : ''">
                        {{ i + 1 }}. {{ label }}
                    </span>
                </div>
                <div class="pz-progress"><div :style="{ width: progress + '%' }" /></div>
            </div>

            <Transition name="pz-step" mode="out-in">
                <section v-if="step === 1" key="s1" class="rounded-3xl border bg-card p-6 shadow-sm">
                    <h2 class="text-2xl font-black">What do you train?</h2>
                    <p class="mt-1 text-sm text-muted-foreground">Pick your arena. You can change this any time.</p>
                    <div class="mt-6 grid gap-4 md:grid-cols-3">
                        <button type="button" class="pz-choice rounded-3xl border p-6 text-left" :class="mode === 'ride' ? 'pz-choice-active' : ''" @click="chooseMode('ride')">
                            <Bike class="size-10 text-primary" /><span class="mt-4 block text-xl font-black">Ride</span>
                            <span class="text-sm text-muted-foreground">Smart trainer sessions</span>
                        </button>
                        <button type="button" class="pz-choice rounded-3xl border p-6 text-left" :class="mode === 'run' ? 'pz-choice-active' : ''" @click="chooseMode('run')">
                            <Footprints class="size-10 text-cyan-400" /><span class="mt-4 block text-xl font-black">Run</span>
                            <span class="text-sm text-muted-foreground">Smart treadmill sessions</span>
                        </button>
                        <button type="button" class="pz-choice rounded-3xl border p-6 text-left" :class="mode === 'both' ? 'pz-choice-active' : ''" @click="chooseMode('both')">
                            <Zap class="size-10 text-amber-400" /><span class="mt-4 block text-xl font-black">Both</span>
                            <span class="text-sm text-muted-foreground">Ride and run, full send</span>
                        </button>
                    </div>
                </section>

                <section v-else-if="step === 2" key="s2" class="rounded-3xl border bg-card p-6 shadow-sm">
                    <h2 class="flex items-center gap-2 text-2xl font-black"><Bike class="text-primary" /> Connect MyWhoosh</h2>
                    <p v-if="props.mywhoosh" class="mt-3 flex items-center gap-2 rounded-2xl bg-primary/10 p-4 text-sm font-semibold">
                        <span class="pz-pulse-dot size-2.5 rounded-full bg-primary" /> Already connected — nothing to redo. Your existing session is preserved.
                    </p>
                    <form v-else class="mt-6 grid gap-3" @submit.prevent="connect('mywhoosh')">
                        <input v-model="mwForm.email" type="email" required placeholder="MyWhoosh email" autocomplete="email" :class="inputCls" />
                        <input v-model="mwForm.password" type="password" required placeholder="Password" autocomplete="current-password" :class="inputCls" />
                        <label class="flex items-center gap-2 text-sm text-muted-foreground"><input v-model="mwForm.remember" type="checkbox" class="size-4" /> Remember password (encrypted on this server only)</label>
                        <Button type="submit" size="lg" :disabled="mwForm.processing">
                            <LoaderCircle v-if="mwForm.processing" class="pz-spin-slow size-4" /> Connect MyWhoosh
                        </Button>
                    </form>
                </section>

                <section v-else-if="step === 3" key="s3" class="rounded-3xl border bg-card p-6 shadow-sm">
                    <h2 class="flex items-center gap-2 text-2xl font-black"><Watch class="text-cyan-400" /> Connect Garmin</h2>
                    <p v-if="props.garmin" class="mt-3 flex items-center gap-2 rounded-2xl bg-primary/10 p-4 text-sm font-semibold">
                        <span class="pz-pulse-dot size-2.5 rounded-full bg-primary" /> Already connected — nothing to redo. Your existing session is preserved.
                    </p>
                    <form v-else class="mt-6 grid gap-3" @submit.prevent="connect('garmin')">
                        <input v-model="gaForm.email" type="email" required placeholder="Garmin email" autocomplete="email" :class="inputCls" />
                        <input v-model="gaForm.password" type="password" required placeholder="Password" autocomplete="current-password" :class="inputCls" />
                        <label class="flex items-center gap-2 text-sm text-muted-foreground"><input v-model="gaForm.remember" type="checkbox" class="size-4" /> Remember password (encrypted on this server only)</label>
                        <p class="text-xs text-muted-foreground">Garmin MFA/2FA is not supported by this login flow.</p>
                        <Button type="submit" size="lg" :disabled="gaForm.processing">
                            <LoaderCircle v-if="gaForm.processing" class="pz-spin-slow size-4" /> Connect Garmin
                        </Button>
                    </form>
                </section>

                <section v-else-if="step === 4" key="s4" class="rounded-3xl border bg-card p-6 shadow-sm">
                    <h2 class="text-2xl font-black">Pick your devices</h2>
                    <p class="mt-1 text-sm text-muted-foreground">Garmin sees the recording device — give each sport its own identity.</p>
                    <div class="mt-6 grid gap-4 md:grid-cols-2">
                        <label v-if="mode !== 'run'" class="grid gap-2 rounded-3xl border p-5">
                            <span class="flex items-center gap-2 font-black"><Bike class="text-primary" /> Ride device</span>
                            <select v-model="rideId" :class="inputCls" @change="saveDevice('cycling', rideId)">
                                <option v-for="d in props.devices" :key="d.id" :value="d.id">{{ d.name }} ({{ d.product_id }})</option>
                            </select>
                        </label>
                        <label v-if="mode !== 'ride'" class="grid gap-2 rounded-3xl border p-5">
                            <span class="flex items-center gap-2 font-black"><Footprints class="text-cyan-400" /> Run device</span>
                            <select v-model="runId" :class="inputCls" @change="saveDevice('running', runId)">
                                <option v-for="d in props.devices" :key="d.id" :value="d.id">{{ d.name }} ({{ d.product_id }})</option>
                            </select>
                        </label>
                    </div>
                    <p class="mt-3 text-xs text-muted-foreground">Saved instantly. Fine-tune any time on the Devices page.</p>
                </section>

                <section v-else-if="step === 5" key="s5" class="rounded-3xl border bg-card p-6 text-center shadow-sm">
                    <Trophy class="mx-auto size-14 text-amber-400" />
                    <h2 class="mt-4 text-3xl font-black">First sync</h2>
                    <p class="mx-auto mt-2 max-w-md text-sm text-muted-foreground">
                        Pull the last 30 days from MyWhoosh, then sync pending activities to Garmin.
                    </p>
                    <div v-if="fetching" class="mx-auto mt-6 max-w-md">
                        <div class="pz-progress"><div style="width: 72%" /></div>
                        <p class="mt-2 flex items-center justify-center gap-2 text-sm font-semibold">
                            <LoaderCircle class="pz-spin-slow size-4" /> Fetching your training…
                        </p>
                    </div>
                    <p v-else-if="fetched" class="mt-6 flex items-center justify-center gap-2 font-black text-primary">
                        <PartyPopper class="size-5" /> Fetch complete — you're ready to roll.
                    </p>
                    <div class="mt-6 flex flex-wrap justify-center gap-3">
                        <Button size="lg" :disabled="fetching" @click="firstFetch">
                            <RefreshCw class="size-4" :class="fetching ? 'pz-spin-slow' : ''" /> Fetch last 30 days
                        </Button>
                        <Button as-child size="lg" variant="secondary"><Link :href="route('activities.index')">Open activities</Link></Button>
                        <Button as-child size="lg" variant="ghost"><Link :href="route('dashboard')">Go to dashboard</Link></Button>
                    </div>
                </section>
                <section v-else key="s6" class="rounded-3xl border bg-card p-6 shadow-sm">
                    <h2 class="flex items-center gap-2 text-2xl font-black"><Clock class="text-primary" /> How often should we check?</h2>
                    <p class="mt-1 text-sm text-muted-foreground">Auto-sync looks for new MyWhoosh activities and sends them to Garmin. Change it any time on the dashboard.</p>
                    <div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <button v-for="o in schedOptions" :key="String(o.value)" type="button" class="pz-choice rounded-3xl border p-5 text-left" :class="schedChoice === o.value ? 'pz-choice-active' : ''" @click="chooseSched(o.value)">
                            <Hand v-if="o.value === 'manual'" class="size-8 text-amber-400" />
                            <Clock v-else class="size-8 text-primary" />
                            <span class="mt-3 flex flex-wrap items-center gap-2 text-lg font-black">{{ o.label }}
                                <span v-if="o.recommended" class="rounded-full bg-primary px-2 py-0.5 text-[11px] font-black uppercase tracking-wide text-primary-foreground">Recommended</span>
                            </span>
                            <span class="text-sm text-muted-foreground">{{ o.blurb }}</span>
                        </button>
                    </div>
                    <p class="mt-4 rounded-2xl bg-primary/10 p-4 text-sm">
                        Safe even mid-ride: checks reuse the stored MyWhoosh token, so there is no login each cycle.
                        A fresh login happens only if the token is rejected — and if the app is in use, that login is
                        refused and the cycle simply skips with backoff. Your ride or run is never kicked.
                    </p>
                    <p class="mt-3 text-xs text-muted-foreground">Saved instantly when you pick. Currently: {{ props.scheduler.enabled ? `every ${props.scheduler.interval_minutes} min` : 'manual only' }}.</p>
                </section>
            </Transition>

            <div class="flex items-center justify-between">
                <Button variant="ghost" :disabled="step === 1" @click="step--"><ArrowLeft class="size-4" /> Back</Button>
                <Link :href="route('dashboard') + '?skip=1'" class="text-xs text-muted-foreground underline">Skip setup</Link>
                <Button v-if="step < 6" size="lg" @click="step++">Continue <ArrowRight class="size-4" /></Button>
                <span v-else class="flex items-center gap-1 text-sm font-black text-primary"><Check class="size-4" /> All set</span>
            </div>
        </div>
    </AppLayout>
</template>
