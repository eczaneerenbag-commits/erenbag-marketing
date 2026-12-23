<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Building2, Check, ChevronsUpDown } from '@lucide/vue';
import { computed } from 'vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { SidebarMenuButton } from '@/components/ui/sidebar';

const page = usePage();
const isletme = computed(() => page.props.isletme);

function sec(slug: string) {
    router.post(
        `/settings/teams/${slug}/switch`,
        {},
        { onFinish: () => router.visit('/panel') },
    );
}
</script>

<template>
    <DropdownMenu v-if="isletme">
        <DropdownMenuTrigger as-child :disabled="!isletme.digerleri.length">
            <SidebarMenuButton
                size="lg"
                class="bg-sidebar-accent/60 data-[state=open]:bg-sidebar-accent"
            >
                <span
                    class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-gece text-white dark:bg-menekse"
                    ><Building2 class="size-4"
                /></span>
                <span class="grid min-w-0 flex-1 text-left leading-tight">
                    <span class="truncate text-sm font-semibold">{{
                        isletme.ad
                    }}</span>
                    <span class="truncate text-xs text-muted-foreground">{{
                        isletme.sektor ?? 'İşletme'
                    }}</span>
                </span>
                <ChevronsUpDown
                    v-if="isletme.digerleri.length"
                    class="ml-auto size-4"
                />
            </SidebarMenuButton>
        </DropdownMenuTrigger>
        <DropdownMenuContent
            class="w-(--reka-dropdown-menu-trigger-width) min-w-56"
            align="start"
        >
            <DropdownMenuLabel class="text-xs text-muted-foreground"
                >İşletmelerin</DropdownMenuLabel
            >
            <DropdownMenuItem class="gap-2"
                ><Check class="size-4" />{{ isletme.ad }}</DropdownMenuItem
            >
            <DropdownMenuSeparator />
            <DropdownMenuItem
                v-for="d in isletme.digerleri"
                :key="d.slug"
                class="cursor-pointer gap-2 pl-8"
                @select="sec(d.slug)"
                >{{ d.ad }}</DropdownMenuItem
            >
        </DropdownMenuContent>
    </DropdownMenu>
</template>
