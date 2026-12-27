/**
 * İçerik takvimindeki 18 kısa video: her biri bir şablon + hazır metin.
 * Müşteri ve perde arkası videoları gerçek çekim ister, burada yoklar.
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
    {
        kod: 'yorum-alarmi-gece',
        ad: '9 · Gece 23:00’te 1 yıldız geldi',
        sablon: 'yorum-alarmi',
        veri: {
            seri: 'Yorum alarmı',
            kanca: 'Gece 23:00’te 1 yıldız geldi.',
            yazar: 'Murat K.',
            puan: 1,
            yorum: 'Akşam geldik, menüde yazan çorba yoktu. Garson da ilgilenmedi.',
            taslak: 'Murat Bey, akşamki deneyiminiz için özür dileriz. Menüyü güncelledik, ekibimizle de konuştuk. Bir sonraki ziyaretinizde çorbanız bizden.',
            sonuc: 'Sabah 08:30’da yayında',
            cagri: 'Bağbot gece de nöbette.',
            ...cagri,
        },
    },
    {
        kod: 'harita-3-yol',
        ad: '10 · Haritalarda üst sıraya çıkmanın 3 yolu',
        sablon: 'uc-ipucu',
        veri: {
            seri: '60 saniyede ipucu',
            baslik: 'Google Haritalar’da üste çıkmanın 3 yolu',
            ipuclari: [
                'Bilgiler eksiksiz | Kategori, saat, telefon ve web sitesi doğru olsun.',
                'Düzenli yorum | Her ay yeni yorum gelsin, her yoruma cevap ver.',
                'Taze içerik | Ayda en az 5 fotoğraf ve 2 gönderi paylaş.',
            ],
            cagri: '“Garanti 1. sıra” diyene inanma.',
            ...cagri,
        },
    },
    {
        kod: 'rakam-yol',
        ad: '11 · Ayda kaç kişi yol tarifi istiyor?',
        sablon: 'buyuk-rakam',
        veri: {
            seri: 'Rakamı tahmin et',
            soru: 'Bir kafenin Google profilinden ayda kaç kişi yol tarifi istiyor?',
            rakam: 186,
            birim: 'kişi',
            aciklama:
                'Temsili örnek. Yol tarifi en değerli tıklamadır: o kişi gelmeye karar vermiştir.',
            cagri: 'Senin sayını her pazartesi raporda gör.',
            ...cagri,
        },
    },
    {
        kod: 'once-sonra-kafe',
        ad: '12 · Bir kafenin 60 günü',
        sablon: 'once-sonra',
        veri: {
            seri: 'Önce / sonra',
            baslik: 'Bir kafenin 60 günü.',
            once: 'Önce',
            sonra: '60 gün sonra',
            olcu1: 'Google puanı',
            o1: 4.1,
            s1: 4.5,
            olcu2: 'Yorum sayısı',
            o2: 42,
            s2: 88,
            olcu3: 'Aylık görüntülenme',
            o3: 910,
            s3: 2340,
            dipnot: 'Temsili örnek',
            cagri: 'Senin kafen de böyle görünsün.',
            ...cagri,
        },
    },
    {
        kod: 'insaat-referans',
        ad: '13 · Bitirdiğin her proje bir referans',
        sablon: 'uc-ipucu',
        veri: {
            seri: 'İnşaat ve ustalar',
            baslik: 'Bitirdiğin her proje bir referans',
            ipuclari: [
                'Fotoğrafla | Teslimden önce ve sonra 5 kare çek.',
                'Gönderi yap | Fotoğrafları Google profiline proje gönderisi olarak ekle.',
                'Yorum iste | Anahtarı verirken memnun müşteriden iki satır rica et.',
            ],
            cagri: 'Yeni müşteri önce işini görsün.',
            ...cagri,
        },
    },
    {
        kod: 'termal-foto',
        ad: '14 · Sezondan önce çekilecek fotoğraflar',
        sablon: 'uc-ipucu',
        veri: {
            seri: 'Termal ve konaklama',
            baslik: 'Sezondan önce 20 fotoğraf çek',
            ipuclari: [
                'Havuz | Gündüz ve akşam ışığında, insansız ve misafirli.',
                'Oda ve banyo | Her oda tipinden, pencere manzarasıyla.',
                'Kahvaltı, lobi, otopark | Misafirin soracağı her yer.',
            ],
            cagri: 'Listeyi kaydet, telefonla bile olur.',
            ...cagri,
        },
    },
    {
        kod: 'rakam-yanit',
        ad: '15 · Yorumların yüzde kaçına cevap?',
        sablon: 'buyuk-rakam',
        veri: {
            seri: 'Rakamı tahmin et',
            soru: 'Google yorumlarının yüzde kaçına cevap vermelisin?',
            rakam: 100,
            birim: '%',
            aciklama:
                'Hepsine. Kötü yoruma verilen kibar cevap, sonraki müşteriyi ikna eder.',
            cagri: 'Cevapları Bağbot hazırlasın.',
            ...cagri,
        },
    },
    {
        kod: 'yorum-3-yildiz',
        ad: '16 · 3 yıldıza ne yazılır?',
        sablon: 'yorum-alarmi',
        veri: {
            seri: 'Yorum cevabı',
            kanca: '3 yıldıza ne yazılır?',
            yazar: 'Elif D.',
            puan: 3,
            yorum: 'Saç kesimi güzeldi ama randevu saatimde 20 dakika bekledim.',
            taslak: 'Elif Hanım, kesimi beğenmenize sevindik. Beklettiğimiz için özür dileriz; randevu aralarını genişlettik. Görüşmek üzere!',
            sonuc: 'Teşekkür + kabul + somut adım',
            cagri: 'Taslağı Bağbot yazar, sen onaylarsın.',
            ...cagri,
        },
    },
    {
        kod: 'bayram-saat',
        ad: '17 · Bayramda saatini güncelle',
        sablon: 'duyuru',
        veri: {
            isletme: 'Bağbot hatırlatma',
            ust: 'Bayram öncesi',
            baslik: 'Bayram saatini Google’a gir.',
            detay: 'Google’da “açık” yazıp kapalıysan müşteri kapıdan döner ve 1 yıldız gelir.',
            maddeler: [
                'Özel saatleri bir gün önceden gir',
                'Arife yarım günse onu da yaz',
                'Takvime şimdiden hatırlatma koy',
            ],
            adres: 'erenbag-marketing.com',
        },
    },
    {
        kod: 'once-sonra-usta',
        ad: '18 · Bir ustanın profili: 0’dan 25 yoruma',
        sablon: 'once-sonra',
        veri: {
            seri: 'Önce / sonra',
            baslik: 'Bir usta: 0’dan 25 yoruma.',
            once: 'Önce',
            sonra: '4 ay sonra',
            olcu1: 'Yorum sayısı',
            o1: 0,
            s1: 25,
            olcu2: 'Aylık arama',
            o2: 60,
            s2: 410,
            olcu3: 'Aylık yol tarifi',
            o3: 4,
            s3: 38,
            dipnot: 'Temsili örnek',
            cagri: 'Her işin sonunda tek bir rica.',
            ...cagri,
        },
    },
];
