# ibrcan/dijital-vergi

GİB **Dijital Vergi Dairesi** (`https://dijital.gib.gov.tr`) için modern **PHP 8.4+** SDK.

Resim doğrulama kodunu (CAPTCHA) otomatik kırmaya çalışmaz; bunun yerine **iki adımlı (human-in-the-loop)** bir akış sunar: kütüphane doğrulama görselini ve `cid` anahtarını uygulamanıza verir, kullanıcı görseli okuyup kodu girer ve kütüphane oturumu açarak verileri çeker.

## Özellikler ve Yol Haritası

- [x] **Faz 1 — Kimlik Doğrulama:** İki adımlı CAPTCHA girişi, 2FA (SMS / Mobil Bildirim OTP), kullanıcı bilgisi ve güvenli çıkış
- [x] **Faz 1 — Gelen e-Arşiv Faturalar:** Mücbir sebep kontrolü, tarih aralığına göre sayfalı veya toplu fatura listeleme
- [x] **Faz 2 — Borç Bilgileri:** Özet ve detaylı borç sorgulama
- [x] **Faz 3 — e-Tebligat:** Tebligat listeleme, zarf açma, ek/belge indirme ve arşivleme
- [x] **Faz 4 — POS İşlem Bilgilerim:** Banka ve ödeme/e-para kuruluşu POS hareketleri
- [x] **Faz 5 — Tahakkuklarım & Alındılar:** Tahakkuk fişi listeleme/PDF linki (`tahakkuk-goruntule`), ödeme alındıları listeleme/PDF linki (`alindi-indir`), ödeme ve ödeme detay sorgulama

## Gereksinimler

- PHP `^8.4`
- `ext-json`
- Composer

## Kurulum

```bash
composer require ibrcan/dijital-vergi
```

## Hızlı Başlangıç

### 1. Adım: CAPTCHA Görselini Alın

```php
<?php

use Ibrcan\DijitalVergi\DijitalVergiClient;

$client = new DijitalVergiClient();
$captcha = $client->auth()->getCaptcha();

// Web uygulamasında <img src="<?= $captcha->toDataUri() ?>"> olarak gösterebilirsiniz.
// $captcha->cid değerini session veya hidden input içinde saklayın.
$dataUri = $captcha->toDataUri();
$cid = $captcha->cid;
```

### 2. Adım: Kullanıcı Kodu, Şifre ve CAPTCHA ile Giriş Yapın

```php
<?php

use Ibrcan\DijitalVergi\DijitalVergiClient;
use Ibrcan\DijitalVergi\Enums\TwoFactorChannel;

$client = new DijitalVergiClient();

$login = $client->auth()->login(
    userId: $_POST['userid'],      // TCKN / VKN / Kullanıcı Kodu
    password: $_POST['sifre'],     // 6 haneli şifre
    captchaCode: $_POST['dk'],     // Kullanıcının resimden okuduğu kod
    captchaId: $_POST['cid'],      // 1. adımdan gelen cid
);

// Hesapta 2FA (iki adımlı doğrulama) aktifse:
if ($login->twoFactorRequired && $login->twoFactorUuid !== null) {
    $client->auth()->sendOtp($login->twoFactorUuid, TwoFactorChannel::Sms);
    // Kullanıcıdan SMS kodunu alıp doğrulayın:
    $login = $client->auth()->verifyOtp($login->twoFactorUuid, $_POST['sms_code']);
}

// Dönen Bearer token'ı oturumunuzda saklayıp sonraki isteklerde tekrar kullanabilirsiniz:
$token = $login->token;
```

### 3. Adım: Gelen e-Arşiv Faturalarını Çekin

```php
<?php

use Ibrcan\DijitalVergi\DijitalVergiClient;

$client = (new DijitalVergiClient())->setToken($token);

// Tek sayfa sorgulama (DD/MM/YYYY, YYYY-MM-DD veya DateTimeInterface kabul eder)
$page = $client->eArsiv()->listIncomingInvoices(
    startDate: '2026-11-01',
    endDate: '2026-11-07',
    pageNo: 1,
    pageSize: 20,
);

foreach ($page->items as $invoice) {
    echo "{$invoice->duzenlenmeTarihi} - {$invoice->faturaNo} - {$invoice->unvan}: {$invoice->odenecekTutar} {$invoice->paraBirimi}\n";
}

// Veya tüm sayfaları tek seferde çekin:
$allInvoices = $client->eArsiv()->listAllIncomingInvoices('2026-11-01', '2026-11-07');

// Borç özeti ve detaylı borç kalemleri:
$debtSummary = $client->debts()->getSummary();
$debts = $client->debts()->listDebts(pageNo: 1, pageSize: 20);

foreach ($debts->items as $debt) {
    echo "{$debt->vdAdi} | {$debt->vergiTuru} | Vade: {$debt->vadeTarihi} | {$debt->toplam} TRY\n";
}

// e-Tebligat sayıları ve aktif tebligatlar:
$counts = $client->eTebligat()->getCounts();
$notifications = $client->eTebligat()->listNotifications(archived: false);

// POS işlem bilgileri (Banka & Ödeme/e-Para Kuruluşu):
$bankPos = $client->pos()->listBankTransactions(2026, 11);
$payPos = $client->pos()->listPaymentInstitutionTransactions(2026, 11);

// Tahakkuk fişleri ve tekil Tahakkuk Fişi PDF linki:
$accruals = $client->tahakkuk()->listAccruals('2026-01', '2026-12');
foreach ($accruals->items as $item) {
    $pdfLink = $client->tahakkuk()->getSlipPdfLink($item);
}

// Ödeme alındıları, filtre seçenekleri ve PDF/Excel dışa aktarım:
$receipts = $client->tahsilat()->listReceipts(2026);
// $receipts->vergiDaireleri ve $receipts->vergiTurleri filtre listeleri hazırdır
foreach ($receipts->items as $alindi) {
    if ($alindi->downloadable) {
        $pdfLink = $client->tahsilat()->getReceiptPdfLink($alindi);
        // URL veya BASE64 data URI fark etmeksizin diske kaydedin:
        $client->saveReportToFile($pdfLink, "alindi-{$alindi->alindiNo}.pdf");
    }
}

// Alındı listesi Excel (detaylı/detaysız) veya PDF dışa aktarımı:
$excelLink = $client->tahsilat()->exportReceiptsExcelLink(2026, detailed: true);
$client->saveReportToFile($excelLink, 'alindilar-2026.xlsx');

// İşiniz bitince oturumu kapatın:
$client->auth()->logout();
```

## CLI ve Web Demo

Gerçek hesabınızla terminalden hemen denemek için:

```bash
php examples/cli-demo.php
```

CAPTCHA görselini doğrudan tarayıcıda görmek için yerleşik PHP sunucusuyla web demoyu başlatabilirsiniz:

```bash
php -S localhost:8000 -t examples/web-demo
```

## Testleri Çalıştırma

```bash
composer test
```

## API Dokümantasyonu

Portaldan çıkarılan tüm fazlara ait endpoint haritası için [docs/API.md](docs/API.md) dosyasına bakabilirsiniz.

## Sorumluluk Reddi

Bu kütüphane Gelir İdaresi Başkanlığı (GİB) ile resmi bir bağlantısı olmayan, topluluk odaklı açık kaynak bir projedir. Yalnızca kendi yetkili hesaplarınızla ve ilgili mevzuata uygun şekilde kullanınız.

## Lisans

MIT
