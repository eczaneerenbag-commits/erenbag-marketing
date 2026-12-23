<?php

// Erenbağ Marketing site ayarları. Panel > Ayarlar ekranından değişen değerler bunların yerine geçer (Ayar::al()).
return [
    'varsayilan' => [
        'firma' => [
            'unvan' => 'Erenbağ Marketing',
            'adres' => '',
            'ilce' => 'Sandıklı',
            'il' => 'Afyonkarahisar',
            'telefon' => '',
            'eposta' => '',
            'instagram' => '',
            'calisma_saatleri' => 'Hafta içi 09:00 – 18:00',
            'vkn' => '',
            'vergi_dairesi' => '',
            'mersis' => '',
        ],
        'odeme' => [
            'banka' => '',
            'hesap_sahibi' => '',
            'iban' => '',
            'vade_gun' => 7, // fatura kesildikten sonra ödeme süresi
        ],
        'bildirim' => [
            'ekip_eposta' => '', // yeni teklif, kötü yorum ve geciken ödeme bildirimleri
        ],
        'bagbot' => [
            'kotu_yorum_esigi' => 3,       // bu puan ve altı: anlık uyarı
            'hatirlatma_saat' => 24,       // taslak bu kadar saat onaysız kalırsa hatırlatma
        ],
    ],

    // Paketler (fiyat yok: teklif usulü). Ön yüzdeki karşılık: resources/js/lib/paketler.ts
    'paketler' => [
        'baslangic' => 'Başlangıç',
        'profesyonel' => 'Profesyonel',
        'isletme_site' => 'İşletme + Site',
    ],

    'sektorler' => [
        'konaklama' => 'Kaplıca, apart, otel',
        'yeme_icme' => 'Restoran ve kafe',
        'hizmet' => 'Kuaför, klinik, oto servis',
        'insaat' => 'Müteahhit ve emlak',
        'saglik' => 'Eczane, optik, sağlık',
        'perakende' => 'Mağaza ve perakende',
        'diger' => 'Diğer',
    ],

    // Yönetim paneli adresi: siteden link verilmez (.env → ADMIN_YOLU)
    'admin_yolu' => trim((string) env('ADMIN_YOLU', 'yonetim'), '/'),
];
