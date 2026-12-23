<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/register';
import type { TeamInvitationContext } from '@/types';

defineOptions({
    layout: {
        title: 'Ekibe katıl',
        description:
            'Davet edildiğin işletmenin Bağbot paneline erişmek için hesabını oluştur.',
    },
});

defineProps<{ teamInvitation: TeamInvitationContext }>();
</script>

<template>
    <Head title="Hesap oluştur" />
    <div
        class="mb-6 rounded-xl bg-accent px-4 py-3 text-sm text-accent-foreground"
    >
        <b>{{ teamInvitation.teamName }}</b> seni Bağbot paneline davet etti.
    </div>

    <Form
        v-bind="store.form()"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        class="grid gap-5"
    >
        <input type="hidden" name="invitation" :value="teamInvitation.code" />
        <div>
            <label for="name" class="alan-etiket">Adın soyadın</label>
            <input
                id="name"
                name="name"
                required
                autofocus
                autocomplete="name"
                class="h-12 alan"
            />
            <InputError :message="errors.name" class="mt-1.5" />
        </div>
        <div>
            <label for="email" class="alan-etiket"
                >E-posta (davetin geldiği adres)</label
            >
            <input
                id="email"
                type="email"
                name="email"
                required
                autocomplete="email"
                class="h-12 alan"
            />
            <InputError :message="errors.email" class="mt-1.5" />
        </div>
        <div>
            <label for="password" class="alan-etiket">Şifre</label>
            <PasswordInput
                id="password"
                name="password"
                required
                autocomplete="new-password"
                class="h-12"
            />
            <InputError :message="errors.password" class="mt-1.5" />
        </div>
        <div>
            <label for="password_confirmation" class="alan-etiket"
                >Şifre (tekrar)</label
            >
            <PasswordInput
                id="password_confirmation"
                name="password_confirmation"
                required
                autocomplete="new-password"
                class="h-12"
            />
            <InputError
                :message="errors.password_confirmation"
                class="mt-1.5"
            />
        </div>
        <label class="flex items-start gap-2.5 text-sm">
            <input
                type="checkbox"
                name="kvkk"
                value="1"
                class="mt-0.5 size-4 accent-[var(--primary)]"
            />
            <span
                ><Link
                    href="/yasal/kvkk"
                    target="_blank"
                    class="font-medium text-primary underline"
                    >KVKK aydınlatma metnini</Link
                >
                ve
                <Link
                    href="/yasal/kullanim"
                    target="_blank"
                    class="font-medium text-primary underline"
                    >kullanım koşullarını</Link
                >
                okudum.</span
            >
        </label>
        <InputError :message="errors.kvkk" />
        <button
            type="submit"
            :disabled="processing"
            class="dugme-ana h-12 text-base"
        >
            <Spinner v-if="processing" /> Hesabı oluştur
        </button>
    </Form>
    <p class="mt-6 text-center text-sm text-muted-foreground">
        Hesabın var mı?
        <Link href="/login" class="font-semibold text-primary">Giriş yap</Link>
    </p>
</template>
