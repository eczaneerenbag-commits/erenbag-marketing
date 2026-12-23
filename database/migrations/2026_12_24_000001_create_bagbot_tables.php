<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ——— Kullanıcı: ekip / yönetici bayrakları, iletişim ———
        Schema::table('users', function (Blueprint $table) {
            $table->string('telefon', 20)->nullable()->after('email');
            $table->boolean('is_admin')->default(false)->after('telefon');   // tam yetkili yönetici
            $table->boolean('is_ekip')->default(false)->after('is_admin');   // ajans ekibi (onay kuyruğu, işletmeler)
            $table->timestamp('kvkk_onay_at')->nullable()->after('is_ekip');
        });

        // ——— İşletme profili: başlangıç kitindeki "team" = Bağbot müşterisi işletme ———
        Schema::table('teams', function (Blueprint $table) {
            $table->string('durum', 20)->default('kurulum')->index()->after('is_personal'); // aday, kurulum, aktif, duraklatildi, ayrildi
            $table->string('sektor', 30)->nullable()->after('durum');
            $table->string('telefon', 20)->nullable();
            $table->string('eposta')->nullable();
            $table->string('adres')->nullable();
            $table->string('ilce', 60)->nullable();
            $table->string('il', 60)->nullable();
            $table->string('web_sitesi')->nullable();
            $table->string('instagram', 60)->nullable();
            $table->string('google_yorum_linki')->nullable();
            $table->string('yanit_tonu', 20)->default('samimi'); // samimi, resmi, kisa
            $table->string('yanit_imzasi', 120)->nullable();
            $table->text('yanit_notlari')->nullable();          // AI'nin bilmesi gerekenler (ör. "pazar kapalıyız")
            $table->json('bildirim_alicilari')->nullable();     // ek e-posta adresleri
            $table->json('bildirim_tercihleri')->nullable();    // anlik, gunluk, haftalik, hatirlatma
            $table->text('ekip_notlari')->nullable();           // yalnız yönetim panelinde
        });

        // ——— Google İşletme Profili bağlantısı (OAuth) ———
        Schema::create('google_baglantilari', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('baglayan_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('google_eposta')->nullable();
            $table->text('access_token')->nullable();   // şifreli (cast: encrypted)
            $table->text('refresh_token')->nullable();  // şifreli
            $table->timestamp('token_bitis_at')->nullable();
            $table->string('hesap_adi')->nullable();    // accounts/123
            $table->string('konum_adi')->nullable();    // locations/456
            $table->string('konum_basligi')->nullable();
            $table->string('durum', 20)->default('bagli'); // bagli, konum_secilmedi, hata, kesildi
            $table->timestamp('son_senkron_at')->nullable();
            $table->string('son_hata', 500)->nullable();
            $table->timestamps();
        });

        // ——— Yorumlar ve yanıt taslakları ———
        Schema::create('yorumlar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->string('google_adi')->unique();     // accounts/x/locations/y/reviews/z
            $table->string('yazar_adi')->nullable();
            $table->string('yazar_foto', 500)->nullable();
            $table->unsignedTinyInteger('puan');
            $table->text('metin')->nullable();
            $table->timestamp('yorum_tarihi')->index();
            $table->text('yanit_metni')->nullable();
            $table->timestamp('yanit_tarihi')->nullable();
            $table->string('durum', 20)->index();       // YorumDurumu
            $table->string('duygu', 10)->nullable();    // olumlu, notr, olumsuz
            $table->timestamp('uyari_gonderildi_at')->nullable();
            $table->timestamp('hatirlatma_at')->nullable();
            $table->timestamps();
            $table->index(['team_id', 'durum']);
        });

        Schema::create('yanit_taslaklari', function (Blueprint $table) {
            $table->id();
            $table->foreignId('yorum_id')->constrained('yorumlar')->cascadeOnDelete();
            $table->text('metin');
            $table->string('kaynak', 10);               // ai, sablon, elle
            $table->string('durum', 20)->default('bekliyor'); // bekliyor, onaylandi, eskidi
            $table->foreignId('olusturan_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('onaylayan_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('onaylandi_at')->nullable();
            $table->timestamp('yayinlandi_at')->nullable();
            $table->string('hata', 500)->nullable();
            $table->timestamps();
        });

        // ——— İçerik: Google gönderileri ve fotoğraflar ———
        Schema::create('gonderiler', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->string('tur', 20)->default('guncelleme'); // guncelleme, teklif, etkinlik
            $table->string('baslik')->nullable();
            $table->text('metin');
            $table->string('gorsel_yolu')->nullable();
            $table->string('eylem', 20)->nullable();          // LEARN_MORE, CALL, BOOK, ORDER
            $table->string('eylem_linki')->nullable();
            $table->timestamp('planlanan_at')->nullable()->index();
            $table->string('durum', 20)->index();             // IcerikDurumu
            $table->string('google_adi')->nullable();
            $table->foreignId('olusturan_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('onaylayan_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('onaylandi_at')->nullable();
            $table->timestamp('yayinlandi_at')->nullable();
            $table->string('hata', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('fotograflar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->string('yol');
            $table->string('kategori', 20)->default('diger'); // dis_mekan, ic_mekan, urun, ekip, diger
            $table->string('aciklama')->nullable();
            $table->timestamp('planlanan_at')->nullable()->index();
            $table->string('durum', 20)->index();             // IcerikDurumu
            $table->string('google_adi')->nullable();
            $table->foreignId('yukleyen_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('onaylayan_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('onaylandi_at')->nullable();
            $table->timestamp('yayinlandi_at')->nullable();
            $table->string('hata', 500)->nullable();
            $table->timestamps();
        });

        // ——— Performans (Google Business Profile Performance API, günlük) ———
        Schema::create('performans_kayitlari', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->date('tarih');
            $table->unsignedInteger('arama_goruntulenme')->default(0);
            $table->unsignedInteger('harita_goruntulenme')->default(0);
            $table->unsignedInteger('web_tiklama')->default(0);
            $table->unsignedInteger('arama_tiklama')->default(0);
            $table->unsignedInteger('yol_tarifi')->default(0);
            $table->timestamps();
            $table->unique(['team_id', 'tarih']);
        });

        // ——— QR / NFC stand linkleri ———
        Schema::create('kisa_linkler', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->string('kod', 16)->unique();
            $table->string('etiket', 80);                 // "Tezgâh standı", "Masa 4"
            $table->string('hedef_turu', 20);             // google_yorum, instagram, web, ozel
            $table->string('hedef_url', 500);
            $table->boolean('aktif')->default(true);
            $table->unsignedInteger('tarama_sayisi')->default(0);
            $table->timestamp('son_tarama_at')->nullable();
            $table->timestamps();
        });

        // Taramalar: kişisel veri tutulmaz (IP yok), yalnız kanal ve cihaz türü
        Schema::create('link_taramalari', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kisa_link_id')->constrained('kisa_linkler')->cascadeOnDelete();
            $table->string('kanal', 8);                   // qr, nfc, link
            $table->string('cihaz', 10);                  // mobil, masaustu
            $table->timestamp('created_at')->useCurrent()->index();
        });

        // ——— Abonelik ve tahsilat ———
        Schema::create('abonelikler', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->string('paket', 20);                  // baslangic, profesyonel, isletme_site
            $table->string('donem', 10);                  // aylik, yillik
            $table->decimal('tutar', 10, 2);              // dönem başı, KDV dahil
            $table->string('odeme_yontemi', 10)->default('havale'); // havale, kart
            $table->date('baslangic');
            $table->date('sonraki_odeme')->nullable();
            $table->string('durum', 20)->index();         // aktif, odeme_bekliyor, gecikmede, iptal
            $table->boolean('stand_hediye')->default(false);
            $table->timestamp('stand_teslim_at')->nullable();
            $table->timestamp('iptal_at')->nullable();
            $table->text('notlar')->nullable();
            $table->timestamps();
        });

        Schema::create('tahsilatlar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('abonelik_id')->constrained('abonelikler')->cascadeOnDelete();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->date('donem_baslangic');
            $table->date('donem_bitis');
            $table->decimal('tutar', 10, 2);
            $table->date('son_odeme_tarihi')->index();
            $table->string('durum', 20)->index();         // bekliyor, odendi, gecikti, iptal
            $table->string('yontem', 10)->nullable();
            $table->string('fatura_no', 40)->nullable();
            $table->timestamp('odendi_at')->nullable();
            $table->timestamp('hatirlatma_at')->nullable();
            $table->timestamps();
        });

        // ——— Teklif ve ücretsiz analiz talepleri (vitrin formu) ———
        Schema::create('teklif_talepleri', function (Blueprint $table) {
            $table->id();
            $table->string('tur', 10);                    // teklif, analiz
            $table->string('ad');
            $table->string('isletme_adi');
            $table->string('telefon', 20);
            $table->string('eposta')->nullable();
            $table->string('sektor', 30)->nullable();
            $table->string('ilce', 60)->nullable();
            $table->string('google_linki', 500)->nullable();
            $table->string('paket', 20)->nullable();
            $table->text('mesaj')->nullable();
            $table->string('durum', 20)->default('yeni')->index(); // yeni, arandi, teklif_verildi, kazanildi, kaybedildi
            $table->foreignId('team_id')->nullable()->constrained()->nullOnDelete();
            $table->text('notlar')->nullable();
            $table->timestamp('kvkk_onay_at');
            $table->timestamps();
        });

        // ——— Denetim kaydı: kim, neyi, ne zaman ———
        Schema::create('denetim_kayitlari', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('team_id')->nullable()->constrained()->nullOnDelete();
            $table->string('eylem', 60)->index();         // yanit.onaylandi, gonderi.yayinlandi, google.baglandi…
            $table->string('konu_turu', 60)->nullable();
            $table->unsignedBigInteger('konu_id')->nullable();
            $table->json('ayrinti')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        // ——— Site ayarları ve yasal metinler ———
        Schema::create('ayarlar', function (Blueprint $table) {
            $table->string('anahtar', 100)->primary();
            $table->json('deger')->nullable();
            $table->timestamps();
        });

        Schema::create('yasal_metinler', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->index();
            $table->string('baslik');
            $table->unsignedInteger('surum');
            $table->longText('icerik');
            $table->date('yururluk_tarihi');
            $table->foreignId('yayinlayan_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['slug', 'surum']);
        });

        Schema::create('onay_kayitlari', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('teklif_talebi_id')->nullable()->constrained('teklif_talepleri')->nullOnDelete();
            $table->string('eposta')->nullable();
            $table->string('tur', 40)->index();           // kvkk_aydinlatma, hizmet_sozlesmesi
            $table->unsignedInteger('belge_surumu')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('tarayici', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['onay_kayitlari', 'yasal_metinler', 'ayarlar', 'denetim_kayitlari', 'teklif_talepleri', 'tahsilatlar', 'abonelikler',
            'link_taramalari', 'kisa_linkler', 'performans_kayitlari', 'fotograflar', 'gonderiler', 'yanit_taslaklari', 'yorumlar', 'google_baglantilari'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('teams', fn (Blueprint $t) => $t->dropColumn(['durum', 'sektor', 'telefon', 'eposta', 'adres', 'ilce', 'il', 'web_sitesi', 'instagram',
            'google_yorum_linki', 'yanit_tonu', 'yanit_imzasi', 'yanit_notlari', 'bildirim_alicilari', 'bildirim_tercihleri', 'ekip_notlari']));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['telefon', 'is_admin', 'is_ekip', 'kvkk_onay_at']));
    }
};
