<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Ibrcan\DijitalVergi\DijitalVergiClient;
use Ibrcan\DijitalVergi\Enums\TwoFactorChannel;
use Ibrcan\DijitalVergi\Exceptions\ApiException;

$client = new DijitalVergiClient();

try {
    echo "1) Doğrulama kodu (CAPTCHA) alınıyor...\n";
    $captcha = $client->auth()->getCaptcha();
    $captchaPath = __DIR__ . '/../captcha.png';
    $captcha->saveToFile($captchaPath);
    echo "   CAPTCHA görseli kaydedildi: {$captchaPath}\n";
    echo "   Lütfen görseli açıp doğrulama kodunu okuyun.\n\n";

    $userId = trim((string) readline('TCKN / VKN / Kullanıcı Kodu: '));
    $password = trim((string) readline('Şifre (6 hane): '));
    $captchaCode = trim((string) readline('Doğrulama Kodu: '));

    echo "\n2) Giriş yapılıyor...\n";
    $loginResult = $client->auth()->login(
        userId: $userId,
        password: $password,
        captchaCode: $captchaCode,
        captchaId: $captcha->cid,
    );

    if ($loginResult->twoFactorRequired && $loginResult->twoFactorUuid !== null) {
        echo "   2FA doğrulaması gerekiyor. SMS kodu gönderiliyor...\n";
        $client->auth()->sendOtp($loginResult->twoFactorUuid, TwoFactorChannel::Sms);
        $otpCode = trim((string) readline('SMS Onay Kodu: '));
        $loginResult = $client->auth()->verifyOtp($loginResult->twoFactorUuid, $otpCode);
    }

    echo "   Giriş başarılı!\n\n";

    echo "3) Mücbir sebep yetkisi kontrol ediliyor...\n";
    $mucbir = $client->eArsiv()->checkMucbirSebep();
    $days = $mucbir->maxDateRangeDays();
    echo "   İzin verilen maksimum tarih aralığı: {$days} gün\n\n";

    $endDate = new DateTimeImmutable('today');
    $startDate = $endDate->modify('-' . ($days - 1) . ' days');

    echo sprintf(
        "4) Gelen e-Arşiv faturaları sorgulanıyor (%s - %s)...\n",
        $startDate->format('d/m/Y'),
        $endDate->format('d/m/Y'),
    );

    $result = $client->eArsiv()->listIncomingInvoices($startDate, $endDate, pageNo: 1, pageSize: 20);

    echo "   Toplam kayıt: {$result->pageDetail->total}\n";
    echo str_repeat('-', 90) . "\n";

    foreach ($result->items as $invoice) {
        echo sprintf(
            "%s | %s | %s | %s | %.2f %s\n",
            $invoice->duzenlenmeTarihi,
            $invoice->faturaNo,
            $invoice->tcknVkn,
            $invoice->unvan,
            $invoice->odenecekTutar,
            $invoice->paraBirimi,
        );
    }

    echo str_repeat('-', 90) . "\n\n";

    echo "5) Borç özeti ve borç kalemleri sorgulanıyor...\n";
    $debtSummary = $client->debts()->getSummary();
    echo sprintf("   Özet toplam borç: %.2f TRY\n", $debtSummary->totalDebt());

    $debts = $client->debts()->listDebts(pageNo: 1, pageSize: 20);
    echo sprintf("   Toplam borç kalemi: %d (Tüm borçlar: %.2f TRY)\n", $debts->pageDetail->total, $debts->tumBorclar);

    if (!$debts->isEmpty()) {
        echo str_repeat('-', 90) . "\n";
        foreach ($debts->items as $debt) {
            echo sprintf(
                "%s | %s | %s | Vade: %s | Toplam: %.2f TRY\n",
                $debt->vdAdi,
                $debt->vergiTuru,
                $debt->donem,
                $debt->vadeTarihi,
                $debt->toplam,
            );
        }
        echo str_repeat('-', 90) . "\n";
    }

    echo "\n6) e-Tebligat sayıları ve son tebligatlar sorgulanıyor...\n";
    $counts = $client->eTebligat()->getCounts();
    echo sprintf(
        "   Okunmamış: %d | Okunmuş: %d | Arşivlenmiş: %d\n",
        $counts->okunmamis,
        $counts->okunmus,
        $counts->arsivlenmis,
    );

    $notifications = $client->eTebligat()->listNotifications(archived: false, pageNo: 1, pageSize: 10);
    echo sprintf("   Aktif tebligat sayısı: %d\n", $notifications->pageDetail->total);

    if (!$notifications->isEmpty()) {
        echo str_repeat('-', 90) . "\n";
        foreach ($notifications->items as $item) {
            echo sprintf(
                "%s | %s | %s | %s | %s\n",
                $item->tebligZamani ?? '-',
                $item->belgeNo,
                $item->kurumAciklama,
                $item->belgeTuruAciklama,
                $item->isRead() ? 'Okundu' : 'Okunmadı',
            );
        }
        echo str_repeat('-', 90) . "\n";
    }

    $prevMonth = (new DateTimeImmutable('first day of last month'));
    $posYear = $prevMonth->format('Y');
    $posMonth = $prevMonth->format('m');

    echo "\n7) POS İşlem Bilgileri sorgulanıyor ({$posMonth}/{$posYear})...\n";
    $bankPos = $client->pos()->listBankTransactions($posYear, $posMonth, pageNo: 1, pageSize: 20);
    echo sprintf("   Banka POS kayıt sayısı: %d\n", $bankPos->pageDetail->total);
    foreach ($bankPos->items as $tx) {
        echo sprintf("   [BANKA] %s | %s | Üye İşyeri: %s | %.2f TRY\n", $tx->vkn, $tx->unvan, $tx->uyeIsyeriNo, $tx->tutar);
    }

    $payPos = $client->pos()->listPaymentInstitutionTransactions($posYear, $posMonth, pageNo: 1, pageSize: 20);
    echo sprintf("   Ödeme/e-Para Kuruluşu POS kayıt sayısı: %d\n", $payPos->pageDetail->total);
    foreach ($payPos->items as $tx) {
        echo sprintf("   [ÖDEME] %s | %s | Üye İşyeri: %s | %.2f TRY\n", $tx->vkn, $tx->unvan, $tx->uyeIsyeriNo, $tx->tutar);
    }

    $currentYear = (new DateTimeImmutable('today'))->format('Y');

    echo "\n8) Tahakkuk fişleri sorgulanıyor ({$currentYear}01 - {$currentYear}12)...\n";
    $accruals = $client->tahakkuk()->listAccruals($currentYear . '01', $currentYear . '12', pageNo: 1, pageSize: 5);
    echo sprintf("   Toplam tahakkuk: %d\n", $accruals->pageDetail->total);
    foreach ($accruals->items as $thk) {
        $pdfLink = $client->tahakkuk()->getSlipPdfLink($thk);
        echo sprintf("   %s | %s | %s | PDF: %s\n", $thk->kabulTarihi, $thk->fisNo, $thk->vergiKodu, substr($pdfLink, 0, 80));
    }

    echo "\n9) Ödeme alındıları sorgulanıyor ({$currentYear})...\n";
    $receipts = $client->tahsilat()->listReceipts($currentYear, pageNo: 1, pageSize: 5);
    echo sprintf("   Toplam alındı: %d\n", $receipts->pageDetail->total);
    foreach ($receipts->items as $alindi) {
        $pdfLink = $alindi->downloadable ? $client->tahsilat()->getReceiptPdfLink($alindi) : '(indirilemez)';
        echo sprintf("   %s | %s | %.2f TRY | PDF: %s\n", $alindi->islemTarihi, $alindi->alindiNo, $alindi->toplamOdenen, substr($pdfLink, 0, 80));
    }
} catch (ApiException $e) {
    fwrite(STDERR, "API Hatası ({$e->statusCode}): {$e->getMessage()}\n");
    exit(1);
} finally {
    if ($client->isAuthenticated()) {
        $client->auth()->logout();
        echo "\nOturum güvenli şekilde kapatıldı.\n";
    }
}
