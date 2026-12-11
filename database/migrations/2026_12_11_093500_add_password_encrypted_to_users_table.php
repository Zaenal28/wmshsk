<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'password_encrypted')) {
                $table->text('password_encrypted')->nullable()->after('password');
            }
        });

        // Backfill terenkripsi untuk akun default yang sudah ada (menggunakan verifikasi Hash::check)
        $knownDefaults = ['hsksecret0208', 'password123'];
        $users = DB::table('users')->whereNull('password_encrypted')->get(['id', 'password']);

        foreach ($users as $u) {
            foreach ($knownDefaults as $candidate) {
                if (Hash::check($candidate, $u->password)) {
                    DB::table('users')
                        ->where('id', $u->id)
                        ->update(['password_encrypted' => Crypt::encryptString($candidate)]);
                    break;
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'password_encrypted')) {
                $table->dropColumn('password_encrypted');
            }
        });
    }
};
