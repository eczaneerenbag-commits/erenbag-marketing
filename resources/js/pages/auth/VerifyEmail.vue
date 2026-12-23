<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { logout } from '@/routes';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        title: 'E-posta adresini doğrula',
        description:
            'Sana gönderdiğimiz e-postadaki bağlantıya tıklayarak adresini doğrula. Gelen kutunda yoksa istenmeyen klasörüne bak.',
    },
});

defineProps<{
    status?: string;
}>();
</script>

<template>
    <Head title="E-posta doğrulama" />

    <div
        v-if="status === 'verification-link-sent'"
        class="mb-4 text-center text-sm font-medium text-green-600"
    >
        Yeni doğrulama bağlantısını kayıt olduğun e-posta adresine gönderdik.
    </div>

    <Form
        v-bind="send.form()"
        class="space-y-6 text-center"
        v-slot="{ processing }"
    >
        <Button :disabled="processing" variant="secondary">
            <Spinner v-if="processing" />
            Doğrulama E-postasını Tekrar Gönder
        </Button>

        <TextLink :href="logout()" as="button" class="mx-auto block text-sm">
            Çıkış yap
        </TextLink>
    </Form>
</template>
