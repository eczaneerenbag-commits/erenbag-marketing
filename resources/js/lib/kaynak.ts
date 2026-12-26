/**
 * Reklam ve gönderi linklerindeki utm_* parametrelerini oturum boyunca saklar.
 * Ziyaretçi ana sayfaya gelip sonra teklif formunu doldurursa kaynak kaybolmaz.
 */
const ANAHTAR = 'bagbot-kaynak';
const ALANLAR = [
    'utm_source',
    'utm_medium',
    'utm_campaign',
    'utm_content',
] as const;

export type Kaynak = Partial<Record<(typeof ALANLAR)[number], string>>;

export function kaynagiYakala(): void {
    if (typeof window === 'undefined') {
        return;
    }
    const sorgu = new URLSearchParams(window.location.search);
    const bulunan: Kaynak = {};
    for (const a of ALANLAR) {
        const v = sorgu.get(a);
        if (v) {
            bulunan[a] = v.slice(0, 100);
        }
    }
    if (Object.keys(bulunan).length) {
        try {
            sessionStorage.setItem(ANAHTAR, JSON.stringify(bulunan));
        } catch {
            /* gizli sekme: kaynak yalnızca bu sayfada kalır */
        }
    }
}

export function kaynak(): Kaynak {
    if (typeof window === 'undefined') {
        return {};
    }
    kaynagiYakala();
    try {
        return JSON.parse(sessionStorage.getItem(ANAHTAR) ?? '{}') as Kaynak;
    } catch {
        return {};
    }
}
