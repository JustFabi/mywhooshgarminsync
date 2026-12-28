<script setup lang="ts">
import FlashAlert from '@/components/FlashAlert.vue';
import SportIcon from '@/components/SportIcon.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';
import type { ActivitySummary, BreadcrumbItem, ConnectionInfo, DeviceSummary } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { fullDate, km } from '@/lib/format';
import { ArrowRight, Bike, CircleOff, Clock, Footprints, Inbox, Link2, Play, Sparkles, Watch, Zap } from 'lucide-vue-next';

interface Props {
    stats: { total: number; pending: number; synced: number; failed: number };
    mywhoosh: ConnectionInfo | null;
    garmin: ConnectionInfo | null;
    watch: DeviceSummary | null;
    rideDevice: DeviceSummary | null;
    runDevice: DeviceSummary | null;
    recent: ActivitySummary[];
    scheduler: { enabled: boolean; interval_minutes: number; intervals: number[]; last_run_at: string | null; next_run_at: string | null; last_status: string | null; last_message: string | null };
    bySport: Record<string, { label: string; count: number; synced: number; distance_km: number; duration_seconds: number; recent: ActivitySummary[]; device?: string | null }>;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Dashboard', href: '/dashboard' }];
const schedForm = useForm({ enabled: props.scheduler.enabled, interval_minutes: props.scheduler.interval_minutes });
const saveScheduler = () => schedForm.post(route('scheduler.update'), { preserveScroll: true });
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <FlashAlert />

            <section class="pz-hero pz-rise p-6 md:p-8">
                <div class="relative z-10 flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="flex items-center gap-2 text-[11px] font-black uppercase tracking-[.25em] text-lime-300"><Zap class="size-4" /> Training command centre</p>
                        <h1 class="mt-2 text-3xl font-black md:text-5xl">Ride hard. Run strong.<br /><span class="pz-gradient-text">Sync everything.</span></h1>
                    </div>
                    <div class="flex gap-2">
                        <Button as-child size="lg"><Link :href="route('activities.index')">Activities <ArrowRight class="size-4" /></Link></Button>
                        <Button as-child size="lg" variant="secondary"><Link :href="route('setup.index')"><Sparkles class="size-4" /> Setup</Link></Button>
                    </div>
                </div>
            </section>

            <div class="grid auto-rows-min gap-4 md:grid-cols-4">
                <Card class="pz-card pz-rise">
                    <CardHeader class="pb-2">
                        <CardDescription>Activities</CardDescription>
                        <CardTitle class="text-3xl tabular-nums">{{ props.stats.total }}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <p class="text-xs text-muted-foreground">imported from MyWhoosh</p>
                    </CardContent>
                </Card>

                <Card class="pz-card pz-rise">
                    <CardHeader class="pb-2">
                        <CardDescription>Synced</CardDescription>
                        <CardTitle class="text-3xl tabular-nums text-emerald-600 dark:text-emerald-400">
                            {{ props.stats.synced }}
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <p class="text-xs text-muted-foreground">on Garmin Connect</p>
                    </CardContent>
                </Card>

                <Card class="pz-card pz-rise">
                    <CardHeader class="pb-2">
                        <CardDescription>Pending</CardDescription>
                        <CardTitle class="text-3xl tabular-nums text-sky-600 dark:text-sky-400">
                            {{ props.stats.pending }}
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <p class="text-xs text-muted-foreground">waiting for upload</p>
                    </CardContent>
                </Card>

                <Card class="pz-card pz-rise">
                    <CardHeader class="pb-2">
                        <CardDescription>Failed</CardDescription>
                        <CardTitle class="text-3xl tabular-nums text-red-600 dark:text-red-400">
                            {{ props.stats.failed }}
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <p class="text-xs text-muted-foreground">need attention</p>
                    </CardContent>
                </Card>
            </div>


            <Card class="pz-card pz-rise">
                <CardHeader class="pb-2">
                    <CardDescription class="flex items-center gap-2"><Clock class="size-4" /> Auto-sync scheduler</CardDescription>
                    <CardTitle class="text-lg">{{ props.scheduler.enabled ? `Every ${props.scheduler.interval_minutes} min` : 'Disabled' }}</CardTitle>
                </CardHeader>
                <CardContent class="space-y-3 text-xs text-muted-foreground">
                    <p>Last run: {{ fullDate(props.scheduler.last_run_at) }}<span v-if="props.scheduler.last_status"> · {{ props.scheduler.last_status }}<span v-if="props.scheduler.last_message"> — {{ props.scheduler.last_message }}</span></span><br />Next run: {{ props.scheduler.enabled ? fullDate(props.scheduler.next_run_at) : '—' }}</p>
                    <div class="flex flex-wrap items-center gap-2">
                        <label class="flex items-center gap-1"><input type="checkbox" v-model="schedForm.enabled" class="size-4 accent-lime-400" /> Enabled</label>
                        <select v-model.number="schedForm.interval_minutes" class="rounded-md border border-border bg-secondary px-2 py-1.5 text-secondary-foreground">
                            <option v-for="m in props.scheduler.intervals" :key="m" :value="m">{{ m >= 60 ? `${m / 60} h` : `${m} min` }}</option>
                        </select>
                        <Button size="sm" :disabled="schedForm.processing" @click="saveScheduler">Save</Button>
                        <Link :href="route('scheduler.run')" method="post" as="button" preserve-scroll class="!inline-flex h-8 items-center gap-1.5 rounded-md border border-border bg-secondary px-2.5 text-xs font-medium text-secondary-foreground hover:bg-secondary/90"><Play class="size-3.5" /> Sync now</Link>
                    </div>
                    <p>Runs in-app — no host cron needed. Stored MyWhoosh token is reused each cycle (no login); a fresh login happens only if the token is rejected, and if the app is in use that login is refused and the cycle skips with backoff — your ride is not kicked. 15 min default is safe even for rides over an hour. If you also run a host timer/cron, disable one of them.</p>
                </CardContent>
            </Card>

            <div class="grid gap-4 md:grid-cols-2">
                <Card v-for="(s, cat) in props.bySport" :key="cat" v-show="cat !== 'unknown' || s.count">
                    <CardHeader class="pb-2">
                        <CardDescription class="flex flex-wrap items-center gap-2"><SportIcon v-if="cat === 'cycling'" sport="ride" label="Rides" class="text-lg text-primary" /><SportIcon v-else-if="cat === 'running'" sport="run" label="Runs" class="text-lg text-cyan-400" /><span v-else>{{ s.label }}</span><span class="break-words">{{ s.device ?? 'fallback device' }}</span></CardDescription>
                        <CardTitle class="text-3xl tabular-nums">{{ s.count }}</CardTitle>
                    </CardHeader>
                    <CardContent class="text-xs text-muted-foreground">
                        <p>{{ s.distance_km }} km · {{ Math.round(s.duration_seconds / 60) }} min total · {{ s.synced }} synced</p>
                        <div v-for="item in s.recent" :key="item.id" class="mt-1 flex justify-between gap-2">
                            <span class="truncate">{{ item.title }} · {{ fullDate(item.start_at) }}</span>
                            <StatusBadge :status="item.status" />
                        </div>
                        <p v-if="!s.count" class="mt-1">None yet.</p>
                        <Link class="mt-2 inline-flex items-center gap-1 underline" :href="route('activities.index') + '?sport=' + (cat === 'cycling' ? 'rides' : cat === 'running' ? 'runs' : 'all')">View <SportIcon v-if="cat === 'cycling'" sport="ride" label="rides" /><SportIcon v-else-if="cat === 'running'" sport="run" label="runs" /><span v-else>{{ s.label.toLowerCase() }}</span></Link>
                    </CardContent>
                </Card>
            </div>

            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                <Card class="pz-card pz-rise flex flex-col">
                    <CardHeader>
                        <CardDescription>MyWhoosh</CardDescription>
                        <CardTitle class="flex items-center gap-2">
                            <component
                                class="size-4 shrink-0"
                                :class="props.mywhoosh ? 'text-emerald-500' : 'text-muted-foreground'"
                                :is="props.mywhoosh ? Link2 : CircleOff"
                            />
                            <span class="min-w-0 break-all text-base leading-tight" :title="props.mywhoosh?.email">{{ props.mywhoosh ? props.mywhoosh.email : 'Not connected' }}</span>
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="flex-1 text-xs text-muted-foreground">
                        <span v-if="props.mywhoosh">
                            Session {{ props.mywhoosh.remembered ? 'auto-renews (password remembered)' : 'without stored password' }}
                        </span>
                        <span v-else>Connect to import rides</span>
                    </CardContent>
                    <CardContent class="flex gap-2">
                        <Button as-child size="sm">
                            <Link :href="route('connections.index')">{{ props.mywhoosh ? 'Open' : 'Connect' }}</Link>
                        </Button>
                        <Link
                            :href="route('activities.fetch')"
                            method="post"
                            :data="{ days: 14 }"
                            as="button"
                            class="!inline-flex h-8 items-center justify-center gap-1.5 rounded-md border border-border bg-secondary px-2.5 text-xs font-medium text-secondary-foreground hover:bg-secondary/90"
                            preserve-scroll
                            title="Import rides and runs from MyWhoosh for the last 14 days. This does not upload to Garmin — the auto-sync scheduler uploads pending activities, or use Sync on the Activities page."
                        >
                            Fetch last 14 days
                        </Link>
                    </CardContent>
                </Card>

                <Card class="pz-card pz-rise flex flex-col">
                    <CardHeader>
                        <CardDescription>Garmin Connect</CardDescription>
                        <CardTitle class="flex items-center gap-2">
                            <component
                                class="size-4 shrink-0"
                                :class="props.garmin ? 'text-emerald-500' : 'text-muted-foreground'"
                                :is="props.garmin ? Link2 : CircleOff"
                            />
                            <span class="min-w-0 break-all text-base leading-tight" :title="props.garmin?.email">{{ props.garmin ? props.garmin.email : 'Not connected' }}</span>
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="flex-1 text-xs text-muted-foreground">
                        <span v-if="props.garmin">
                            OAuth tokens {{ props.garmin.remembered ? 'auto-maintain' : 'will need reconnect when they expire' }}
                        </span>
                        <span v-else>Connect to upload rides</span>
                    </CardContent>
                    <CardContent>
                        <Button as-child size="sm">
                            <Link :href="route('connections.index')">{{ props.garmin ? 'Open' : 'Connect' }}</Link>
                        </Button>
                    </CardContent>
                </Card>

                <Card class="pz-card pz-rise flex flex-col">
                    <CardHeader>
                        <CardDescription class="flex items-center gap-2">Spoof device <SportIcon sport="ride" label="Rides" class="text-lg text-primary" /></CardDescription>
                        <CardTitle class="flex items-center gap-2">
                            <SportIcon sport="ride" label="Ride device" class="text-2xl text-primary" />
                            <span class="min-w-0 break-words text-lg leading-tight">{{ props.rideDevice ? props.rideDevice.name : 'No ride device picked' }}</span>
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="flex-1 text-xs text-muted-foreground">
                        <span v-if="props.rideDevice">product {{ props.rideDevice.product_id }} — synced rides pretend to be recorded by this device</span>
                        <span v-else>Choose the device synced rides should look like</span>
                    </CardContent>
                    <CardContent>
                        <Button as-child size="sm" variant="secondary">
                            <Link :href="route('watches.index') + '?sport=ride#ride-picker'">Choose <ArrowRight class="size-3.5" /></Link>
                        </Button>
                    </CardContent>
                </Card>

                <Card class="pz-card pz-rise flex flex-col">
                    <CardHeader>
                        <CardDescription class="flex items-center gap-2">Spoof device <SportIcon sport="run" label="Runs" class="text-lg text-cyan-400" /></CardDescription>
                        <CardTitle class="flex items-center gap-2">
                            <SportIcon sport="run" label="Run device" class="text-2xl text-cyan-400" />
                            <span class="min-w-0 break-words text-lg leading-tight">{{ props.runDevice ? props.runDevice.name : 'No run device picked' }}</span>
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="flex-1 text-xs text-muted-foreground">
                        <span v-if="props.runDevice">product {{ props.runDevice.product_id }} — synced runs pretend to be recorded by this device</span>
                        <span v-else>Choose the device synced runs should look like</span>
                    </CardContent>
                    <CardContent>
                        <Button as-child size="sm" variant="secondary">
                            <Link :href="route('watches.index') + '?sport=run#run-picker'">Choose <ArrowRight class="size-3.5" /></Link>
                        </Button>
                    </CardContent>
                </Card>
            </div>

            <Card class="flex flex-1 flex-col">
                <CardHeader class="flex-row items-center justify-between space-y-0">
                    <div class="space-y-1">
                        <CardTitle>Recent activities</CardTitle>
                        <CardDescription>The newest five rides and runs</CardDescription>
                    </div>
                    <Button as-child size="sm" variant="ghost">
                        <Link :href="route('activities.index')">All activities <ArrowRight class="size-3.5" /></Link>
                    </Button>
                </CardHeader>
                <CardContent class="flex-1">
                    <div v-if="props.recent.length" class="divide-y">
                        <div
                            v-for="item in props.recent"
                            :key="item.id"
                            class="flex flex-wrap items-center justify-between gap-2 py-2 text-sm"
                        >
                            <div class="min-w-0">
                                <div class="truncate font-medium">{{ item.title }}</div>
                                <div class="text-xs text-muted-foreground">
                                    {{ fullDate(item.start_at) }}
                                    <span v-if="item.distance_km"> · {{ km(item.distance_km) }}</span>
                                    <span v-if="item.sport_type" class="inline-flex items-center gap-1"> · <SportIcon v-if="/run|treadmill/i.test(item.sport_type)" sport="run" label="Run" class="text-cyan-400" /><SportIcon v-else-if="/cycl|bike|ride/i.test(item.sport_type)" sport="ride" label="Ride" class="text-primary" /><span v-else>{{ item.sport_type }}</span></span><span v-if="item.device" class="break-words"> · {{ item.device }}</span>
                                </div>
                            </div>
                            <StatusBadge :status="item.status" />
                        </div>
                    </div>

                    <div v-else class="flex flex-col items-center gap-3 rounded-xl border border-dashed p-10 text-center">
                        <Inbox class="size-10 text-muted-foreground/50" />
                        <p class="text-sm text-muted-foreground">No activities yet — connect MyWhoosh and import your rides.</p>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
