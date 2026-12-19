<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Deteksi (dan perbaiki) password yang tersimpan bukan sebagai hash bcrypt.
 *
 * Kasus nyata: baris aq_users berisi placeholder seperti
 * "$2y$12$REPLACE_WITH_BCRYPT_HASH_OF_DemoAqwa2026!" sehingga login
 * melempar RuntimeException dari BcryptHasher.
 *
 * Memeriksa dua tabel: users (admin Sportainment) dan aq_users (member AQWA).
 */
class CheckPasswordHashes extends Command
{
    protected $signature = 'aqwa:check-password-hashes
                            {--table=* : Tabel yang diperiksa (default: users, aq_users)}
                            {--reset= : Password baru untuk semua akun yang rusak}';

    protected $description = 'Periksa password users/aq_users yang bukan hash bcrypt valid';

    public function handle(): int
    {
        $tables = $this->option('table') ?: ['users', 'aq_users'];
        $broken = [];

        foreach ($tables as $table) {
            if (! Schema::hasTable($table)) {
                $this->line("Tabel {$table} tidak ada, dilewati.");

                continue;
            }

            DB::table($table)
                ->select(['id', 'email', 'password'])
                ->orderBy('id')
                ->chunk(200, function ($rows) use ($table, &$broken) {
                    foreach ($rows as $row) {
                        $hash = (string) $row->password;

                        if ($hash === '' || password_get_info($hash)['algoName'] !== 'bcrypt') {
                            $broken[] = ['table' => $table, 'id' => $row->id, 'email' => $row->email, 'hash' => $hash];
                        }
                    }
                });
        }

        if ($broken === []) {
            $this->info('Semua password memakai hash bcrypt yang valid.');

            return self::SUCCESS;
        }

        $this->warn(count($broken).' akun punya password tidak valid:');
        $this->table(
            ['Tabel', 'ID', 'Email', 'Isi kolom password'],
            array_map(fn (array $b) => [
                $b['table'],
                $b['id'],
                $b['email'],
                mb_substr($b['hash'], 0, 45),
            ], $broken),
        );

        $resetTo = $this->option('reset');

        if ($resetTo === null) {
            $this->line('Jalankan ulang dengan --reset="PasswordBaru" untuk memperbaiki.');

            return self::FAILURE;
        }

        $hash = Hash::make($resetTo);

        foreach ($broken as $b) {
            DB::table($b['table'])->where('id', $b['id'])->update(['password' => $hash]);
        }

        $this->info(count($broken).' akun direset.');

        return self::SUCCESS;
    }
}
