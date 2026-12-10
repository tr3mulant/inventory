# Does gazsp/baum work on Laravel 12/13 and PHP 8.4/8.5?

Research for issue #2. Checked 2026-12-10.

## Answer

- **Laravel 12: works.** All baum features this package uses pass a runtime smoke test on illuminate/database v12.77.0 + PHP 8.5.13, with zero deprecations from baum.
- **Laravel 13: broken at model boot.** The first `Category::create()` throws `LogicException: The [...Model::bootIfNotBooted] method may not be called on model [Category] while it is being booted.` Every `Category`/`Location` operation fails.
- **Unmaintained.** Last commit and release were 2020-05-05. The maintainer asked for a successor in 2019 and nobody took over. Nobody will ship a fix for Laravel 13.
- **Recommendation:** move to **kalnoy/nestedset**. It is maintained, ships v6.0.6 for Laravel 12 and v7.0.0 for Laravel 13, uses the same nested-set model and can keep the current `lft`/`rgt`/`parent_id`/`belongs_to` columns. It passes the same smoke scenario on Laravel 12 and 13. The 1-line override shown below keeps baum running on Laravel 13 for now, but it leaves an unmaintained dependency in place.

## 1. Is baum maintained?

| Fact | Value | Source |
|---|---|---|
| Installed version | 2.0.2, ref `204f4b6`, requires `php >=7.2`, `illuminate/* >=5.8` | `composer.lock`; https://repo.packagist.org/p2/gazsp/baum.json |
| Last release | 2.0.2, 2020-05-05 | https://packagist.org/packages/gazsp/baum |
| Last commit / push | 2020-05-05 (`204f4b6`); repo `pushed_at` 2020-12-17 | https://github.com/gazsp/baum/commits/master |
| Repo status | Not archived. Fork of `unikent/baum`. 20 open issues | https://github.com/gazsp/baum |
| Maintainer status | Issue "Looking for maintainers" (2019-06-25): "I've moved on to other things, and am not actively using or developing Baum" | https://github.com/gazsp/baum/issues?q=Looking+for+maintainers |
| Newest issue | 2021-01-07. None mention Laravel 9+ or PHP 8.x | https://github.com/gazsp/baum/issues |
| Packagist `abandoned` flag | not set (~2.3k installs/month) | https://packagist.org/packages/gazsp/baum.json |
| Upstream `baum/baum` (etrepat) | last tag 2.0.0-alpha1 (2019-11-08), requires illuminate `^6.0` max | https://packagist.org/packages/baum/baum |

No baum line is maintained. No fork on Packagist declares Laravel 13 support (not searched exhaustively).

## 2. Known breakages, verified at runtime

Method: sandbox `composer require illuminate/database:^N illuminate/events:^N gazsp/baum:2.0.2`, SQLite in-memory, script that mirrors `src/Models/Category.php` and `src/helpers.php`. The script is [`baum-compatibility/smoke_baum.php`](baum-compatibility/smoke_baum.php). It exercises create, `makeChildOf`, `$scoped` (`belongs_to`), `getAncestorsAndSelf`/`equals`/`isRoot` (via `renderNode`), `getDescendants`, `depth`, `isLeaf`, `roots()`, `moveToLeftOf`, `isValidNestedSet`, `rebuild`, `toHierarchy` and cascading delete. Deprecations are captured with `E_ALL`.

| Stack | Result |
|---|---|
| laravel/framework v10.48.22 (current lock) + PHP 8.5.13 | 13/13 pass. 0 baum deprecations; 80 deprecations come from Laravel 10/Carbon themselves |
| illuminate v12.77.0 + PHP 8.5.13 | 13/13 pass, 0 deprecations |
| illuminate v13.46.0 + PHP 8.5.13 | **Fatal** `LogicException` on the first `Category::create()` |
| PHP 8.4 runtime | Not run (no pdo_sqlite for 8.4 on this host). `php8.4 -l` and `php8.5 -l` on all baum sources: clean. The 8.5 run reports no compile-time deprecations from baum, so 8.4 is not expected to differ. Not verified at runtime |

**Cause of the Laravel 13 failure:** `Baum\Node::bootNestedSet()` (`src/Baum/Traits/NestedSet.php:133`) calls `static::softDeletesEnabled()`, which runs `with(new static())->areSoftDeletesEnabled()` (`NestedSet.php:1593`). That creates a model instance while the model is still booting. Laravel 13 made that throw:

> "Creating a new model instance while that model is still booting is now disallowed and throws a `LogicException`." (https://github.com/laravel/docs/blob/13.x/upgrade.md, "Model Booting and Nested Instantiation")

The guard is in `Illuminate\Database\Eloquent\Model::bootIfNotBooted()` in v13 and absent in v12.77.0 (checked in vendor source).

**Stopgap (verified):** add this override to `Category` and `Location`:

```php
public static function softDeletesEnabled() { return false; }
```

With it, the full smoke test passes 13/13 on Laravel 13 + PHP 8.5. This is correct only because neither model uses `SoftDeletes`. The dependency stays unmaintained.

## 3. What in this package depends on baum

| Location | Baum API used |
|---|---|
| `src/Models/Category.php` | `extends Baum\Node`; `protected $scoped = ['belongs_to']` |
| `src/Models/Location.php` | `extends Baum\Node`; `protected $scoped = ['belongs_to']` |
| `src/helpers.php` `renderNode()` (global helper, loaded by `InventoryServiceProvider::boot` line 126) | `getAncestorsAndSelf()`, `equals()`, `isRoot()` |
| `src/migrations/2014_07_31_123203_create_categories_table.php`, `..._123204_create_locations_table.php` | baum column layout: `parent_id`, `lft`, `rgt`, `depth`, `belongs_to` |
| `tests/FunctionalTestCase.php` (schema + `newCategory`/`newLocation`), `tests/InventoryCategoryTest.php` | only create `Category`/`Location` rows. No test exercises tree behavior |
| `docs/SEPARATING-INVENTORY.md` | documents Baum and its scope support to users |

Nothing else in `src/` calls a baum method. `InventoryStockTrait::moveTo()` is a stock move, not baum's `moveTo`. The `category()`/`location()` relations on `Inventory`/`InventoryStock` are plain Eloquent. The package does not register `Baum\Providers\BaumServiceProvider` or use `make:baum`. Consumers who call baum methods on these models themselves are a hidden API surface this package cannot see.

Side note: `belongs_to` is not in `$fillable` on either model, so `Category::create(['belongs_to' => ...])` in `tests/InventoryCategoryTest.php` silently drops the scope value.

## 4. Maintained alternatives

### kalnoy/nestedset (recommended)

| Fact | Value | Source |
|---|---|---|
| Laravel 12 | v6.0.6 (2025-04-22), `illuminate/* ^7..^12`, php `^8.0`. Composer resolves it for `^12` | https://packagist.org/packages/kalnoy/nestedset |
| Laravel 13 | v7.0.0 (2026-04-11), `illuminate/* >=13.0`, php `^8.0` | same |
| v6.0.7 caveat | v6.0.7 (2026-04-11) declares `illuminate/* >=7.0,<=12.0`. Under Composer that cap is 12.0.0, so later 12.x resolves to v6.0.6 | same |
| Activity | last push 2026-04-11; ~632k installs/month; 218 open issues | https://github.com/lazychaser/laravel-nestedset |
| PHP 8.4 | v6.0.6 release notes: "Fixes php 8.4 deprecation warnings" | https://github.com/lazychaser/laravel-nestedset/releases/tag/v6.0.6 |

**Runtime parity:** [`baum-compatibility/smoke_kalnoy.php`](baum-compatibility/smoke_kalnoy.php) runs the same scenario against the **unchanged schema**. It passes 13/13 on L12 + v6.0.6 and on L13 + v7.0.0, both on PHP 8.5.13. It raises 2 non-fatal PHP 8.5 deprecations from `fixTree()` ("Using null as an array offset", `QueryBuilder.php:946,951`).

**Distance from baum (as used here): small.**

| baum | kalnoy/nestedset |
|---|---|
| `class X extends Baum\Node` | `extends Model` + `use Kalnoy\Nestedset\NodeTrait` |
| columns `lft`/`rgt` | default `_lft`/`_rgt`. Keep the old names by overriding `getLftName()`/`getRgtName()`. No data migration needed |
| `protected $scoped = ['belongs_to']` | `protected function getScopeAttributes() { return ['belongs_to']; }`. Static tree queries must go through `X::scoped([...])` (e.g. `withDepth()` without it filters `belongs_to IS NULL`) |
| `depth` column, auto-maintained | not maintained; computed with `X::scoped(...)->withDepth()`. The column can stay (unused) or be dropped |
| `getAncestorsAndSelf()` | `$node->ancestors()->defaultOrder()->get()->push($node)` or `X::ancestorsAndSelf($id)` |
| `equals($n)` | Eloquent `is($n)`. baum's `equals` is `$this == $node` (loose object compare), which is fragile anyway |
| `isRoot()` / `isLeaf()` | same names |
| `getDescendants()` | `descendants` relation / `getDescendants()` |
| `roots()` | `whereIsRoot()` |
| `makeChildOf($p)` | `appendToNode($p)->save()` |
| `moveToLeftOf`/`RightOf` | `beforeNode`/`afterNode(...)->save()` |
| `isValidNestedSet()` / `rebuild()` | `isBroken()` / `fixTree()` |
| `toHierarchy()` | `toTree()` |

The only package-internal change is a rewrite of `renderNode()` (~3 lines) plus the two model classes. Consumer code calling baum methods directly would break, so the switch belongs in a major version.

### staudenmeir/laravel-adjacency-list

| Fact | Value | Source |
|---|---|---|
| Laravel 12 | v1.25.2 (2025-07-27), `illuminate/database ^12.0`, php `^8.2` | https://packagist.org/packages/staudenmeir/laravel-adjacency-list |
| Laravel 13 | v1.26.2 (2026-10-05), `illuminate/database ^13.0`, php `^8.3` | same |
| Activity | last push 2026-10-05; ~582k installs/month; 7 open issues | https://github.com/staudenmeir/laravel-adjacency-list |
| DB requirement | recursive CTEs: MySQL 8.0+, MariaDB 10.2+, PostgreSQL 9.4+, SQLite 3.8.3+, SQL Server 2008+ | README in that repo |

**Distance from baum: larger.** It is a different model: adjacency list on `parent_id` only, with recursive CTEs and no `lft`/`rgt`. It is well maintained, but:
- `isRoot()`/`isLeaf()` are **query scopes** there, not instance predicates. `$node->isRoot()` in `renderNode()` would return a truthy Builder, a silent bug.
- It has no `$scoped`-style multi-tree column. `belongs_to` would have to be applied manually (`treeOf()` / CTE constraints).
- Ordering, move and rebuild semantics differ (sibling order is not stored), and `lft`/`rgt`/`depth` become dead columns.
- It adds a hard DB-version floor (e.g. MySQL 8). The current schema works on MySQL 5.7.

It only makes sense if the team wants to drop nested sets entirely. Not recommended for a drop-in replacement.

## Reproduce

```sh
mkdir l13 && cd l13 && echo '{}' > composer.json
composer require illuminate/database:^13.0 illuminate/events:^13.0 gazsp/baum:2.0.2 kalnoy/nestedset
php path/to/smoke_baum.php vendor     # fatal LogicException
php path/to/smoke_kalnoy.php vendor   # 13/13 PASS
```

Requires `pdo_sqlite`.
