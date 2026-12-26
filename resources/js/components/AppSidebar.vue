<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    BarChart3,
    Clapperboard,
    CreditCard,
    ExternalLink,
    Images,
    LayoutDashboard,
    MessageSquareText,
    QrCode,
    Settings2,
    Shield,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavUser from '@/components/NavUser.vue';
import IsletmeSecici from '@/components/panel/IsletmeSecici.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuBadge,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';

const page = usePage();
const { isCurrentUrl } = useCurrentUrl();
const isletme = computed(() => page.props.isletme);

const ana = computed(() => [
    { ad: 'Özet', href: '/panel', ikon: LayoutDashboard, tam: true },
    {
        ad: 'Yorumlar',
        href: '/panel/yorumlar',
        ikon: MessageSquareText,
        sayi: isletme.value?.bekleyen.yorum,
    },
    {
        ad: 'İçerik',
        href: '/panel/icerik',
        ikon: Images,
        sayi: isletme.value?.bekleyen.icerik,
    },
    { ad: 'Kısa video', href: '/panel/kisa-video', ikon: Clapperboard },
    { ad: 'Raporlar', href: '/panel/raporlar', ikon: BarChart3 },
    { ad: 'Standlar', href: '/panel/standlar', ikon: QrCode },
]);
const hesap = computed(() => [
    { ad: 'Ayarlar', href: '/panel/ayarlar', ikon: Settings2 },
    {
        ad: 'Ekip',
        href: page.props.currentTeam
            ? `/settings/teams/${page.props.currentTeam.slug}`
            : '/settings/teams',
        ikon: Users,
    },
    { ad: 'Abonelik', href: '/panel/abonelik', ikon: CreditCard },
]);

const aktif = (href: string, tam = false) =>
    tam
        ? page.url === href || page.url.startsWith(href + '?')
        : isCurrentUrl(href) || page.url.startsWith(href);
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link href="/panel"><AppLogo /></Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
                <SidebarMenuItem v-if="isletme"
                    ><IsletmeSecici
                /></SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <SidebarGroup class="px-2 py-0">
                <SidebarGroupLabel>Bağbot</SidebarGroupLabel>
                <SidebarMenu>
                    <SidebarMenuItem v-for="m in ana" :key="m.href">
                        <SidebarMenuButton
                            as-child
                            :is-active="aktif(m.href, m.tam)"
                            :tooltip="m.ad"
                        >
                            <Link :href="m.href"
                                ><component :is="m.ikon" /><span>{{
                                    m.ad
                                }}</span></Link
                            >
                        </SidebarMenuButton>
                        <SidebarMenuBadge
                            v-if="m.sayi"
                            class="rounded-full bg-mercan text-gece"
                            >{{ m.sayi }}</SidebarMenuBadge
                        >
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarGroup>
            <SidebarGroup class="px-2 py-0">
                <SidebarGroupLabel>Hesap</SidebarGroupLabel>
                <SidebarMenu>
                    <SidebarMenuItem v-for="m in hesap" :key="m.href">
                        <SidebarMenuButton
                            as-child
                            :is-active="aktif(m.href)"
                            :tooltip="m.ad"
                        >
                            <Link :href="m.href"
                                ><component :is="m.ikon" /><span>{{
                                    m.ad
                                }}</span></Link
                            >
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                    <SidebarMenuItem v-if="page.props.auth.user?.yonetim">
                        <SidebarMenuButton as-child tooltip="Yönetim paneli">
                            <a :href="page.props.auth.user.yonetim"
                                ><Shield /><span>Yönetim paneli</span></a
                            >
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarGroup>
        </SidebarContent>

        <SidebarFooter>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton as-child tooltip="Siteye dön" size="sm">
                        <Link href="/"
                            ><ExternalLink /><span
                                >erenbag-marketing.com</span
                            ></Link
                        >
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
