<?php

// php tests/initial-setup.php
putenv('APP_ENV=testing');
putenv('DB_CONNECTION=sqlite');
putenv('DB_DATABASE=:memory:');
putenv('APP_KEY=base64:MDEyMzQ1Njc4OWFiY2RlZjAxMjM0NTY3ODlhYmNkZWY=');

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\InitialSetup;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

$directory = sys_get_temp_dir().'/dtsd-setup-'.bin2hex(random_bytes(8));
mkdir($directory.'/app', 0700, true);
$app->useStoragePath($directory);
$token = str_repeat('a', 64);
file_put_contents($directory.'/app/.setup_token', $token);

Schema::create('installation_state', function (Blueprint $table) {
    $table->integer('id')->primary();
    $table->timestamp('completed_at')->nullable();
});
DB::table('installation_state')->insert(['id' => 1, 'completed_at' => null]);
Schema::create('users', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->string('email');
    $table->string('password');
    $table->string('role');
    $table->unsignedBigInteger('region_id')->nullable();
    $table->boolean('is_active');
    $table->boolean('must_change_password');
    $table->timestamps();
});
$setup = $app->make(InitialSetup::class);
$data = ['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'test-password-123', 'setup_code' => str_repeat('b', 64)];

try {
    if (! $setup->available()) throw new RuntimeException('Setup awal seharusnya tersedia.');
    try {
        $setup->createAdmin($data);
        throw new RuntimeException('Kode yang salah seharusnya ditolak.');
    } catch (ValidationException $e) {
        if (! isset($e->errors()['setup_code'])) throw $e;
    }
    $data['setup_code'] = $token;
    try {
        $setup->createAdmin($data);
        throw new RuntimeException('Impor WI seharusnya gagal tanpa tabel work_instructions.');
    } catch (Illuminate\Database\QueryException $e) {
        if (! str_contains($e->getMessage(), 'work_instructions')) throw $e;
    }
    if (DB::table('users')->count() !== 0 || DB::table('installation_state')->value('completed_at') !== null) {
        throw new RuntimeException('Kegagalan impor harus membatalkan akun dan status setup.');
    }

    Schema::create('work_instructions', function (Blueprint $table) {
        $table->id();
        foreach (['title', 'category', 'description', 'doc_number', 'revision', 'issued_on', 'department', 'purpose', 'scope', 'responsibility', 'tools', 'definitions'] as $column) {
            $table->text($column)->nullable();
        }
        $table->unsignedBigInteger('created_by');
        $table->timestamps();
        $table->softDeletes();
    });
    Schema::create('wi_steps', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('work_instruction_id');
        $table->integer('position');
        foreach (['section', 'title', 'parameter', 'description'] as $column) $table->text($column)->nullable();
        $table->timestamps();
    });
    $setup->createAdmin($data);
    if (DB::table('users')->count() !== 1 || DB::table('wi_steps')->count() !== 78 || $setup->available() || is_file($directory.'/app/.setup_token')) {
        throw new RuntimeException('Setup berhasil tidak menyimpan data yang diharapkan.');
    }
    DB::table('users')->delete();
    if ($setup->available()) throw new RuntimeException('Setup tidak boleh terbuka lagi setelah akun dihapus.');
    try {
        $setup->createAdmin($data);
        throw new RuntimeException('Setup ulang seharusnya ditolak.');
    } catch (HttpException $e) {
        if ($e->getStatusCode() !== 404) throw $e;
    }
    echo "Setup awal, rollback, dan penutupan permanen: OK\n";
} finally {
    if (is_file($directory.'/app/.setup_token')) unlink($directory.'/app/.setup_token');
    rmdir($directory.'/app');
    rmdir($directory);
}
