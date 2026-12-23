<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    BellRing,
    CalendarClock,
    Camera,
    Check,
    FileBarChart,
    KeyRound,
    Lock,
    Mail,
    MessageSquareText,
    PenLine,
    QrCode,
    ScrollText,
    UserCheck,
} from '@lucide/vue';
import BagbotIkon from '@/components/marka/BagbotIkon.vue';
import SayfaBasligi from '@/components/vitrin/SayfaBasligi.vue';
import Yildizlar from '@/components/vitrin/Yildizlar.vue';
import VitrinLayout from '@/layouts/VitrinLayout.vue';

const ozellikler = [
    {
        ikon: MessageSquareText,
        b: 'Yorum takibi',
        t: 'Bağbot profilini her 5 dakikada bir kontrol eder. Yeni yorum geldiğinde puanına ve konusuna göre ayırır.',
    },
    {
        ikon: BellRing,
        b: 'Kötü yorum uyarısı',
        t: '3★ ve altı yorumda e-postana anında uyarı düşer; yanıt taslağı da içindedir. 24 saat yanıtsız kalırsa ekibimiz arar.',
    },
    {
        ikon: PenLine,
        b: 'Yanıt taslakları',
        t: 'İşletmenin tonunda (samimi, resmi ya da kısa), yorumdaki somut noktaya değinen taslak. Onaylarsın, düzenlersin ya da ekibe bırakırsın.',
    },
    {
        ikon: Camera,
        b: 'Fotoğraf yükleme',
        t: 'Çektiğimiz ya da gönderdiğin fotoğrafları kategoriye ayırıp günlere yayarak yükler. Google 720×720 altını kabul etmez; Bağbot bunu baştan kontrol eder.',
    },
    {
        ikon: CalendarClock,
        b: 'Gönderi takvimi',
        t: 'Duyuru, kampanya ve etkinlik gönderilerini planlanan saatte paylaşır. Ekibin hazırladığı içerik senin onayından geçer.',
    },
    {
        ikon: FileBarChart,
        b: 'Rapor',
        t: 'Görüntülenme, arama, yol tarifi, web tıklaması; yorum ve yanıt oranı. Her pazartesi PDF rapor e-postanda.',
    },
    {
        ikon: QrCode,
        b: 'QR / NFC stant',
        t: 'Tezgâh ve masa standları için kısa link: hedefi panelden değiştirirsin, stand yeniden basılmaz. Her tarama sayılır.',
    },
    {
        ikon: ScrollText,
        b: 'Denetim kaydı',
        t: 'Kim neyi ne zaman onayladı, Bağbot ne yayınladı: hepsi panelde kayıtlı.',
    },
];

const guvenlik = [
    {
        ikon: KeyRound,
        b: 'Şifre istemeyiz',
        t: 'Google’ın kendi izin ekranıyla bağlanırsın. Erişim anahtarları şifreli saklanır.',
    },
    {
        ikon: UserCheck,
        b: 'Son söz senin',
        t: 'Yanıt, gönderi ve fotoğraf onayın olmadan Google’a gitmez.',
    },
    {
        ikon: Lock,
        b: 'Profil senin',
        t: 'İzni istediğin an panelden ya da Google hesabından kaldırırsın.',
    },
];
</script>

<template>
    <VitrinLayout baslik="Bağbot">
        <SayfaBasligi
            etiket="Bağbot"
            baslik="Google profilini 7/24 izleyen asistan."
            aciklama="Bağbot yorumlarını okur, kötü yorumda anında haber verir, yanıt taslağı hazırlar, fotoğraf ve gönderileri planlı paylaşır. Her işi senin onayına sunar; arkasında Sandıklı’da bir ekip var."
        >
            <div class="mt-8 flex flex-wrap gap-3">
                <Link href="/ucretsiz-analiz" class="dugme-mercan"
                    >Ücretsiz analiz <ArrowRight class="size-4"
                /></Link>
                <Link href="/paketler" class="dugme-cizgi">Paketleri gör</Link>
            </div>
        </SayfaBasligi>

        <section class="mx-auto max-w-7xl px-5 py-20 lg:px-8">
            <h2 class="text-4xl font-bold">Bağbot neler yapar?</h2>
            <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                <article v-for="o in ozellikler" :key="o.b" class="kart p-6">
                    <component
                        :is="o.ikon"
                        class="size-6 text-menekse dark:text-menekse-acik"
                    />
                    <h3 class="mt-4 text-lg font-bold">{{ o.b }}</h3>
                    <p class="mt-2 text-sm text-muted-foreground">{{ o.t }}</p>
                </article>
            </div>
        </section>

        <!-- Akış -->
        <section id="panel" class="bg-gece text-white">
            <div
                class="mx-auto grid max-w-7xl gap-12 px-5 py-20 lg:grid-cols-2 lg:px-8"
            >
                <div>
                    <p class="ust-etiket">Bir kötü yorumun yolculuğu</p>
                    <h2 class="mt-4 text-4xl font-bold">
                        Yorum geldikten sonra 5 dakikada haberin olur.
                    </h2>
                    <ol class="mt-8 space-y-5">
                        <li
                            v-for="(a, i) in [
                                [
                                    'Yorum gelir',
                                    'Bağbot en geç 5 dakika içinde görür, puan ve konuyu belirler.',
                                ],
                                [
                                    'Taslak hazırlanır',
                                    'İşletmenin tonunda, özür ve çözüm öneren bir yanıt.',
                                ],
                                [
                                    'E-posta düşer',
                                    'Yorum ve taslak e-postanda; “Taslağı incele ve onayla” düğmesiyle panele gidersin.',
                                ],
                                [
                                    'Onaylarsın',
                                    'Tek tık: yanıt Google’da yayınlanır, kayda geçer.',
                                ],
                                [
                                    'Ya da ekip devralır',
                                    '24 saat içinde yanıtlanmazsa ekibimiz seni arar, yanıtı birlikte onaylarsınız.',
                                ],
                            ]"
                            :key="a[0]"
                            class="flex gap-4"
                        >
                            <span
                                class="flex size-9 shrink-0 items-center justify-center rounded-full bg-gece-2 font-display font-bold text-mercan"
                                >{{ i + 1 }}</span
                            >
                            <div>
                                <h3 class="font-display text-lg font-semibold">
                                    {{ a[0] }}
                                </h3>
                                <p class="text-[#aba8cc]">{{ a[1] }}</p>
                            </div>
                        </li>
                    </ol>
                </div>
                <div class="flex flex-col justify-center gap-5">
                    <div
                        class="rounded-[24px] border-t-8 border-mercan bg-white p-6 text-gece shadow-2xl"
                    >
                        <p class="text-xs text-[#6d6a8a]">
                            Bağbot · Anlık uyarı
                        </p>
                        <p class="mt-1 font-display text-xl font-bold">
                            ⚠️ Yeni 2★ yorum geldi
                        </p>
                        <div class="mt-4 rounded-2xl bg-sis p-4 text-sm">
                            <Yildizlar :puan="2" />
                            <p class="mt-1">
                                “Oda temizliği beklentimin altındaydı…”
                            </p>
                            <p class="mt-1 text-xs text-[#6d6a8a]">
                                Mehmet T. · 4 dk önce
                            </p>
                        </div>
                        <div
                            class="mt-3 rounded-2xl bg-gece p-4 text-sm text-white"
                        >
                            <b class="text-mercan">Yanıt taslağı hazır</b>
                            <p class="mt-1 text-[#c9c6e6]">
                                Mehmet Bey, geri bildiriminiz için teşekkür
                                ederiz. Temizlik konusunu ekibimizle hemen ele
                                aldık…
                            </p>
                        </div>
                        <div
                            class="mt-4 rounded-full bg-mercan py-3 text-center font-display text-sm font-semibold"
                        >
                            Taslağı incele ve onayla
                        </div>
                    </div>
                    <div
                        class="flex items-center gap-3 rounded-2xl bg-gece-2 p-4"
                    >
                        <Mail class="size-5 text-mercan" />
                        <p class="text-sm text-[#c9c6e6]">
                            Tüm bildirimler e-postayla: anlık uyarı, 08:30
                            günlük özet, pazartesi haftalık rapor. Hangisini
                            alacağını panelden seçersin.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <section class="mx-auto max-w-7xl px-5 py-20 lg:px-8">
            <div class="grid items-center gap-10 lg:grid-cols-[0.8fr_1.2fr]">
                <div class="flex items-center gap-6">
                    <BagbotIkon :boyut="96" />
                    <h2 class="text-4xl font-bold">
                        Güvenlik baştan düşünüldü.
                    </h2>
                </div>
                <div class="grid gap-4 sm:grid-cols-3">
                    <article v-for="g in guvenlik" :key="g.b" class="kart p-6">
                        <component
                            :is="g.ikon"
                            class="size-6 text-mercan-koyu dark:text-mercan"
                        />
                        <h3 class="mt-4 text-lg font-bold">{{ g.b }}</h3>
                        <p class="mt-2 text-sm text-muted-foreground">
                            {{ g.t }}
                        </p>
                    </article>
                </div>
            </div>
            <div class="mt-14 rounded-[28px] bg-sis p-8 sm:p-10 dark:bg-gece-2">
                <h3 class="text-2xl font-bold">Panelde seni bekleyenler</h3>
                <ul class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <li
                        v-for="m in [
                            'Özet: KPI’lar, bekleyen işler, Bağbot bu hafta',
                            'Yorumlar: onayla, düzenle, ekibe bırak',
                            'İçerik: gönderi takvimi ve fotoğraflar',
                            'Raporlar: görüntülenme, arama, yol tarifi, PDF',
                            'Standlar: QR / NFC linkleri, tarama sayıları',
                            'Ayarlar: yanıt tonu, bildirimler, ekip üyeleri',
                        ]"
                        :key="m"
                        class="flex gap-2.5 text-muted-foreground"
                    >
                        <Check class="mt-0.5 size-5 shrink-0 text-menekse" />{{
                            m
                        }}
                    </li>
                </ul>
                <p class="mt-6 text-sm text-muted-foreground">
                    Açık ve koyu temayla; telefonda da rahat kullanılır.
                </p>
            </div>
        </section>
    </VitrinLayout>
</template>
