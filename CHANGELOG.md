# Değişiklik Günlüğü (Changelog)

## [0.2.0] - 2026-12-01

### Eklenenler
- **Tahakkuklarım (`TahakkukService`):** Dönem bazlı tahakkuk listeleme (`listAccruals`), tekil tahakkuk fişi PDF linki (`getSlipPdfLink` / `tahakkuk-goruntule`) ve liste PDF/Excel export (`exportListLink`).
- **Tahsilat Bilgilerim / Alındılar (`TahsilatService`):** Yıl bazlı alındı listeleme (`listReceipts` → `AlindiListResult` ile `vergiDaireleri`/`vergiTurleri` seçenekleri), toplu sayfalama (`listAllReceipts`, `listAllPayments`), tekil alındı PDF linki (`getReceiptPdfLink`), alındı & tahsilat PDF/Excel dışa aktarımları (`exportReceiptsPdfLink`, `exportReceiptsExcelLink`, `exportPaymentsPdfLink`, `exportPaymentsExcelLink`, `exportPaymentDetailsLink`), ödeme ve ödeme kırılım detayı sorgulama.
- **Rapor İndirme Yardımcıları (`DijitalVergiClient` / `HttpClient`):** Hem HTTP URL hem `data:...;base64,...` URI destekli `downloadReport()` ve `saveReportToFile()`.

## [0.1.0] - 2026-12-01

### Eklenenler
- **Kimlik Doğrulama (`AuthService`):** İki adımlı CAPTCHA doğrulaması (`getCaptcha`, `login`), 2FA SMS/Mobil Bildirim OTP (`sendOtp`, `verifyOtp`, `cancelTwoFactor`), `getUserInfo` ve `logout`.
- **Gelen e-Arşiv Faturaları (`EArsivService`):** Mücbir sebep yetki kontrolü (`checkMucbirSebep`), sayfalı (`listIncomingInvoices`) ve toplu (`listAllIncomingInvoices`) fatura sorgulama.
- **Borç Bilgileri (`DebtService`):** Kategori bazlı borç özeti (`getSummary`), sayfalı ve filtrelenebilir borç kalemleri (`listDebts`, `listAllDebts`).
- **e-Tebligat (`ETebligatService`):** Aktivasyon sorgulama, tebligat sayıları, listeleme, zarf açma, belge/ek listeleme, indirme linki alma ve arşivleme.
- **POS İşlem Bilgilerim (`PosService`):** Banka ve Ödeme/e-Para Kuruluşu POS işlem bilgileri sorgulama.
- **SSL / CA Bundle:** Windows dahil tüm platformlarda sıfır ayar ile tam SSL doğrulaması (`composer/ca-bundle`).
- **Örnekler ve Testler:** CLI demo (`examples/cli-demo.php`), Web demo (`examples/web-demo/index.php`), GitHub Actions CI ve PHPUnit test paketi.
