<?php
// Usage: php smoke_kalnoy.php <vendor-dir>   (same schema/scenario as smoke.php, kalnoy/nestedset API)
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

// Unchanged schema from src/migrations (lft/rgt/depth/parent_id/belongs_to)
DB::schema()->create('categories', function ($t) {
    $t->id(); $t->timestamps();
    $t->foreignId('parent_id')->nullable()->index();
    $t->integer('lft')->nullable()->index();
    $t->integer('rgt')->nullable()->index();
    $t->integer('depth')->nullable();
    $t->string('name');
    $t->string('belongs_to')->nullable();
});

class Category extends Illuminate\Database\Eloquent\Model {
    use Kalnoy\Nestedset\NodeTrait;
    protected $table = 'categories';
    protected $fillable = ['name', 'belongs_to'];
    public function getLftName() { return 'lft'; }
    public function getRgtName() { return 'rgt'; }
    protected function getScopeAttributes() { return ['belongs_to']; }
}

function renderNode($node) {
    $html = '';
    foreach ($node->ancestors()->defaultOrder()->get()->push($node) as $a) {
        if ($node->is($a) && $node->isRoot()) $html .= "<b>{$a->name}</b>";
        elseif ($node->is($a)) $html .= " > <b>{$a->name}</b>";
        elseif ($a->isRoot()) $html .= $a->name;
        else $html .= " > {$a->name}";
    }
    return $html;
}

function check($cond, $msg) { echo ($cond ? 'PASS ' : 'FAIL ')."$msg\n"; if (!$cond) $GLOBALS['fail'] = true; }

$root = Category::create(['name' => 'Root', 'belongs_to' => 'A']);
$child = Category::create(['name' => 'Child', 'belongs_to' => 'A']); $child->appendToNode($root)->save();
$grand = Category::create(['name' => 'Grand', 'belongs_to' => 'A']); $grand->appendToNode($child->refresh())->save();
$sib = Category::create(['name' => 'Sib', 'belongs_to' => 'A']); $sib->appendToNode($root->refresh())->save();
$other = Category::create(['name' => 'OtherRoot', 'belongs_to' => 'B']);

$grand = Category::find($grand->id); $root = Category::find($root->id);
check(renderNode($grand) === 'Root > Child > <b>Grand</b>', 'renderNode: '.renderNode($grand));
check(renderNode($root) === '<b>Root</b>', 'renderNode root');
check($root->descendants()->count() === 3, 'descendants (getDescendants)');
$d = Category::scoped(['belongs_to' => 'A'])->withDepth('computed_depth')->find($grand->id); check((int)$d->computed_depth === 2, 'scoped()->withDepth (depth)');
check($root->isRoot() && $grand->isLeaf(), 'isRoot/isLeaf');
check(Category::whereIsRoot()->count() === 2, 'whereIsRoot (roots)');
check($root->lft === 1 && $root->rgt === 8, "root lft/rgt {$root->lft}/{$root->rgt}");
check($other->fresh()->lft === 1, 'scoped: separate tree for belongs_to=B');
$sib->fresh()->beforeNode($child->fresh())->save();
check($root->fresh()->children()->defaultOrder()->first()->name === 'Sib', 'beforeNode (moveToLeftOf)');
check(!Category::scoped(['belongs_to' => 'A'])->isBroken(), 'isBroken (isValidNestedSet)');
Category::scoped(['belongs_to' => 'A'])->fixTree();
check(!Category::scoped(['belongs_to' => 'A'])->isBroken(), 'fixTree (rebuild)');
check(count(Category::where('belongs_to', 'A')->get()->toTree()) === 1, 'toTree (toHierarchy)');
$child->fresh()->delete();
check(Category::count() === 3 && !Category::scoped(['belongs_to' => 'A'])->isBroken(), 'delete prunes subtree');

echo 'PHP '.PHP_VERSION.' illuminate '.Composer\InstalledVersions::getPrettyVersion('illuminate/database').' nestedset '.Composer\InstalledVersions::getPrettyVersion('kalnoy/nestedset')."\n";
echo 'deprecations: '.count($deprecations)."\n";
foreach (array_keys($deprecations) as $d) echo "  $d\n";
exit(empty($GLOBALS['fail']) ? 0 : 1);
