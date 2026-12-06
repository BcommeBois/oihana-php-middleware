# oihana/php-middleware — Guide utilisateur

![Langue](https://img.shields.io/badge/langue-Français-blue)

`oihana/php-middleware` est une bibliothèque PHP composable de helpers procéduraux pour le middleware HTTP : application typée des en-têtes de sécurité (HSTS, CSP, X-Frame-Options, Referrer-Policy, X-Content-Type-Options) et gestion CORS avec preflight. Compatible PSR-7, zéro chaîne magique, conçue pour s'imbriquer dans n'importe quel middleware PSR-15 (Slim, Mezzio, Laminas, etc.) sans imposer de framework.

## À qui s'adresse cette documentation

Aux développeurs PHP qui construisent une API et veulent :

- appliquer une politique de sécurité HTTP cohérente sur chaque réponse (HSTS pour forcer HTTPS, CSP pour borner les sources d'assets, X-Frame-Options pour le clickjacking, Referrer-Policy pour la fuite d'info, X-Content-Type-Options pour le MIME sniffing) ;
- gérer le CORS proprement avec gestion du preflight, allowlist d'origines, credentials, `Vary: Origin` correctement émis, et défense contre la combo `'*'` + credentials que les navigateurs rejettent ;
- éviter les chaînes magiques partout grâce aux enums typés (`ReferrerPolicy`, `FrameOptions`, `CspDirective`, `SecurityHeadersOption`, `CorsOption`).

## Démarrage rapide

```php
use function oihana\middleware\helpers\security\withSecurityHeaders ;
use function oihana\middleware\helpers\cors\applyCorsHeaders ;

use oihana\middleware\enums\SecurityHeadersOption ;
use oihana\middleware\enums\FrameOptions ;
use oihana\middleware\enums\ReferrerPolicy ;
use oihana\middleware\enums\CspDirective ;
use oihana\middleware\enums\CorsOption ;

// 1. En-têtes de sécurité sur la réponse
$response = withSecurityHeaders( $response ,
[
    SecurityHeadersOption::HSTS                 => 31536000 ,
    SecurityHeadersOption::FRAME_OPTIONS        => FrameOptions::DENY ,
    SecurityHeadersOption::CONTENT_TYPE_NOSNIFF => true ,
    SecurityHeadersOption::REFERRER_POLICY      => ReferrerPolicy::STRICT_ORIGIN_WHEN_CROSS_ORIGIN ,
    SecurityHeadersOption::CSP                  =>
    [
        CspDirective::DEFAULT_SRC => "'self'" ,
        CspDirective::IMG_SRC     => [ "'self'" , 'data:' ] ,
    ] ,
]) ;

// 2. CORS avec allowlist + preflight
$response = applyCorsHeaders( $request , $response ,
[
    CorsOption::ALLOWED_ORIGINS   => [ 'https://app.example.com' ] ,
    CorsOption::ALLOWED_METHODS   => [ 'GET' , 'POST' , 'DELETE' ] ,
    CorsOption::ALLOWED_HEADERS   => [ 'Authorization' , 'Content-Type' ] ,
    CorsOption::ALLOW_CREDENTIALS => true ,
    CorsOption::MAX_AGE           => 3600 ,
]) ;
```

## Sommaire

- **[Démarrage](getting-started.md)** — installation, mocking PSR-7, premiers exemples.
- **[En-têtes de sécurité](security-headers.md)** — `withSecurityHeaders`, `buildCspHeader`, `isCspSource`, `parseCspHeader`, enums `ReferrerPolicy` / `FrameOptions` / `CspDirective` / `CspSource` / `SecurityHeadersOption`.
- **[CORS](cors.md)** — `applyCorsHeaders` avec preflight, allowlist, credentials, exposed-headers, enum `CorsOption`.
- **[CSRF](csrf.md)** — `generateCsrfToken`, `verifyCsrfToken`, enum `CsrfField`. Pattern signed double-submit stateless, HMAC-SHA256, TTL optionnel.
- **[Request ID](request-id.md)** — `requestIdFromRequest`, `withRequestIdHeader`, enum `RequestIdField`. Propagation `X-Request-Id` avec validation conservatrice de l'en-tête entrant.
- **[Mode maintenance](maintenance.md)** — `respondMaintenanceMode`, enum `MaintenanceOption`. Réponse 503 propre avec `Retry-After` (int / DateTime / string) et body optionnel.
- **[Limitation de débit](rate-limiting.md)** — `enforceRateLimit`, `withRateLimitHeaders`, interface `RateLimitStore`, `InMemoryRateLimitStore`, `RateLimitDecision`, enum `RateLimitOption`. Limite le nombre de requêtes autorisées par intervalle de temps, avec stockage au choix (en mémoire ou Memcached) et en-têtes `X-RateLimit-*` par défaut (ou nouveau format RFC 9421 en option).
- **[Clés d'idempotence](idempotency.md)** — `beginIdempotency`, `completeIdempotency`, `respondIdempotentReplay`, `idempotencyFingerprint`, `isIdempotencyRecordable`, interface `IdempotencyStore`, `InMemoryIdempotencyStore`, `IdempotencyRecord`, `IdempotencyDecision`, enums `IdempotencyOption` / `IdempotencyOutcome` / `IdempotencyField`. Une requête rejouée avec la même `Idempotency-Key` reçoit la première réponse, marquée `Idempotent-Replayed: true`, au lieu d'exécuter l'action deux fois.
- **[Observabilité](observability.md)** — `withResponseTime`, enum `ResponseTimeOption`. Marque la réponse avec le temps de traitement écoulé, sous forme `X-Response-Time` (par défaut) ou `Server-Timing` W3C (en option).
- **[Négociation de contenu](content-negotiation.md)** — `negotiateMimeType`, `negotiateFormat`. Wrapper PSR-7 léger autour de `negotiate()` de `oihana/php-http` pour choisir le meilleur type MIME depuis l'en-tête `Accept` du client.
- **[Traçage distribué](tracing.md)** — `traceContextFromRequest`, `withTracingAttribute`, `withTraceparentResponseHeader`, `parseTraceparent`, value object `TraceContext`, enum `TracingField`. Propagation W3C Trace Context : un identifiant de trace partagé bout-en-bout entre les services, pour reconstituer toute la chaîne d'événements d'une requête utilisateur en quelques secondes depuis ton agrégateur de logs.
- **[Problem Details](problem-details.md)** — `respondProblemDetails`, value object `Problem`, enum `ProblemField`. Réponses d'erreur standardisées RFC 9457 (`application/problem+json`) avec champs standards typés plus clés d'extension arbitraires.
- **[Vérification de signature de webhook](webhooks.md)** — `verifyWebhookSignature`, enum `WebhookSignatureOption`. Pattern simple-HMAC couvrant GitHub, Slack, Shopify, Twilio, SendGrid. Comparaison constant-time, algo / préfixe / encodage configurables.
- **[Défense des requêtes entrantes](request-defense.md)** — `enforceMaxBodySize`, `enforceTrustedHosts`. Garde-fous pré-parsing qui rejettent les requêtes manifestement mauvaises (bodies trop gros, attaques Host header) avant que l'application ait à les gérer.
- **[Cache-Control](cache-control.md)** — `buildCacheControl`, enum `CacheDirective`. Compose la valeur de l'en-tête `Cache-Control` depuis des noms de directives typés. Attrape la classe de fautes `max_age` vs `max-age` qui désactive silencieusement le cache.
- **[Requêtes conditionnelles](conditional-requests.md)** — `isNotModified`, `respondNotModified` + helpers internes `matchIfNoneMatch` / `stripWeakPrefix`. Évaluation RFC 9110 `ETag` / `If-None-Match` / `If-Modified-Since`, appariée à une réponse `304 Not Modified` canonique.
- **[Pagination](pagination.md)** — `withPaginationHeaders`, value object `PaginationLinks`. En-tête `Link` RFC 5988 / RFC 8288 + `X-Total-Count` de-facto pour la pagination d'API style GitHub, body qui reste de la donnée pure.

## Code source

Le code de la bibliothèque vit sous [`src/oihana/middleware/`](../../src/oihana/middleware/).

## Voir aussi

- [Packagist `oihana/php-middleware`](https://packagist.org/packages/oihana/php-middleware) — page du package.
- [`oihana/php-http`](https://github.com/BcommeBois/oihana-php-http) — primitives HTTP composables (IP, cookies, signatures, négociation), consommé en dépendance.
- [`oihana/php-enums`](https://github.com/BcommeBois/oihana-php-enums) — constantes HTTP typées (`HttpHeader`, `HttpMethod`, `HttpStatusCode`).
