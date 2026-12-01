# Katkıda Bulunma (Contributing)

`icannettr/dijital-vergi` projesine katkı sağlamayı düşündüğünüz için teşekkür ederiz!

## Kurallar

- **CAPTCHA Güvenliği:** Bu kütüphane GİB doğrulama kodunu (CAPTCHA) otomatik çözen veya atlatan hiçbir mekanizma içermez ve bu yöndeki PR'lar kabul edilmez.
- **PHP Sürümü:** Tüm kodlar `declare(strict_types=1);` ve PHP 8.4+ tiplenmiş özelliklerle yazılmalıdır.
- **Testler:** Yeni eklenen her servis veya DTO için `tests/` altında Guzzle `MockHandler` kullanan birim testleri eklenmelidir (testler gerçek kimlik bilgisi veya canlı ağ bağlantısı gerektirmemelidir).
- **Gizlilik:** Commit'lerde, issue'larda veya test fixture'larında asla gerçek TCKN, VKN, şifre, Bearer token veya mükellef unvanı paylaşmayın.

## Geliştirme Akışı

1. Repoyu fork'layın ve yeni bir branch açın (`git checkout -b feat/yeni-servis`).
2. Bağımlılıkları kurun: `composer install`
3. Değişikliklerinizi yapın ve testleri çalıştırın: `composer test`
4. Anlamlı bir commit mesajıyla Pull Request açın.
