# Lesson 17: OAuth and Third-Party API Authentication

**Module:** 5 — APIs and External Integrations  
**Level:** Advanced  
**Time:** 90–120 minutes

## Goal

Connect a tenant to an external API using OAuth, store tokens safely, refresh them, and send authenticated requests.

## Why this lesson matters

Marketplace APIs rarely accept a permanent password. They use OAuth: the user approves access, your app receives tokens, and those tokens expire.

## 1. OAuth in plain language

1. Your app redirects the user to the provider.
2. The user logs in and approves access.
3. The provider redirects back with a temporary `code`.
4. Your app exchanges that code for an access token and usually a refresh token.
5. Your app calls the API with the access token.
6. When the access token expires, the refresh token gets a new one.

## 2. Store credentials per tenant

```php
Schema::create('marketplace_api_settings', function (Blueprint $table): void {
    $table->id();
    $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
    $table->string('provider');
    $table->text('access_token')->nullable();
    $table->text('refresh_token')->nullable();
    $table->timestamp('expires_at')->nullable();
    $table->timestamps();

    $table->unique(['tenant_id', 'provider']);
});
```

Encrypt tokens at rest:

```php
<?php

protected function casts(): array
{
    return [
        'access_token' => 'encrypted',
        'refresh_token' => 'encrypted',
        'expires_at' => 'datetime',
    ];
}
```

Never put tokens in Blade, logs, or frontend JavaScript.

## 3. Redirect the user

```php
<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

final class MarketplaceConnectController extends Controller
{
    public function redirect(): RedirectResponse
    {
        $state = Str::random(40);
        session(['oauth_state' => $state]);

        $query = http_build_query([
            'client_id' => config('services.marketplace.client_id'),
            'redirect_uri' => route('marketplace.callback'),
            'response_type' => 'code',
            'state' => $state,
            'scope' => 'listings.write listings.read',
        ]);

        return redirect('https://auth.example.com/oauth/authorize?' . $query);
    }
}
```

`state` protects against CSRF on the callback.

## 4. Handle the callback

```php
<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\MarketplaceApiSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

final class MarketplaceOAuthController extends Controller
{
    public function callback(Request $request): RedirectResponse
    {
        abort_unless(
            hash_equals((string) session('oauth_state'), (string) $request->query('state')),
            403,
        );

        $response = Http::asForm()->post('https://auth.example.com/oauth/token', [
            'grant_type' => 'authorization_code',
            'code' => $request->query('code'),
            'redirect_uri' => route('marketplace.callback'),
            'client_id' => config('services.marketplace.client_id'),
            'client_secret' => config('services.marketplace.client_secret'),
        ])->throw();

        MarketplaceApiSetting::query()->updateOrCreate(
            [
                'tenant_id' => $request->user()->tenant_id,
                'provider' => 'example',
            ],
            [
                'access_token' => $response->json('access_token'),
                'refresh_token' => $response->json('refresh_token'),
                'expires_at' => now()->addSeconds((int) $response->json('expires_in')),
            ],
        );

        return redirect()
            ->route('settings.api')
            ->with('status', 'Marketplace connected.');
    }
}
```

Client secrets stay in config, not in the database of every tenant, unless each tenant brings their own app credentials.

## 5. Refresh expired tokens

```php
<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\MarketplaceApiSetting;
use Illuminate\Support\Facades\Http;

final class RefreshMarketplaceTokenAction
{
    public function handle(MarketplaceApiSetting $setting): MarketplaceApiSetting
    {
        if ($setting->expires_at?->isFuture()) {
            return $setting;
        }

        $response = Http::asForm()->post('https://auth.example.com/oauth/token', [
            'grant_type' => 'refresh_token',
            'refresh_token' => $setting->refresh_token,
            'client_id' => config('services.marketplace.client_id'),
            'client_secret' => config('services.marketplace.client_secret'),
        ])->throw();

        $setting->update([
            'access_token' => $response->json('access_token'),
            'refresh_token' => $response->json('refresh_token', $setting->refresh_token),
            'expires_at' => now()->addSeconds((int) $response->json('expires_in')),
        ]);

        return $setting->refresh();
    }
}
```

Refresh a minute early in real apps so a long request does not expire mid-call.

## 6. Authenticated API calls

```php
<?php

$setting = app(RefreshMarketplaceTokenAction::class)->handle($setting);

$response = Http::withToken($setting->access_token)
    ->acceptJson()
    ->timeout(20)
    ->get('https://api.example.com/v1/account');
```

If the API returns 401 after a refresh, mark the connection as disconnected and ask the user to reconnect.

## 7. Config, not env()

```php
// config/services.php
'marketplace' => [
    'client_id' => env('MARKETPLACE_CLIENT_ID'),
    'client_secret' => env('MARKETPLACE_CLIENT_SECRET'),
    'webhook_secret' => env('MARKETPLACE_WEBHOOK_SECRET'),
],
```

Application code uses `config('services.marketplace.client_id')`.

## Common mistakes

1. Storing tokens in plain text
2. Skipping the `state` check
3. Using one global token for all tenants
4. Never refreshing expired tokens
5. Showing tokens on a settings page

## Practice

1. Create a tenant API settings table with encrypted tokens.
2. Build connect and callback routes with `state`.
3. Save fake tokens from a mocked token response.
4. Write a refresh action that no-ops when the token is still valid.
5. Add a “Disconnect” action that deletes the tokens.

## Recap

- OAuth gives your app tokens, not the user’s password.
- Tokens are tenant-owned secrets.
- Verify `state`, encrypt tokens, and refresh before expiry.
- A 401 after refresh means the user must reconnect.

## Next

Lesson 18: External marketplace and catalog integrations.
