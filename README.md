# nsql-security

> **Bu paket kullanılmıyor, kurmayın.** `nsql\security` sınıfları [nsql](https://github.com/ngunenc/nsql) 4.1.0 ve sonrasında
> yeniden çekirdektedir: `composer require ngunenc/nsql:^4.1` yeterlidir. Aşağıdaki metin yalnızca geçmiş kayıt içindir.

[nsql](https://github.com/ngunenc/nsql) için güvenlik bileşenleri: şifreleme ve anahtar yönetimi, güvenli oturum ve CSRF,
hız sınırlama (veritabanı veya Redis), denetim kaydı, HTML kaçışlama. nsql 3.x'te çekirdekle gelen `nsql\security`
ad alanı, 4.0'dan itibaren bu pakettedir; sınıf adları, yapılandırma anahtarları ve veri biçimi aynıdır.

## Kurulum

```bash
composer require ngunenc/nsql-security
```

PHP 8.2+, `ext-openssl`, `ext-mbstring`, `ext-pdo` ve `ngunenc/nsql` ^4.0 gerekir. `RedisRateLimiter` için `ext-redis`.

## Kullanım

```php
use nsql\security\Encryption;
use nsql\security\RateLimiter;
use nsql\security\SecurityManager;
use nsql\security\Session;

Session::start();
$token = Session::csrf_token();

echo SecurityManager::escape_html($kullanici_girisi);

$encryption = new Encryption();           // anahtar: ENCRYPTION_KEY
$sifreli = $encryption->encrypt('gizli veri');

$limiter = new RateLimiter($db);
if (! $limiter->check_rate_limit(SecurityManager::get_client_ip(), 'api')) {
    http_response_code(429);
}
```

Anahtar üretmek için: `vendor/bin/nsql key:generate`.

Ayrıntılar: [nsql rehberi](https://github.com/ngunenc/nsql/blob/main/docs/rehber.md) ve
[API referansı](https://github.com/ngunenc/nsql/blob/main/docs/api-reference.md).

## Geliştirme

```bash
composer test
composer stan
composer lint
```

`ngunenc/nsql` henüz yayımlanmamış bir sürümle denenecekse, `composer.json` kopyası `composer.local.json` (git'e
eklenmez) içine bir `path` deposu eklenip `COMPOSER=composer.local.json composer install` çalıştırılır.

## Güvenlik açığı bildirimi

Herkese açık issue açmayın; [özel bildirim formunu](https://github.com/ngunenc/nsql-security/security/advisories/new) kullanın.

## Lisans

MIT
