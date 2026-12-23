// Vitrin metinleri: paketler, sektörler, SSS. Paket kapsamları app/Moduller/Abonelik/Enums/Paket.php ile aynı tutulmalı.

export type Paket = {
    kod: 'baslangic' | 'profesyonel' | 'isletme_site';
    ad: string;
    alt: string;
    kapsam: string[];
    oneri?: boolean;
};

export const paketler: Paket[] = [
    {
        kod: 'baslangic',
        ad: 'Başlangıç',
        alt: 'Profilini düzene sokmak isteyenler için',
        kapsam: [
            'Profil kurulumu ve düzeltme',
            'Yorum takibi ve kötü yorum uyarısı',
            'Bağbot yanıt taslakları',
            'Aylık rapor',
        ],
    },
    {
        kod: 'profesyonel',
        ad: 'Profesyonel',
        alt: 'Google’da öne çıkmak isteyenler için',
        kapsam: [
            'Başlangıç paketindeki her şey',
            'Haftalık gönderi ve fotoğraf',
            '08:30 günlük özet + anlık uyarı e-postası',
            'Rakip takibi, haftalık PDF rapor',
        ],
        oneri: true,
    },
    {
        kod: 'isletme_site',
        ad: 'İşletme + Site',
        alt: 'Tam dijital vitrin isteyenler için',
        kapsam: [
            'Profesyonel paketindeki her şey',
            'Hızlı tanıtım sitesi ve alan adı',
            'Online randevu düzeni',
            'Yerinde fotoğraf çekimi',
        ],
    },
];

export type Sektor = {
    kod: string;
    ad: string;
    foto: string;
    metin: string;
    maddeler: string[];
};

export const sektorler: Sektor[] = [
    {
        kod: 'konaklama',
        ad: 'Kaplıca, apart, otel',
        foto: 'kaplica',
        metin: 'Şehir dışından gelen misafir seni haritada bulur. Oda ve havuz fotoğrafları güncel, sezon saatleri doğru, her misafir yorumuna hızlı yanıt.',
        maddeler: [
            'Sezon ve bayram saatleri',
            'Oda / havuz fotoğraf takvimi',
            'Misafir yorumlarına iki dilde yanıt',
        ],
    },
    {
        kod: 'yeme_icme',
        ad: 'Restoran ve kafe',
        foto: 'kafe',
        metin: 'Menü ve günün yemeği gönderileri, “açık mı?” sorusuna doğru saat. 5 yıldızın içindeki “çok bekledik” şikâyeti gözden kaçmaz.',
        maddeler: [
            'Haftalık menü gönderisi',
            'Gizli şikâyet etiketleri',
            'Masa standı ile yorum toplama',
        ],
    },
    {
        kod: 'hizmet',
        ad: 'Kuaför, klinik, oto servis',
        foto: 'esnaf',
        metin: 'Randevu bağlantısı, hizmet listesi ve güven veren yanıtlar. Memnun müşteri tezgâhtaki standı okutup yorum bırakır.',
        maddeler: [
            'Randevu düğmesi',
            'Hizmet ve fiyat listesi',
            'Personel övgülerinin takibi',
        ],
    },
    {
        kod: 'insaat',
        ad: 'Müteahhit ve emlak',
        foto: 'insaat',
        metin: 'Proje görselleri, konum ve tanıtım sitesiyle birlikte görünürlük. Gurbetçi alıcı projeyi Google’da ilk bakışta görür.',
        maddeler: [
            'Proje fotoğraf galerisi',
            'Tanıtım sitesi + harita',
            'Gönderilerle satış duyurusu',
        ],
    },
];

export type Soru = { s: string; c: string };

export const sorular: Soru[] = [
    {
        s: 'Bağbot yanıtları kendi kendine mi yayınlıyor?',
        c: 'Hayır. Bağbot taslağı hazırlar; sen panelden ya da e-postadaki düğmeyle onaylarsın. İstersen onayı ekibimize bırakabilirsin. Onaysız tek kelime yayınlanmaz.',
    },
    {
        s: 'Google profilim size mi geçiyor?',
        c: 'Hayır, sahibi sen kalırsın. Google’ın kendi izin ekranıyla Bağbot’a yönetim izni verirsin; Google şifreni hiçbir zaman istemeyiz. İzni istediğin an tek tıkla kaldırırsın.',
    },
    {
        s: 'Kötü yorumu sildirebilir misiniz?',
        c: 'Yalnızca Google kurallarına aykırı yorumlar (hakaret, sahte, rakipten gelen) için kaldırma başvurusu hazırlarız. Kararı Google verir. Diğer kötü yorumlarda en iyi yol hızlı ve özenli bir yanıttır.',
    },
    {
        s: 'Haritada birinci sırayı garanti ediyor musunuz?',
        c: 'Kimse edemez; Google sıralama için ödeme almaz. Biz sıralamayı etkileyen her şeyi eksiksiz ve güncel tutarız, sonucu her hafta rakamla gösteririz.',
    },
    {
        s: 'Bildirimler nasıl geliyor?',
        c: 'Tamamı e-postayla: kötü yorumda anında uyarı (yanıt taslağıyla birlikte), her sabah 08:30’da günlük özet ve pazartesi haftalık PDF rapor. Hangilerini alacağını panelden seçersin.',
    },
    {
        s: 'Fiyatlar neden sitede yazmıyor?',
        c: 'Şube sayısı, yorum yoğunluğu, fotoğraf çekimi ve site ihtiyacı işletmeden işletmeye değişiyor. 15 dakikalık görüşmede ihtiyacını dinleyip işletmene özel teklif veriyoruz.',
    },
    {
        s: 'Yıllık ödemenin bir avantajı var mı?',
        c: 'Yıllık peşin ödemede işletmene özel tasarlanmış Google + Instagram stant setini (QR + NFC) ve kurulumunu hediye ediyoruz.',
    },
    {
        s: 'Sözleşme süresi ne kadar, nasıl ayrılırım?',
        c: 'Aylık ya da yıllık çalışırız. Dönem bitiminden 15 gün önce haber vermen yeterli; Google bağlantımızı kaldırırız, profilin senin hesabında kalır.',
    },
    {
        s: 'Kişisel verilere ne oluyor?',
        c: 'Yorumlar ve panel hesapları KVKK’ya uygun işlenir; erişim anahtarları şifreli saklanır, her onay kayda geçer. Stant taramalarında kişiyi tanıtan bilgi tutulmaz. Ayrıntılar KVKK aydınlatma metninde.',
    },
];
