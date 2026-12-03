<?php

namespace App\Services;

use App\Models\Pns;
use App\Models\RiwayatJabatanPns;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class RiwayatJabatanService
{
    /**
     * Mengambil riwayat jabatan yang sedang aktif.
     */
    public function getJabatanAktif(Pns $pns): ?RiwayatJabatanPns
    {
        return $pns->riwayatJabatan()
            ->where('is_current', true)
            ->first();
    }

    /**
     * Memeriksa apakah PNS sudah memiliki jabatan aktif.
     */
    public function memilikiJabatanAktif(Pns $pns): bool
    {
        return $pns->riwayatJabatan()
            ->where('is_current', true)
            ->exists();
    }

    /**
     * Memeriksa kelayakan TMT perubahan jabatan.
     *
     * Method ini tidak mengubah database.
     * Harus dipanggil di dalam transaksi perubahan jabatan
     * setelah baris PNS dikunci.
     */
    public function validasiTmtJabatan(
        Pns $pns,
        string $tmtBaru
    ): void {
        // 1. Pastikan TMT menggunakan format YYYY-MM-DD.
        try {
            $tanggalBaru = Carbon::createFromFormat(
                '!Y-m-d',
                $tmtBaru
            );
        } catch (\Throwable $e) {
            throw new \DomainException(
                'Format TMT jabatan tidak valid.'
            );
        }

        if (
            $tanggalBaru === false ||
            $tanggalBaru->format('Y-m-d') !== $tmtBaru
        ) {
            throw new \DomainException(
                'Format TMT jabatan tidak valid.'
            );
        }

        // 2. Ambil riwayat jabatan aktif.
        $riwayatAktif = $pns->riwayatJabatan()
            ->where('is_current', true)
            ->get();

        // 3. Tidak boleh lebih dari satu jabatan aktif.
        if ($riwayatAktif->count() > 1) {
            throw new \DomainException(
                'PNS memiliki lebih dari satu jabatan aktif.'
            );
        }

        // 4. Periksa kelengkapan dan TMT jabatan aktif.
        $jabatanAktif = $riwayatAktif->first();

        if ($jabatanAktif) {

            if (
                $jabatanAktif->tmt_jabatan === null ||
                $jabatanAktif->tanggal_selesai !== null
            ) {
                throw new \DomainException(
                    'Data jabatan aktif belum lengkap. '
                    .'Verifikasi TMT dan tanggal selesai terlebih dahulu.'
                );
            }

            $tanggalLama = Carbon::parse(
                $jabatanAktif->tmt_jabatan
            );

            if ($tanggalBaru->lte($tanggalLama)) {
                throw new \DomainException(
                    'TMT jabatan baru harus setelah TMT jabatan aktif.'
                );
            }
        }

        // 5. Periksa kelengkapan periode riwayat historis.
        $riwayatBelumLengkap = $pns->riwayatJabatan()
            ->where('is_current', false)
            ->where(function ($query) {
                $query->whereNull('tmt_jabatan')
                    ->orWhereNull('tanggal_selesai');
            })
            ->exists();

        if ($riwayatBelumLengkap) {
            throw new \DomainException(
                'Terdapat riwayat jabatan yang belum lengkap. '
                .'Verifikasi TMT dan tanggal selesai terlebih dahulu.'
            );
        }
        // 5. Periksa apakah tanggal baru bertabrakan
        // dengan periode riwayat lama yang tertutup.
        $adaBenturan = $pns->riwayatJabatan()
            ->where('is_current', false)
            ->whereNotNull('tmt_jabatan')
            ->whereDate('tmt_jabatan', '<=', $tmtBaru)
            ->where(function ($query) use ($tmtBaru) {
                $query->whereNull('tanggal_selesai')
                    ->orWhereDate(
                        'tanggal_selesai',
                        '>=',
                        $tmtBaru
                    );
            })
            ->exists();

        if ($adaBenturan) {
            throw new \DomainException(
                'TMT jabatan baru bertabrakan dengan riwayat jabatan sebelumnya.'
            );
        }
    }

    /**
     * Menyimpan perubahan jabatan PNS secara transaksional.
     *
     * Jabatan lama ditutup dan jabatan baru dibuat
     * dalam satu transaksi database.
     */
    public function ubahJabatan(
        Pns $pns,
        array $data
    ): RiwayatJabatanPns {

        return DB::transaction(function () use ($pns, $data) {

            // 1. Kunci baris PNS.
            $pegawai = Pns::query()
                ->whereKey($pns->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            // 2. Validasi TMT jabatan baru.
            $this->validasiTmtJabatan(
                $pegawai,
                $data['tmt_jabatan']
            );

            // 3. Ambil dan kunci jabatan aktif.
            $jabatanAktif = $pegawai->riwayatJabatan()
                ->where('is_current', true)
                ->lockForUpdate()
                ->first();

            // 4. Tutup jabatan lama.
            if ($jabatanAktif) {

                $tanggalSelesai = Carbon::parse(
                    $data['tmt_jabatan']
                )->subDay()->toDateString();

                $jabatanAktif->update([
                    'tanggal_selesai' => $tanggalSelesai,
                    'is_current' => false,
                ]);
            }

            // 5. Buat riwayat jabatan baru.
            return $pegawai->riwayatJabatan()->create([
                'jabatan_id' => $data['jabatan_id'],
                'kelompok_jabatan_id' => $data['kelompok_jabatan_id'],
                'level_asesmen_id' => $data['level_asesmen_id'] ?? null,
                'opd_id' => $data['opd_id'],
                'tmt_jabatan' => $data['tmt_jabatan'],
                'tanggal_selesai' => null,
                'nomor_sk' => $data['nomor_sk'] ?? null,
                'tanggal_sk' => $data['tanggal_sk'] ?? null,
                'jenis_perubahan' => $data['jenis_perubahan'],
                'sumber_data' => 'input_manual',
                'status_verifikasi' => 'belum_diverifikasi',
                'is_current' => true,
                'keterangan' => $data['keterangan'] ?? null,
            ]);

        }, 3);
    }
}
