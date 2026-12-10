# Laravel 12/13 and PHP 8.4/8.5 impact on this package

Research for issue #3. Researched 2026-12-10 against `master` @ `e960145`.
Static review only: no `composer install` against Laravel 11/12/13 was run (blocked on the gazsp/baum question, researched separately), so runtime-only deprecations are unverified.

## Short answer

- **Laravel 12/13 upgrade guides: nothing in `src/` or `tests/` is hit.** Every listed breaking change was checked against the code; none apply.
- **PHP 8.4: nothing.** No typed parameters exist anywhere, so there are no implicitly nullable params.
- **PHP 8.5: two hits**, both the deprecated `(boolean)` cast: `src/Traits/CustomAttributeTrait.php:34`, `tests/InventoryTest.php:169`.
- **The real work is the test toolchain**: `phpunit.xml` uses a PHPUnit 9 schema with attributes removed in PHPUnit 10, and tests use doc-comment `@covers` metadata, which is deprecated in PHPUnit 11 and removed in 12.
- **Toolchain:** `phpunit/phpunit ^11.5.50` is the only PHPUnit line that runs on all of Laravel 11, 12 and 13 and PHP 8.2–8.5. See the table below.

Note: the repo's actual `composer.json` differs from the one in the ticket brief. It has `php >=7.3.0`, `laravel/framework ^9.6`, `phpunit ^9.5.10`, `testbench ^7.3`, `paratest ^6.4`, `collision ^6.1` and `faker ^1.19`. No script, CI file or doc references collision or paratest; `.travis.yml:13` runs plain `phpunit`.

## 1. Laravel 12 and 13 upgrade-guide changes vs. this code

Sources: <https://laravel.com/docs/12.x/upgrade>, <https://laravel.com/docs/13.x/upgrade>

| Change (guide, impact) | Hits code? | Evidence |
|---|---|---|
| L12 deps: `phpunit ^11` (High) | **Yes, toolchain** | `composer.json:22` pins `^9.5.10`; see §3 |
| L12 Carbon 3 only (Low) | No | no `Carbon` use in `src/` or `tests/`; dates use `date()`/`strtotime()` (`src/Traits/CustomAttributeTrait.php:387-389`) |
| L12 `HasUuids` → UUIDv7 (Medium) | No | no `HasUuids`; models use auto-increment ids |
| L12 Container respects default ctor values (Low) | No | commands are built with `new` in closures (`src/InventoryServiceProvider.php:88-111`) |
| L12 `Blueprint`/`Grammar` ctor needs `Connection` (Very Low) | No | migrations only use `Schema::create/table` closures; `new DB()` Capsule code in `tests/FunctionalTestCase.php:111-138` is dead (private static, never called) |
| L12 multi-schema `getTables`/`getTableListing` (Low) | No | only `Schema::hasTable` (`src/Commands/SchemaCheckCommand.php:143`) |
| L12 image/SVG validation, `mergeIfMissing`, local disk root, route precedence, Concurrency | No | none used |
| L13 deps: `phpunit ^12` (High) | Toolchain only | app guidance; a package may stay on PHPUnit 11 (testbench 11 accepts `^11.5.50`) |
| L13 model booting: no `new static` while booting (Very Low) | No | `boot*Trait()` methods only register `static::creating/...` callbacks (`src/Traits/InventoryTrait.php:88-97`, `InventoryTransactionTrait.php:51-80`, `InventoryStockTrait.php:92`, `InventoryStockMovementTrait.php:27`, `InventoryTransactionHistoryTrait.php:20`). `new static()` at `InventoryTrait.php:111` and `InventoryTransactionTrait.php:88` is in ordinary static methods, outside boot |
| L13 `symfony/polyfill-php85` adds global `array_first`/`array_last` (Low) | No | `src/helpers.php` defines only `renderNode`; no `array_first/last` calls. (Since 12.x, `laravel/framework` 12.77 also requires the polyfill; source: Packagist) |
| L13 global-scope removal in nested `where` (Low) | No | no `withoutGlobalScope`/`onlyTrashed`/`withTrashed` |
| L13 `Str` factories reset between tests (Low) | No | tests use Faker, not `Str` factories |
| L13 cache `serializable_classes`, session serialization, CSRF rename, upsert `uniqueBy`, MySQL DELETE JOIN, polymorphic pivot names, queue events, contracts, pagination views | No | none used |

Cosmetic leftovers (not breaking): `src/InventoryServiceProvider.php:43` `protected $defer = false;` has been dead since Laravel 5.8, and `:36`/`:53` hard-code `$laravelVersion = 9`.

Testbench: `tests/FunctionalTestCase.php:78` uses `getEnvironmentSetUp()`. Testbench docs still support it as a "fallback method" for backward compatibility, and `defineEnvironment()` is the primary method (<https://packages.tools/testbench/the-basic/environment.html>). It is not deprecated, so no change is needed.

## 2. PHP 8.4 / 8.5 deprecations in `src/` and `tests/`

Method: `php -d error_reporting=-1 -l` on all 92 files under PHP 8.5.13, plus greps for each item on the php.net lists.
Sources: <https://www.php.net/manual/en/migration84.deprecated.php>, <https://www.php.net/manual/en/migration85.deprecated.php>

| Deprecation | PHP | Hits |
|---|---|---|
| Implicitly nullable params `T $x = null` | 8.4 | **none**. No parameter in the codebase has a type; all 13 `= null` defaults are untyped (e.g. `src/Interfaces/StateableInterface.php:37`) |
| `E_STRICT`, `trigger_error(E_USER_ERROR)`, `0 ** -n`, `lcg_value`, csv `escape` default | 8.4 | none |
| Non-canonical cast `(boolean)` | 8.5 | **`src/Traits/CustomAttributeTrait.php:34`**, **`tests/InventoryTest.php:169`** (lint emits `Deprecated: Non-canonical cast (boolean)`) |
| backticks, `case …;`, `__sleep/__wakeup`, `ord`/`chr` out of range, `$http_response_header`, `curl_close`, `setAccessible`, `SplObjectStorage::attach`, Closure rebinding | 8.5 | none |
| `null` as array offset / `array_key_exists(null, …)`, incrementing non-numeric strings | 8.5 | **unverified**: runtime-only, needs a test run on 8.5 with deprecations surfaced. All `++` in `src/` are on integer counters (`AssemblyTrait.php:134-325`, `BundleTrait.php:154-353`) |

PHP 8.2 dynamic properties (already within the `^8.2` floor): no non-model class assigns undeclared properties; model assignments go through Eloquent `__set`.

## 3. Test toolchain

### `phpunit.xml` and test metadata (affects any move off PHPUnit 9)

- `phpunit.xml:3` points at the 9.5 schema. PHPUnit 10 removed `convertDeprecationsToExceptions` (`:9`), `verbose` (`:12`), `beStrictAboutTodoAnnotatedTests` (`:8`) and `<coverage processUncoveredFiles>` (`:20`). Source: PHPUnit `ChangeLog-10.0.md` lines 102, 103, 108 and 121 (<https://github.com/sebastianbergmann/phpunit/blob/10.0.0/ChangeLog-10.0.md>). Fix with `vendor/bin/phpunit --migrate-configuration`: `<coverage><include>` moves to `<source>`, and `cacheResultFile` becomes `cacheDirectory`.
- Losing `convertDeprecationsToExceptions` means PHP deprecations stop failing tests. To keep §2's 8.5 deprecations visible, use `failOnDeprecation="true"` plus a `<source>` scoped to `src`.
- Doc-comment metadata: `@coversDefaultClass` and `@covers` appear in 18 test files (17 in `tests/InventoryVariantTest.php`). It is deprecated in PHPUnit 11 (`ChangeLog-11.0.md` #4505) and removed in PHPUnit 12 (`ChangeLog-12.0.md` #5541), so it must become `#[CoversClass]` attributes before going to PHPUnit 12. It only affects coverage, not pass/fail. `tests/InventoryBundleTest.php:13` names a nonexistent class `\Traits\BundleTrait`.
- No `@test`, `@dataProvider`, `@depends`, `withConsecutive` or `getMockBuilder` usage, so nothing else blocks PHPUnit 11 or 12.

### Compatible versions (Packagist metadata, fetched 2026-12-10)

Sources: <https://repo.packagist.org/p2/orchestra/testbench.json>, <https://repo.packagist.org/p2/orchestra/testbench-core.json>, <https://repo.packagist.org/p2/phpunit/phpunit.json>, <https://repo.packagist.org/p2/brianium/paratest.json>, <https://repo.packagist.org/p2/nunomaduro/collision.json>, <https://repo.packagist.org/p2/laravel/framework.json>, <https://laravel.com/docs/13.x/releases>, <https://phpunit.de/supported-versions.html>

| Laravel | Official PHP | Latest | orchestra/testbench | PHPUnit allowed by testbench-core (latest) | paratest | collision |
|---|---|---|---|---|---|---|
| 11 | 8.2–8.4 (EOL: security ended 2026-03-12) | 11.57.2 | `^9.x` (9.19.0; php ^8.2) | `>=10.5.35 <11`, `>=11.3.6 <12`, `12.0.1–12.5` | 7.4.9 (PU10, php ≤8.4) / 7.8.6 (PU11, php 8.2–8.6) | 8.x (8.9.6: L ≥11.48 <14, PU ≥11.5.50 <14) |
| 12 | 8.2–8.5 | 12.77.0 | `^10.x` (10.13.0; php ^8.2) | `>=11.5.3 <12`, `>=12.0.1 <13`, `13.0–13.1` | 7.8.6 (PU11) / 7.20.0 (PU 12.5.14 or 13.0.5; php 8.3–8.5) | 8.x |
| 13 | 8.3–8.5 | 13.46.0 | `^11.x` (11.3.1; php ^8.3) | `>=11.5.50 <12`, `>=12.5.8 <13`, `13.0–13.4` | 7.8.6 (PU11) / 7.20.0 (PU12) / ≥7.21 (PU13 only; php 8.4+) | 8.x |

PHPUnit PHP floors: 11 `>=8.2` (bugfix support ended 2026-02-06), 12 `>=8.3` (until 2027-02-05), 13 `>=8.4.1`. Laravel: 11.x and 12.x require `php ^8.2`, 13.x requires `^8.3`, and all require Carbon `^3.8.4` (11.x also accepts `^2.72.6`).

Caveats:
- PHPUnit 10 cannot cover PHP 8.5: paratest's PHPUnit 10 line (7.4.9) stops at PHP 8.4, and testbench 11 does not accept PHPUnit 10.
- Laravel 11 is officially 8.2–8.4. Composer will install it on 8.5 (`php ^8.2`), but that combination is outside Laravel's support policy.

### Recommended require-dev

```json
"phpunit/phpunit": "^11.5.50 || ^12.5.8",
"orchestra/testbench": "^9.19 || ^10.13 || ^11.3",
"brianium/paratest": "^7.8.6",
"nunomaduro/collision": "^8.9"
```

`^11.5.50` is the one PHPUnit range that every testbench major (9, 10, 11) and collision 8.9 accept, and it runs on PHP 8.2–8.5. Allowing `^12.5.8` lets composer pick PHPUnit 12 on PHP ≥8.3, but only once the `@covers` doc-comments are converted to attributes. Until then, pin `^11.5.50` only. Paratest `^7.8.6` resolves to 7.8.x for PHPUnit 11 and 7.20 for PHPUnit 12.

Strongest objection: PHPUnit 11 is past bugfix EOL. It is still the only line with a PHP 8.2 floor, and Laravel 11/12 on PHP 8.2 need that floor. Paratest and collision are not referenced by any script or CI file. Dropping both removes two rows from this matrix; add them back if parallel runs or `artisan test` are ever wanted.
