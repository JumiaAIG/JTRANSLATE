<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Jumia\AclModule\Models\Permission;
use Symfony\Component\Console\Output\ConsoleOutput;

return new class extends Migration
{
    /** @var string[] */
    CONST PERMISSIONS = [
        'can_access' => 'Permission allowing platform access and usage.',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $output = new ConsoleOutput();

        // Recreate old permissions on system and sync them with ACL Module if they don't exist.
        foreach (self::PERMISSIONS as $name => $description) {
            Artisan::call('permission:create-permission', [
                'name'          => $name,
                'description'   => $description,
                '-S'            => true
            ], $output);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (self::PERMISSIONS as $name => $description) {
            Permission::findByName($name)->delete();
        }
    }
};
