export type IsletmeOzet = {
    id: number;
    ad: string;
    slug: string;
    sektor: string | null;
    google: boolean;
    onaylayabilir: boolean;
    bekleyen: { yorum: number; icerik: number };
    digerleri: { ad: string; slug: string }[];
};

export type SiteBilgisi = {
    firma: {
        unvan: string;
        adres?: string;
        ilce?: string;
        il?: string;
        telefon?: string;
        eposta?: string;
        instagram?: string;
        calisma_saatleri?: string;
    };
};

export type Bildirim = { basari?: string; hata?: string };

export type GoogleOzet = {
    durum: string;
    hazir: boolean;
    eposta: string | null;
    konum: string | null;
    son_senkron: string | null;
    hata: string | null;
} | null;

export type Taslak = {
    id: number;
    metin: string;
    kaynak: string;
    hata: string | null;
};

export type YorumKaydi = {
    id: number;
    yazar: string;
    foto: string | null;
    puan: number;
    metin: string | null;
    tarih: string;
    once: string;
    durum: string;
    durum_etiket: string;
    kotu: boolean;
    yanit: string | null;
    yanit_tarihi: string | null;
    taslak: Taslak | null;
};

export type Degisimli = { deger: number; degisim: number | null };

export type DonemOzeti = {
    donem: { baslangic: string; bitis: string; gun: number };
    performans: {
        goruntulenme: Degisimli;
        web: Degisimli;
        arama: Degisimli;
        yol: Degisimli;
    };
    gunluk: { tarih: string; goruntulenme: number; etkilesim: number }[];
    yorum: {
        yeni: number;
        ortalama: number;
        kotu: number;
        yanitlanan: number;
        genel_puan: number;
        toplam: number;
        yanit_orani: number;
    };
    icerik: { gonderi: number; fotograf: number };
    stand: number;
};

export type ProfilSagligi = {
    puan: number;
    maddeler: { ad: string; tamam: boolean; oneri: string; agirlik: number }[];
};

export type Sayfalama<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    links: { url: string | null; label: string; active: boolean }[];
};
