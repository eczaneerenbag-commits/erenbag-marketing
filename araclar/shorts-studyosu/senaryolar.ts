/**
 * Sosyal medya planındaki ilk 8 senaryo: her biri bir şablon + hazır metin.
 * Rakamlar temsilîdir; gerçek müşteri verisi geldikçe stüdyoda değiştirilir.
 */
import type { Veri } from '../../resources/js/lib/shorts/motor';

export interface Senaryo {
    kod: string;
    ad: string;
    sablon: string;
    veri: Veri;
}

const cagri = { dugme: 'Ücretsiz analiz iste', adres: 'erenbag-marketing.com' };

export const SENARYOLAR: Senaryo[] = [
    {
        kod: 'yorum-alarmi',
        ad: '1 · Bu yorumu 3 gün cevapsız bıraktın',
        sablon: 'yorum-alarmi',
        veri: {
            seri: 'Yorum alarmı',
            kanca: 'Bu yorumu 3 gün cevapsız bıraktın.',
            yazar: 'Hasan Y.',
            puan: 2,
            yorum: 'Bekleme süresi çok uzundu, telefona ulaşmak da zor oldu.',
            taslak: 'Hasan Bey, yaşadığınız için gerçekten üzgünüz. Durumu inceliyoruz; bize 0272 000 00 00 üzerinden ulaşırsanız birlikte çözelim.',
            sonuc: 'Yanıtlandı · 3 dakikada',
            cagri: 'Kötü yorumu ilk sen öğren.',
            ...cagri,
        },
    },
    {
        kod: 'once-sonra',
        ad: '2 · 3,9’dan 4,6’ya 90 günde',
        sablon: 'once-sonra',
        veri: {
            seri: 'Önce / sonra',
            baslik: '3,9’dan 4,6’ya 90 günde.',
            once: 'Ocak',
            sonra: 'Nisan',
            olcu1: 'Google puanı',
            o1: 3.9,
            s1: 4.6,
            olcu2: 'Yorum sayısı',
            o2: 28,
            s2: 74,
            olcu3: 'Aylık görüntülenme',
            o3: 640,
            s3: 1980,
            dipnot: 'Temsili örnek',
            cagri: 'Sıradaki profil seninki olsun.',
            ...cagri,
        },
    },
    {
        kod: 'uc-hata',
        ad: '3 · Google profilinde yaptığın 3 hata',
        sablon: 'uc-ipucu',
        veri: {
            seri: '60 saniyede ipucu',
            baslik: 'Google profilinde yaptığın 3 hata',
            ipuclari: [
                'Çalışma saatleri yanlış | Bayram ve tatil saatlerini girmeyen işletme kapalı sanılır.',
                'Fotoğraflar 2 yıllık | Müşteri bugünkü dükkânı görmek ister; ayda en az 5 yeni fotoğraf.',
                'Yorumlara cevap yok | Yanıtlanan profil daha güvenilir görünür. Kötü yoruma 24 saatte dön.',
            ],
            cagri: 'Profilinde hangisi var? Ücretsiz bakalım.',
            ...cagri,
        },
    },
    {
        kod: 'termal',
        ad: '4 · Termal otelsen bunu bil',
        sablon: 'uc-ipucu',
        veri: {
            seri: 'Termal ve konaklama',
            baslik: 'Termal otelsen bunu bil',
            ipuclari: [
                'Misafir puana bakıp karar veriyor | 4,5 altı puan, aramada rakibin arkasında kalır.',
                'Sezondan önce 20 taze fotoğraf | Havuz, oda, kahvaltı: misafir gerçeğini görmek ister.',
                'Her yoruma yanıt | Şikâyete verilen kibar cevap, sonraki misafire güven verir.',
            ],
            cagri: 'Sezona hazır profil için ücretsiz analiz.',
            ...cagri,
        },
    },
    {
        kod: 'rakam',
        ad: '5 · Profil ayda kaç kez görüntüleniyor?',
        sablon: 'buyuk-rakam',
        veri: {
            seri: 'Rakamı tahmin et',
            soru: 'Sandıklı’da bir kafenin Google profili ayda kaç kez görüntüleniyor?',
            rakam: 1263,
            birim: 'kez',
            aciklama:
                'Her biri bir müşteri adayı. Profil eksikse bu kişiler rakibe gider.',
            cagri: 'Senin profilin kaç kez görülüyor?',
            ...cagri,
        },
    },
    {
        kod: 'nfc-stand',
        ad: '6 · Masaya telefon değdi, yorum sayfası açıldı',
        sablon: 'duyuru',
        veri: {
            isletme: 'Bağbot QR + NFC stand',
            ust: 'Perde arkası',
            baslik: 'Telefonu değdir, yorum sayfası açılsın.',
            detay: 'Tezgâha konan stand müşteriyi tek dokunuşla Google yorum sayfana götürür.',
            maddeler: [
                'QR ve NFC aynı standda',
                'Kaç kez okutulduğunu panelde gör',
                'Yıllık peşinde stand seti hediye',
            ],
            adres: 'erenbag-marketing.com',
        },
    },
    {
        kod: 'guven',
        ad: '7 · Google şifreni isteyen ajanstan uzak dur',
        sablon: 'uc-ipucu',
        veri: {
            seri: 'Güven',
            baslik: 'Google şifreni isteyen ajanstan uzak dur',
            ipuclari: [
                'Şifre değil, izin | Google’ın kendi ekranından erişim verilir; istediğin an geri alırsın.',
                'Onaysız yayın yok | Yanıt ve gönderiler senin onayınla çıkmalı.',
                'Kayıt tutulsun | Kim neyi ne zaman yayınladı, panelde görünmeli.',
            ],
            cagri: 'Bağbot böyle çalışır.',
            ...cagri,
        },
    },
    {
        kod: 'ne-cevap',
        ad: '8 · Yorumlara ne cevap yazılır?',
        sablon: 'uc-ipucu',
        veri: {
            seri: '60 saniyede ipucu',
            baslik: 'Yorumlara ne cevap yazılır?',
            ipuclari: [
                '5 yıldız | Adıyla teşekkür et, övdüğü şeyi tekrar et: “Kahvemizi beğenmenize sevindik Ayşe Hanım!”',
                '3 yıldız | Teşekkür + eksiği kabul et + ne yapacağını söyle.',
                '1 yıldız | Özür dile, tartışma; çözümü telefona ya da mesaja taşı.',
            ],
            cagri: 'Taslakları Bağbot yazsın, sen onayla.',
            ...cagri,
        },
    },
];
