<script setup lang="ts">
import ConnectionCard from '@/components/ConnectionCard.vue';
import FlashAlert from '@/components/FlashAlert.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem, ConnectionInfo } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { Sparkles } from 'lucide-vue-next';

defineProps<{
    mywhoosh: ConnectionInfo | null;
    garmin: ConnectionInfo | null;
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Connections', href: '/connections' }];
</script>

<template>
    <Head title="Connections" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto flex h-full max-w-3xl flex-1 flex-col gap-4 rounded-xl p-4">
            <FlashAlert />
            <section class="pz-hero pz-rise p-6">
                <div class="relative z-10 flex flex-wrap items-center justify-between gap-3">
                    <div><h1 class="text-2xl font-black">Connections</h1><p class="text-sm text-slate-300">Your source and your destination, linked.</p></div>
                    <Link :href="route('setup.index')" class="inline-flex items-center gap-2 rounded-xl bg-lime-400 px-4 py-2 text-sm font-black text-slate-950"><Sparkles class="size-4" /> Re-run setup</Link>
                </div>
            </section>

            <ConnectionCard
                kind="mywhoosh"
                :connection="mywhoosh"
                description="The indoor ride source. Activities are read with the same API the MyWhoosh Android app uses."
            />

            <ConnectionCard
                kind="garmin"
                :connection="garmin"
                description="The upload target. The app performs the Garmin SSO login an Android client would perform and keeps DI OAuth2 tokens."
            />

            <div class="rounded-xl border border-dashed p-4 text-xs text-muted-foreground">
                Credentials are used only to establish the sessions: passwords are stored encrypted
                (Laravel application key) and only when you tick "remember password". Tokens stay encrypted at rest.
                MFA (2FA) is not supported by the SSO flow — disable it if login fails with an MFA error.
            </div>
        </div>
    </AppLayout>
</template>
