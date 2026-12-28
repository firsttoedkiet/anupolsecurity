<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class EncryptPiiColumnsCommand extends Command
{
    /**
     * backfill ข้อความ plain → encrypted ของคอลัมน์ PII ที่โมเดลตั้ง cast 'encrypted'
     * idempotent: ค่าที่ decrypt ได้ (เข้ารหัสแล้ว) จะถูกข้าม รันซ้ำปลอดภัย
     */
    protected $signature = 'app:pii-encrypt {--dry-run : นับอย่างเดียว ไม่เขียนฐานข้อมูล} {--chunk=200}';

    protected $description = 'Encrypt คอลัมน์ PII (เลขบัตรประชาชน/เลขผู้เสียภาษี) ที่ยังไม่ถูกเข้ารหัส';

    private array $targets = [
        ['job_applications', 'id_card_number'],
        ['guards', 'tax_id'],
        ['permanent_employee_registers', 'national_id'],
        ['personnel_verifications', 'national_id'],
        ['third_party_records', 'id_card'],
    ];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $chunk = max(50, (int) $this->option('chunk'));

        foreach ($this->targets as [$table, $column]) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                $this->warn("{$table}.{$column}: ไม่มีตาราง/คอลัมน์ — ข้าม");
                continue;
            }

            $encrypted = 0;
            $skipped = 0;
            $failed = 0;

            DB::table($table)
                ->whereNotNull($column)
                ->where($column, '!=', '')
                ->orderBy('id')
                ->chunkById($chunk, function ($rows) use ($table, $column, $dryRun, &$encrypted, &$skipped, &$failed): void {
                    foreach ($rows as $row) {
                        $value = (string) $row->{$column};
                        if ($value === '') {
                            $skipped++;
                            continue;
                        }

                        try {
                            Crypt::decryptString($value);
                            $skipped++; // เข้ารหัสแล้ว
                            continue;
                        } catch (DecryptException $e) {
                            // plain — ไปเข้ารหัส
                        } catch (Throwable $e) {
                            $failed++;
                            continue;
                        }

                        try {
                            $ciphertext = Crypt::encryptString($value);
                            if (! $dryRun) {
                                DB::table($table)->where('id', $row->id)->update([$column => $ciphertext]);
                            }
                            $encrypted++;
                        } catch (Throwable $e) {
                            $failed++;
                            $this->error("  {$table}#{$row->id}: ".$e->getMessage());
                        }
                    }
                });

            $this->line(sprintf(
                '%s.%s — เข้ารหัสใหม่ %d, ข้าม (เข้ารหัสแล้ว/ว่าง) %d, error %d%s',
                $table,
                $column,
                $encrypted,
                $skipped,
                $failed,
                $dryRun ? ' [dry-run]' : ''
            ));
        }

        return self::SUCCESS;
    }
}
