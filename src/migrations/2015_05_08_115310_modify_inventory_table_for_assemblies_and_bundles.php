<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * @codeCoverageIgnore
 */
class ModifyInventoryTableForAssembliesAndBundles extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('inventories', function (Blueprint $table) {
            $table->boolean('is_assembly')->default(false);
            $table->boolean('is_bundle')->default(false);
            $table->boolean('is_parent')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('inventories', function (Blueprint $table) {
            $table->dropColumn('is_assembly');
            $table->dropColumn('is_bundle');
            $table->dropColumn('is_parent');
        });
    }
}
