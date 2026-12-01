# Değişiklik Günlüğü (Changelog)

## [0.1.0] - 2026-12-01

### Eklenenler
- **Kimlik Doğrulama (`AuthService`):** İki adımlı CAPTCHA doğrulaması (`getCaptcha`, `login`), 2FA SMS/Mobil Bildirim OTP (`sendOtp`, `verifyOtp`, `cancelTwoFactor`), `getUserInfo` ve `logout`.
- **Gelen e-Arşiv Faturaları (`EArsivService`):** Mücbir sebep yetki kontrolü (`checkMucbirSebep`), sayfalı (`listIncomingInvoices`) ve toplu (`listAllIncomingInvoices`) fatura sorgulama.
- **Borç Bilgileri (`DebtService`):** Kategori bazlı borç özeti (`getSummary`), sayfalı ve filtrelenebilir borç kalemleri (`listDebts`, `listAllDebts`).
- **e-Tebligat (`ETebligatService`):** Aktivasyon sorgulama, tebligat sayıları, listeleme, zarf açma, belge/ek listeleme, indirme linki alma ve arşivleme.
- **POS İşlem Bilgilerim (`PosService`):** Banka ve Ödeme/e-Para Kuruluşu POS işlem bilgileri sorgulama.
- **SSL / CA Bundle:** Windows dahil tüm platformlarda sıfır ayar ile tam SSL doğrulaması (`composer/ca-bundle`).
- **Örnekler ve Testler:** CLI demo (`examples/cli-demo.php`), Web demo (`examples/web-demo/index.php`), GitHub Actions CI ve PHPUnit test paketi.
