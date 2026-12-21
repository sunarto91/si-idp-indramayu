<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::connection()->getDriverName();

        $operations = $this->operations($driver);

        // Pastikan data existing memenuhi ketentuan.
        $invalid = $this->invalidCondition('', $driver);

        if (DB::table('standar_kompetensi_jabatan')
            ->whereRaw($invalid)
            ->exists()) {
            throw new RuntimeException(
                'Masih terdapat struktur atau versi SKJ tidak valid.'
            );
        }

        // Catat operasi yang berhasil untuk pemulihan
        // apabila salah satu operasi migration gagal.
        $completed = [];

        try {
            foreach ($operations as [$create, $drop]) {
                DB::unprepared($create);

                $completed[] = $drop;
            }
        } catch (Throwable $exception) {
            foreach (array_reverse($completed) as $drop) {
                DB::unprepared($drop);
            }

            throw $exception;
        }
    }

    public function down(): void
    {
        $driver = DB::connection()->getDriverName();

        foreach (
            array_reverse($this->operations($driver)) as [, $drop]
        ) {
            DB::unprepared($drop);
        }
    }

    /**
     * Menentukan constraint sesuai database yang digunakan.
     */
    private function operations(string $driver): array
    {
        if ($driver === 'mysql') {
            $operations = [
                [
                    <<<'SQL'
                    ALTER TABLE standar_kompetensi_jabatan
                    ADD UNIQUE INDEX uk_skj_referensi_versi (
                        (
                            CASE
                                WHEN jenis_standar = 'referensi'
                                THEN kelompok_jabatan_id
                                ELSE NULL
                            END
                        ),
                        (LOWER(TRIM(jenjang))),
                        versi
                    ),
                    ADD UNIQUE INDEX uk_skj_spesifik_versi (
                        (
                            CASE
                                WHEN jenis_standar = 'spesifik'
                                THEN jabatan_id
                                ELSE NULL
                            END
                        ),
                        versi
                    )
                    SQL,
                    <<<'SQL'
                    ALTER TABLE standar_kompetensi_jabatan
                    DROP INDEX uk_skj_referensi_versi,
                    DROP INDEX uk_skj_spesifik_versi
                    SQL,
                ],
            ];
        } elseif ($driver === 'sqlite') {
            $operations = [
                [
                    <<<'SQL'
                    CREATE UNIQUE INDEX uk_skj_referensi_versi
                    ON standar_kompetensi_jabatan (
                        kelompok_jabatan_id,
                        LOWER(TRIM(jenjang)),
                        versi
                    )
                    WHERE jenis_standar = 'referensi'
                    SQL,
                    'DROP INDEX uk_skj_referensi_versi',
                ],
                [
                    <<<'SQL'
                    CREATE UNIQUE INDEX uk_skj_spesifik_versi
                    ON standar_kompetensi_jabatan (
                        jabatan_id,
                        versi
                    )
                    WHERE jenis_standar = 'spesifik'
                    SQL,
                    'DROP INDEX uk_skj_spesifik_versi',
                ],
            ];
        } else {
            throw new RuntimeException(
                'Driver database tidak didukung: '.$driver
            );
        }

        $invalid = $this->invalidCondition('NEW.', $driver);

        // Melindungi proses INSERT dan UPDATE.
        foreach (['INSERT', 'UPDATE'] as $event) {
            $name = 'trg_skj_validasi_'.strtolower($event);

            if ($driver === 'mysql') {
                $create = <<<SQL
                    CREATE TRIGGER {$name}
                    BEFORE {$event}
                    ON standar_kompetensi_jabatan
                    FOR EACH ROW
                    BEGIN
                        IF ({$invalid}) THEN
                            SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT =
                                'Struktur atau versi SKJ tidak valid';
                        END IF;
                    END
                    SQL;
            } else {
                $create = <<<SQL
                    CREATE TRIGGER {$name}
                    BEFORE {$event}
                    ON standar_kompetensi_jabatan
                    FOR EACH ROW
                    WHEN ({$invalid})
                    BEGIN
                        SELECT RAISE(
                            ABORT,
                            'Struktur atau versi SKJ tidak valid'
                        );
                    END
                    SQL;
            }

            $operations[] = [
                $create,
                'DROP TRIGGER IF EXISTS '.$name,
            ];
        }

        return $operations;
    }

    /**
     * Ketentuan struktur dan batas versi SKJ.
     */
    private function invalidCondition(
        string $prefix,
        string $driver
    ): string {
        $jenis = $driver === 'mysql'
            ? "CAST({$prefix}jenis_standar AS BINARY)"
            : "{$prefix}jenis_standar COLLATE BINARY";

        $sqliteIntegerCheck = $driver === 'sqlite'
            ? "OR typeof({$prefix}versi) <> 'integer'"
            : '';

        return <<<SQL
            {$jenis} IS NULL

            OR {$jenis} NOT IN ('referensi', 'spesifik')

            OR {$prefix}versi IS NULL

            OR {$prefix}versi < 1

            OR {$prefix}versi > 4294967295

            {$sqliteIntegerCheck}

            OR (
                {$jenis} = 'referensi'
                AND (
                    {$prefix}kelompok_jabatan_id IS NULL
                    OR {$prefix}jenjang IS NULL
                    OR TRIM({$prefix}jenjang) = ''
                    OR {$prefix}jabatan_id IS NOT NULL
                )
            )

            OR (
                {$jenis} = 'spesifik'
                AND {$prefix}jabatan_id IS NULL
            )
            SQL;
    }
};
