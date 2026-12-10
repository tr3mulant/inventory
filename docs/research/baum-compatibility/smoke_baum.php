<?php
// Usage: php smoke_baum.php <vendor-dir>
error_reporting(E_ALL);
$deprecations = [];
set_error_handler(function ($no, $str, $file, $line) use (&$deprecations) {
    if ($no & (E_DEPRECATED | E_USER_DEPRECATED)) { $deprecations[basename($file).":$line $str"] = 1; return true; }
    throw new ErrorException($str, 0, $no, $file, $line);
});
require $argv[1].'/autoload.php';

use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Events\Dispatcher;
use Illuminate\Container\Container;

$db = new DB;
$db->addConnection(['driver' => 'sqlite', 'database' => ':memory:']);
$db->setEventDispatcher(new Dispatcher(new Container));
$db->setAsGlobal();
$db->bootEloquent();

DB::schema()->create('categories', function ($t) {
    $t->id(); $t->timestamps();
    $t->foreignId('parent_id')->nullable()->index();
    $t->integer('lft')->nullable()->index();
    $t->integer('rgt')->nullable()->index();
    $t->integer('depth')->nullable();
    $t->string('name');
    $t->string('belongs_to')->nullable();
});

// Mirrors src/Models/Category.php
class Category extends Baum\Node {
    protected $table = 'categories';
    protected $fillable = ['name', 'belongs_to'];
    protected $scoped = ['belongs_to'];
}

// Mirrors src/helpers.php renderNode()
function renderNode($node) {
    $html = '';
    foreach ($node->getAncestorsAndSelf() as $a) {
        if ($node->equals($a) && $node->isRoot()) $html .= "<b>{$a->name}</b>";
        elseif ($node->equals($a)) $html .= " > <b>{$a->name}</b>";
        elseif ($a->isRoot()) $html .= $a->name;
        else $html .= " > {$a->name}";
    }
    return $html;
}

function check($cond, $msg) { echo ($cond ? 'PASS ' : 'FAIL ')."$msg\n"; if (!$cond) $GLOBALS['fail'] = true; }

$root = Category::create(['name' => 'Root', 'belongs_to' => 'A']);
$child = Category::create(['name' => 'Child', 'belongs_to' => 'A']);
$child->makeChildOf($root);
$grand = Category::create(['name' => 'Grand', 'belongs_to' => 'A']);
$grand->makeChildOf($child);
$sib = Category::create(['name' => 'Sib', 'belongs_to' => 'A']);
$sib->makeChildOf($root);
$other = Category::create(['name' => 'OtherRoot', 'belongs_to' => 'B']);

$grand = Category::find($grand->id); $root = Category::find($root->id); // fresh fetch, as a view would
check(renderNode($grand) === 'Root > Child > <b>Grand</b>', 'renderNode: '.renderNode($grand));
check(renderNode($root) === '<b>Root</b>', 'renderNode root');
check($root->getDescendants()->count() === 3, 'getDescendants');
check($grand->depth === 2, 'depth');
check($root->isRoot() && $grand->isLeaf(), 'isRoot/isLeaf');
check(Category::roots()->count() === 2, 'roots() across scopes');
check($root->lft === 1 && $root->rgt === 8, "root lft/rgt {$root->lft}/{$root->rgt}");
check($other->fresh()->lft === 1, 'scoped: separate tree for belongs_to=B');
$sib->fresh()->moveToLeftOf($child->fresh());
check($root->fresh()->children()->first()->name === 'Sib', 'moveToLeftOf');
check(Category::isValidNestedSet(), 'isValidNestedSet');
Category::rebuild(true);
check(Category::isValidNestedSet(), 'rebuild');
check(count(Category::where('belongs_to', 'A')->get()->toHierarchy()) === 1, 'toHierarchy');
$child->fresh()->delete();
check(Category::count() === 3 && Category::isValidNestedSet(), 'delete prunes subtree');

echo 'PHP '.PHP_VERSION.' illuminate '.(Composer\InstalledVersions::isInstalled('illuminate/database') ? Composer\InstalledVersions::getPrettyVersion('illuminate/database') : Composer\InstalledVersions::getPrettyVersion('laravel/framework'))."\n";
echo 'deprecations: '.count($deprecations)."\n";
foreach (array_keys($deprecations) as $d) echo "  $d\n";
exit(empty($GLOBALS['fail']) ? 0 : 1);
