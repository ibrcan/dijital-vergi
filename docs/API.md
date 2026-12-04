# Dijital Vergi Dairesi API Referansı

Bu doküman, `https://dijital.gib.gov.tr` portalının ağ istekleri ve frontend servis tanımları incelenerek çıkarılan endpoint haritasını içerir.

## Temel URL'ler

| Sabit | Base URL |
|---|---|
| `API_BASE_URL` | `https://dijital.gib.gov.tr/apigateway/api` |
| `AUTHENTICATION_BASE_URL` | `https://dijital.gib.gov.tr/apigateway/auth` |
| `CAPTCHA_BASE_URL` | `https://dijital.gib.gov.tr/apigateway/captcha` |
| `E_ISLEMLER_BASE_URL` | `https://dijital.gib.gov.tr/apigateway/eislemler` |
| `PAYMENT_BASE_URL` | `https://dijital.gib.gov.tr/apigateway/payment` |
| `TEBLIGAT_BASE_URL` | `https://dijital.gib.gov.tr/apigateway/etebligat` |
| `MALI_BILGILER_BASE_URL` | `https://dijital.gib.gov.tr/apigateway/mali-bilgiler` |

### Ortak Header'lar
- `Authorization: Bearer <token>` (giriş sonrası tüm isteklerde)
- `ui-client: fe`
- `page-name: <sayfa-slug>` (örn. `login`, `e-arsiv-faturalarim`)

---

## Faz 1: Kimlik Doğrulama & Gelen e-Arşiv Faturaları (Uygulandı)

### CAPTCHA
- `GET /apigateway/captcha/getnewcaptcha`
- Yanıt: `{ "captchaImgBase64": "...", "cid": "..." }`

### Login & 2FA
- `POST /apigateway/auth/tdvd/login`
  - Payload: `{ "userid": "...", "sifre": "...", "dk": "...", "imageId": "<cid>" }`
  - Yanıt (standart): `{ "token": "..." }`
  - Yanıt (2FA gerekli): `{ "uuid": "..." }`
- `POST /apigateway/auth/tdvd/two-factor/send-otp`
  - Payload: `{ "uuid": "...", "notificationType": "SMS" | "PUSH_NOTIFICATION" }`
- `POST /apigateway/auth/tdvd/two-factor/otp-onay-login`
  - Payload (SMS): `{ "uuid": "...", "onayKodu": "..." }`
  - Payload (Push): `{ "uuid": "..." }`
- `POST /apigateway/auth/tdvd/two-factor/cancel`
  - Payload: `{ "uuid": "..." }`
- `GET /apigateway/auth/tdvd/user-info`
- `POST /apigateway/auth/tdvd/logout`

### Gelen e-Arşiv Faturaları
- `POST /apigateway/eislemler/earsiv/mucbir-sebep`
  - Yanıt: `{ "yetki": true | false }` (`false`: max 7 gün, `true`: max 15 gün)
- `POST /apigateway/eislemler/earsiv/alici-list`
  - Payload:
    ```json
    {
      "meta": {
        "pagination": { "pageNo": 1, "pageSize": 10 },
        "sortFieldName": "faturaNo",
        "sortType": "DESC",
        "filters": []
      },
      "data": {
        "duzenlenmeTarihiBas": "DD/MM/YYYY",
        "duzenlenmeTarihiSon": "DD/MM/YYYY"
      }
    }
    ```
  - Yanıt: `pageDetail` + `resultListDenormalized[]` (`tcknVkn`, `unvan`, `faturaNo`, `duzenlenmeTarihi`, `toplamTutar`, `vergilerTutari`, `odenecekTutar`, `paraBirimi`, `tesisatNumarasi`, `gonderimSekli`, `iptalItirazDurum`, `iptalItirazTarihi`)

---

## Faz 2: Borç Bilgileri (Uygulandı)
- `POST /apigateway/payment/api/debtinformation-homepage-summary/{isCache}`
- `POST /apigateway/payment/api/debtinformation/{isCache}` (`borclar[]`, `tumBorclar`, `seciliBorclar`)

## Faz 3: e-Tebligat (Uygulandı)
- `GET /apigateway/etebligat/etebligat/aktivasyon-sorgula`
- `GET /apigateway/etebligat/etebligat/tebligat-sayilari`
- `POST /apigateway/etebligat/etebligat/tebligat-listele`
- `POST /apigateway/etebligat/etebligat/zarf-detay-sorgula`
- `POST /apigateway/etebligat/etebligat/belge-ek-listele`
- `POST /apigateway/etebligat/etebligat/belge-getir`
- `POST /apigateway/etebligat/etebligat/arsiv-islemleri`

## Faz 4: POS İşlem Bilgilerim (Uygulandı)
- `POST /apigateway/mali-bilgiler/pos-islem/banka-bilgileri` (`data: { yil, ay }`)
- `POST /apigateway/mali-bilgiler/pos-islem/odeme-kurulus-bilgileri` (`data: { yil, ay }`)

## Faz 5: Tahakkuklarım & Tahsilat / Alındılar (Uygulandı)
- `POST /apigateway/api/tahakkuklarim/tahakkuk-sorgula` (`data: { baslangicTarihi: YYYYMM, bitisTarihi: YYYYMM, vdKodu? }`)
- `POST /apigateway/api/tahakkuklarim/tahakkuk-goruntule` (`data: { secureId, orgoid, thkFisNo }` → `{ reportLink }`)
- `POST /apigateway/api/tahsilat-bilgilerim/alindi-sorgula` (`data: { yil, vdKodu?, vergiTuru?, vergiDonemBaslangic?, vergiDonemBitis? }` + PDF export)
- `POST /apigateway/api/tahsilat-bilgilerim/alindi-indir` (`data: { alindiNo, secureId }, toBeLink: true` → `{ reportLink }`)
- `POST /apigateway/api/tahsilat-bilgilerim/alindi-detayli-excel` & `alindi-detaysiz-excel` (`toBeLink: true` → `{ reportLink }`)
- `POST /apigateway/api/tahsilat-bilgilerim/odeme-sorgula` (`data: { alindiNo, secureId, yil }` + PDF export)
- `POST /apigateway/api/tahsilat-bilgilerim/tahsilat-detayli-excel` & `tahsilat-detaysiz-excel` (`toBeLink: true` → `{ reportLink }`)
- `POST /apigateway/api/tahsilat-bilgilerim/odeme-detay-sorgula` (`data: { orgOid, odemeBelgeNo, secureId }` + PDF/Excel export)
