# OAuth2 Login & Ecosystem Extensions

Kenthu keeps its core free of third-party OAuth SDKs, while providing everything needed (`Session`, `HttpClient`, `Jwt`, `Model`) to build OAuth2 login (e.g., GitHub or Google) as a self-contained module.

## Implementing OAuth2 in a Module

1. Create a module: `php bin/kenthu make:module Auth`
2. Redirect the user to the provider with a CSRF `state` stored in `Session`:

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

3. Handle the callback with `HttpClient`:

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

4. Issue a stateless JWT via `Kenthu\Auth\Jwt::encode()` or store the authenticated user ID in `Session`.

## Secure Password Reset Checklist

When implementing `/forgot-password` and `/reset-password` in a module:
1. **Prevent Enumeration**: Always return a uniform `200 OK` message and dispatch emails via `Queue::push()` so response timing does not leak existing emails.
2. **Single-Use Tokens**: `SignedUrl` is stateless (not single-use). Store `hash('sha256', $token)` with a short TTL (15–60 min) in DB/Cache and delete it immediately upon password reset to block replay.
3. **Rate Limit**: Attach `RateLimitMiddleware` to both endpoints.
4. **Hash Passwords**: Always use `Kenthu\Security\Hash::make()`.
