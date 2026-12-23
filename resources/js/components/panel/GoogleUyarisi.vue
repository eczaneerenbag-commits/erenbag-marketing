<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { AlertTriangle, Link2 } from '@lucide/vue';
import type { GoogleOzet } from '@/types/bagbot';

defineProps<{ google: GoogleOzet }>();
</script>

<template>
    <div
        v-if="!google?.hazir"
        class="flex flex-col gap-4 rounded-[var(--radius)] border border-dashed border-primary/40 bg-primary/5 p-5 sm:flex-row sm:items-center"
    >
        <Link2 class="size-6 shrink-0 text-primary" />
        <div class="flex-1">
            <p class="font-display font-semibold">
                {{
                    google?.durum === 'konum_secilmedi'
                        ? 'Google hesabı bağlandı; işletmeni seç'
                        : 'Google profilini bağla'
                }}
            </p>
            <p class="text-sm text-muted-foreground">
                Bağbot’un yorumlarını izleyebilmesi için Google İşletme
                Profilini bağla. Şifre istemiyoruz; Google’ın izin ekranından
                onay verirsin.
            </p>
        </div>
        <Link href="/panel/ayarlar#google" class="dugme-ana">Bağla</Link>
    </div>
    <div
        v-else-if="google.hata"
        class="flex items-center gap-3 rounded-[var(--radius)] bg-vurgu p-4 text-sm text-vurgu-yazi"
    >
        <AlertTriangle class="size-5 shrink-0" />
        <span class="flex-1"
            >Google bağlantısında sorun var: {{ google.hata }}</span
        >
        <Link href="/panel/ayarlar#google" class="font-semibold underline"
            >Yeniden bağlan</Link
        >
    </div>
</template>
