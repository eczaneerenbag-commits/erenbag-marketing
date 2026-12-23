<?php

namespace App\Filament\Pages;

use App\Moduller\Denetim\Models\DenetimKaydi;
use App\Moduller\Site\Models\Ayar;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Arr;
use UnitEnum;

/**
 * Firma, ödeme (havale), bildirim ve Bağbot kuralları. Gizli anahtarlar (Google, Anthropic, AWS) .env'dedir.
 *
 * @property-read Schema $form Filament'in form() tanımından ürettiği şema
 */
class Ayarlar extends Page
{
    protected string $view = 'filament.pages.ayarlar';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Yönetim';

    protected static ?string $title = 'Ayarlar';

    protected static ?int $navigationSort = 9;

    protected static ?string $slug = 'ayarlar';

    /** @var array<string, mixed> */
    public ?array $data = [];

    private const GRUPLAR = ['firma', 'odeme', 'bildirim', 'bagbot'];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_admin;
    }

    public function getSubheading(): ?string
    {
        return 'Sitede ve e-postalarda görünen firma bilgileri, havale hesabı, ekip bildirimleri ve Bağbot kuralları.';
    }

    public function mount(): void
    {
        $veri = [];
        foreach (Ayar::hepsi() as $k => $v) {
            Arr::set($veri, $k, $v);
        }
        $this->form->fill($veri);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Tabs::make('ayarlar')->persistTabInQueryString()->tabs([
                Tab::make('Firma')->icon(Heroicon::OutlinedBuildingOffice2)->schema([
                    Section::make('İletişim')->description('Vitrin sitesinin alt bilgisinde, teklif sayfasında ve yasal metinlerde görünür.')->columns(2)->schema([
                        TextInput::make('firma.unvan')->label('Ticari unvan')->required()->maxLength(120),
                        TextInput::make('firma.telefon')->label('Telefon')->tel()->maxLength(20),
                        TextInput::make('firma.eposta')->label('E-posta')->email()->maxLength(120),
                        TextInput::make('firma.instagram')->label('Instagram kullanıcı adı')->prefix('@')->maxLength(60),
                        TextInput::make('firma.adres')->label('Adres')->maxLength(200)->columnSpanFull(),
                        TextInput::make('firma.ilce')->label('İlçe')->maxLength(60),
                        TextInput::make('firma.il')->label('İl')->maxLength(60),
                        TextInput::make('firma.calisma_saatleri')->label('Çalışma saatleri')->maxLength(80),
                    ]),
                    Section::make('Resmi bilgiler')->description('Yasal metinlerde yer tutucuların yerine yazılır.')->columns(3)->schema([
                        TextInput::make('firma.vergi_dairesi')->label('Vergi dairesi')->maxLength(80),
                        TextInput::make('firma.vkn')->label('Vergi no / TCKN')->maxLength(11),
                        TextInput::make('firma.mersis')->label('MERSİS no')->maxLength(16),
                    ]),
                ]),

                Tab::make('Ödeme')->icon(Heroicon::OutlinedBanknotes)->schema([
                    Section::make('Havale / EFT hesabı')->description('Ödeme hatırlatma e-postalarında ve müşteri panelinde gösterilir.')->columns(2)->schema([
                        TextInput::make('odeme.banka')->label('Banka')->maxLength(80),
                        TextInput::make('odeme.hesap_sahibi')->label('Hesap sahibi')->maxLength(120),
                        TextInput::make('odeme.iban')->label('IBAN')->maxLength(34)
                            ->rule('nullable')->rule('regex:/^TR\d{2}\s?(\d{4}\s?){5}\d{2}$/')->validationMessages(['regex' => 'TR ile başlayan 26 haneli IBAN gir.'])
                            ->dehydrateStateUsing(fn ($state) => $state ? strtoupper(preg_replace('/\s+/', '', $state)) : $state),
                        TextInput::make('odeme.vade_gun')->label('Ödeme vadesi')->numeric()->minValue(1)->maxValue(30)->suffix('gün')->required(),
                    ]),
                ]),

                Tab::make('Bildirim')->icon(Heroicon::OutlinedBell)->schema([
                    Section::make()->schema([
                        TextInput::make('bildirim.ekip_eposta')->label('Ekip bildirim e-postası')->maxLength(250)
                            ->helperText('Yeni teklif, ekibe bırakılan yorum, geciken ödeme bildirimleri. Birden fazlaysa virgülle ayır. Yönetim paneli kullanıcılarına ayrıca gider.'),
                    ]),
                ]),

                Tab::make('Bağbot')->icon(Heroicon::OutlinedCpuChip)->schema([
                    Section::make('Kurallar')->columns(2)->schema([
                        TextInput::make('bagbot.kotu_yorum_esigi')->label('Kötü yorum eşiği')->numeric()->minValue(1)->maxValue(4)->suffix('★ ve altı')->required()
                            ->helperText('Bu puan ve altındaki yeni yorumda işletmeye anında e-posta gider.'),
                        TextInput::make('bagbot.hatirlatma_saat')->label('Onay hatırlatma süresi')->numeric()->minValue(2)->maxValue(72)->suffix('saat')->required()
                            ->helperText('Taslak bu süre onaysız kalırsa hatırlatılır; kötü yorumsa ekibe düşer.'),
                    ]),
                ]),
            ]),
        ]);
    }

    public function kaydet(): void
    {
        $veri = $this->form->getState();
        $duz = [];
        foreach (self::GRUPLAR as $grup) {
            foreach (($veri[$grup] ?? []) as $k => $v) {
                $duz["$grup.$k"] = $v;
            }
        }
        $duz['bagbot.kotu_yorum_esigi'] = (int) ($duz['bagbot.kotu_yorum_esigi'] ?? 3);
        $duz['bagbot.hatirlatma_saat'] = (int) ($duz['bagbot.hatirlatma_saat'] ?? 24);
        $duz['odeme.vade_gun'] = (int) ($duz['odeme.vade_gun'] ?? 7);
        Ayar::kaydet($duz);
        DenetimKaydi::yaz('ayar.guncellendi', ayrinti: ['bolum' => 'site']);

        Notification::make()->title('Ayarlar kaydedildi')->success()->send();
    }
}
