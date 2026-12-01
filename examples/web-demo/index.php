<?php

declare(strict_types=1);

session_start();

require __DIR__ . '/../../vendor/autoload.php';

use Icannettr\DijitalVergi\DijitalVergiClient;
use Icannettr\DijitalVergi\Exceptions\ApiException;

$client = new DijitalVergiClient();
$error = null;
$invoices = null;

if (isset($_GET['logout'])) {
    if (!empty($_SESSION['gib_token'])) {
        $client->setToken((string) $_SESSION['gib_token']);
        $client->auth()->logout();
    }
    session_destroy();
    header('Location: /');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['userid'], $_POST['sifre'], $_POST['dk'], $_POST['cid'])) {
    try {
        $login = $client->auth()->login(
            userId: (string) $_POST['userid'],
            password: (string) $_POST['sifre'],
            captchaCode: (string) $_POST['dk'],
            captchaId: (string) $_POST['cid'],
        );

        if ($login->authenticated && $login->token !== null) {
            $_SESSION['gib_token'] = $login->token;
            header('Location: /');
            exit;
        }

        if ($login->twoFactorRequired) {
            $error = 'Bu hesapta 2FA aktif. 2FA örneği için examples/cli-demo.php dosyasını inceleyin.';
        }
    } catch (ApiException $e) {
        $error = $e->getMessage();
    }
}

$captcha = null;
if (!empty($_SESSION['gib_token'])) {
    $client->setToken((string) $_SESSION['gib_token']);
    try {
        $end = new DateTimeImmutable('today');
        $start = $end->modify('-6 days');
        $invoices = $client->eArsiv()->listIncomingInvoices($start, $end, pageNo: 1, pageSize: 20);
    } catch (ApiException $e) {
        $error = $e->getMessage();
        unset($_SESSION['gib_token']);
    }
}

if (empty($_SESSION['gib_token'])) {
    try {
        $captcha = $client->auth()->getCaptcha();
    } catch (ApiException $e) {
        $error = $e->getMessage();
    }
}
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>icannettr/dijital-vergi — Web Demo</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; max-width: 860px; margin: 40px auto; padding: 0 16px; color: #1f2937; }
        .card { border: 1px solid #e5e7eb; border-radius: 10px; padding: 24px; background: #fff; }
        .field { margin-bottom: 14px; }
        label { display: block; font-weight: 600; margin-bottom: 4px; }
        input { width: 100%; max-width: 340px; padding: 8px 10px; border: 1px solid #d1d5db; border-radius: 6px; }
        button { padding: 10px 18px; border: 0; border-radius: 6px; background: #2563eb; color: #fff; font-weight: 600; cursor: pointer; }
        .error { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; padding: 10px 14px; border-radius: 6px; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { border-bottom: 1px solid #e5e7eb; text-align: left; padding: 8px; font-size: 14px; }
    </style>
</head>
<body>
<h1>Dijital Vergi Dairesi — Web Demo</h1>

<?php if ($error !== null): ?>
    <div class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<?php if ($invoices !== null): ?>
    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;">
            <h2>Son 7 Günlük Gelen e-Arşiv Faturalar (<?= $invoices->pageDetail->total ?>)</h2>
            <a href="?logout=1">Güvenli Çıkış</a>
        </div>
        <table>
            <thead>
                <tr><th>Tarih</th><th>Fatura No</th><th>VKN/TCKN</th><th>Unvan</th><th>Ödenecek</th></tr>
            </thead>
            <tbody>
                <?php foreach ($invoices->items as $inv): ?>
                    <tr>
                        <td><?= htmlspecialchars($inv->duzenlenmeTarihi, ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($inv->faturaNo, ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($inv->tcknVkn, ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($inv->unvan, ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= number_format($inv->odenecekTutar, 2, ',', '.') . ' ' . htmlspecialchars($inv->paraBirimi, ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php elseif ($captcha !== null): ?>
    <div class="card">
        <form method="post">
            <input type="hidden" name="cid" value="<?= htmlspecialchars($captcha->cid, ENT_QUOTES, 'UTF-8') ?>">
            <div class="field">
                <label for="userid">TCKN / VKN / Kullanıcı Kodu</label>
                <input id="userid" name="userid" maxlength="11" required autocomplete="off">
            </div>
            <div class="field">
                <label for="sifre">Şifre (6 Hane)</label>
                <input id="sifre" name="sifre" type="password" maxlength="6" required autocomplete="off">
            </div>
            <div class="field">
                <label>Doğrulama Kodu</label>
                <div style="margin-bottom:8px;">
                    <img src="<?= htmlspecialchars($captcha->toDataUri(), ENT_QUOTES, 'UTF-8') ?>" alt="CAPTCHA">
                </div>
                <input id="dk" name="dk" maxlength="6" required autocomplete="off">
            </div>
            <button type="submit">Giriş Yap</button>
        </form>
    </div>
<?php endif; ?>
</body>
</html>
