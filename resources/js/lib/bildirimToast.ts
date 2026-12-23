import { router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import type { Bildirim } from '@/types/bagbot';

/** Sunucudan gelen back()->with('basari'|'hata') mesajlarını ekranda bildirim olarak gösterir. */
export function bildirimleriDinle(): void {
    router.on('success', (olay) => {
        const b = (olay as CustomEvent).detail?.page?.props?.bildirim as
            | Bildirim
            | undefined;
        if (b?.basari) {
            toast.success(b.basari);
        }
        if (b?.hata) {
            toast.error(b.hata);
        }
    });
}
