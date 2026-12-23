<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/login';
import { request } from '@/routes/password';
import type { TeamInvitationContext } from '@/types';

defineOptions({
    layout: {
        title: 'Bağbot paneline giriş',
        description: 'Yorumların, taslakların ve raporların seni bekliyor.',
    },
});

defineProps<{
    status?: string;
    canResetPassword: boolean;
    teamInvitation?: TeamInvitationContext | null;
}>();
</script>

<template>
    <Head title="Giriş yap" />

    <div
        v-if="status"
        class="mb-5 rounded-xl bg-basari-zemin px-4 py-3 text-sm font-medium text-basari-yazi"
        role="status"
    >
        {{ status }}
    </div>
    <div
        v-if="teamInvitation"
        class="mb-5 rounded-xl bg-accent px-4 py-3 text-sm text-accent-foreground"
    >
        <b>{{ teamInvitation.teamName }}</b> seni Bağbot paneline davet etti.
        Hesabın varsa giriş yap; yoksa
        <Link
            :href="`/register?invitation=${teamInvitation.code}`"
            class="font-semibold underline"
            >hesap oluştur</Link
        >.
    </div>

    <Form
        v-bind="store.form()"
        :reset-on-success="['password']"
        v-slot="{ errors, processing }"
        class="grid gap-5"
    >
        <div>
            <label for="email" class="alan-etiket">E-posta</label>
            <input
                id="email"
                type="email"
                name="email"
                required
                autofocus
                autocomplete="email"
                placeholder="ornek@isletme.com"
                class="h-12 alan"
                :aria-invalid="!!errors.email"
            />
            <InputError :message="errors.email" class="mt-1.5" />
        </div>

        <div>
            <div class="mb-1.5 flex items-center justify-between">
                <label for="password" class="text-sm font-medium">Şifre</label>
                <TextLink
                    v-if="canResetPassword"
                    :href="request()"
                    class="text-sm text-primary"
                    >Şifremi unuttum</TextLink
                >
            </div>
            <PasswordInput
                id="password"
                name="password"
                required
                autocomplete="current-password"
                placeholder="••••••••"
                class="h-12"
            />
            <InputError :message="errors.password" class="mt-1.5" />
        </div>

        <label class="flex items-center gap-2.5 text-sm">
            <input
                type="checkbox"
                name="remember"
                value="1"
                class="size-4 accent-[var(--primary)]"
            />
            Beni hatırla
        </label>

        <button
            type="submit"
            :disabled="processing"
            class="dugme-ana h-12 text-base"
            data-test="login-button"
        >
            <Spinner v-if="processing" /> Giriş yap
        </button>
    </Form>

    <p class="mt-8 text-center text-sm text-muted-foreground">
        Henüz müşterimiz değil misin?
        <Link href="/ucretsiz-analiz" class="font-semibold text-primary"
            >Ücretsiz analiz iste</Link
        >
    </p>
</template>
