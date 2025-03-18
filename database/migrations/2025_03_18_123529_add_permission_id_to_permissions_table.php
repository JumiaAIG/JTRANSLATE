<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Jumia\AclModule\Models\AclModuleApi;
use Jumia\AclModule\Models\Permission;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('permissions', function (Blueprint $table) {
            $table->integer('acl_permission_id')->default(0);
        });

        foreach(AclModuleApi::getAllPermissions() as $name => $id) {
            Permission::where('name', $name)->update(['acl_permission_id' => $id]);
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('permissions', function (Blueprint $table) {
            $table->dropColumn('acl_permission_id');
        });
    }
};
