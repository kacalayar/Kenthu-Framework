# OAuth2 Login & Pengembangan Ekosistem

Kenthu menjaga core tetap bebas dari SDK OAuth pihak ketiga, namun sudah menyediakan seluruh fondasi (`Session`, `HttpClient`, `Jwt`, `Model`) untuk membangun login OAuth2 (mis. GitHub atau Google) sebagai modul terpisah.

## Implementasi OAuth2 di Dalam Modul

1. Buat modul baru: `php bin/kenthu make:module Auth`
2. Arahkan user ke provider dengan `state` CSRF yang disimpan di `Session`:

```php
$state = bin2hex(random_bytes(16));
$session->put('oauth_state', $state);

$url = 'https://github.com/login/oauth/authorize?' . http_build_query([
    'client_id' => env('GITHUB_CLIENT_ID'),
    'redirect_uri' => env('APP_URL') . '/auth/github/callback',
    'scope' => 'user:email',
    'state' => $state,
]);

return Response::redirect($url);
```

3. Tangani callback menggunakan `HttpClient`:

```php
if (!hash_equals((string) $session->get('oauth_state'), (string) $request->input('state'))) {
    return Response::json(['error' => 'Invalid OAuth state'], 403);
}

$client = new \Kenthu\Http\HttpClient();
$tokenRes = $client->post('https://github.com/login/oauth/access_token', [
    'client_id' => env('GITHUB_CLIENT_ID'),
    'client_secret' => env('GITHUB_CLIENT_SECRET'),
    'code' => $request->input('code'),
]);

$accessToken = $tokenRes['json']['access_token'] ?? null;
$userRes = $client->get('https://api.github.com/user', [
    'Authorization' => "Bearer {$accessToken}",
    'User-Agent' => 'Kenthu-App',
]);
```

4. Terbitkan JWT stateless lewat `Kenthu\Auth\Jwt::encode()` atau simpan ID user di `Session`.

## Checklist Keamanan Reset Password

Saat mengimplementasikan `/forgot-password` dan `/reset-password` di dalam modul:
1. **Cegah Enumeration**: Selalu kembalikan pesan `200 OK` yang seragam dan kirim email lewat `Queue::push()` agar waktu respons tidak membocorkan email terdaftar.
2. **Token Sekali Pakai (Single-Use)**: `SignedUrl` bersifat stateless (bukan sekali pakai). Simpan `hash('sha256', $token)` dengan TTL singkat (15–60 menit) di DB/Cache dan hapus segera setelah password di-reset untuk mencegah replay.
3. **Rate Limit**: Pasang `RateLimitMiddleware` pada kedua endpoint tersebut.
4. **Hash Password**: Selalu gunakan `Kenthu\Security\Hash::make()`.
