<?php

namespace App\Services;

use App\Models\Pns;
use App\Models\RiwayatJabatanPns;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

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
 * Fondasi transaksi perubahan jabatan PNS.
 *
 * Belum melakukan penyimpanan perubahan jabatan.
 */
public function persiapkanPerubahanJabatan(Pns $pns): array
{
    return DB::transaction(function () use ($pns): array {

        // Mengunci baris PNS selama transaksi berlangsung.
        $pegawai = Pns::query()
            ->whereKey($pns->getKey())
            ->lockForUpdate()
            ->firstOrFail();

        // Mengambil semua catatan jabatan aktif.
        $jabatanAktif = $pegawai->riwayatJabatan()
            ->where('is_current', true)
            ->get();

        // Menolak jika ditemukan lebih dari satu jabatan aktif.
        if ($jabatanAktif->count() > 1) {
            throw new \DomainException(
                'Data PNS memiliki lebih dari satu jabatan aktif.'
            );
        }

        return [
            'pns_id' => $pegawai->id,
            'jumlah_jabatan_aktif' => $jabatanAktif->count(),
            'jabatan_aktif_id' => $jabatanAktif->first()?->id,
        ];
    }, 3);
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

    // 4. Periksa TMT jabatan aktif sebelumnya.
    $jabatanAktif = $riwayatAktif->first();

    if ($jabatanAktif && $jabatanAktif->tmt_jabatan) {

        $tanggalLama = Carbon::parse(
            $jabatanAktif->tmt_jabatan
        );

        if ($tanggalBaru->lte($tanggalLama)) {
            throw new \DomainException(
                'TMT jabatan baru harus setelah TMT jabatan aktif.'
            );
        }
    }


    // 5. Periksa kelengkapan periode historis.
    // Riwayat nonaktif harus memiliki tanggal mulai
    // dan tanggal selesai yang jelas.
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
            . 'Verifikasi TMT dan tanggal selesai terlebih dahulu.'
        );
    }

    // 6. Periksa periode historis yang bertabrakan
    // dengan tanggal mulai jabatan baru.
    $adaBenturan = $pns->riwayatJabatan()
        ->where('is_current', false)
        ->whereDate('tmt_jabatan', '<=', $tmtBaru)
        ->whereDate('tanggal_selesai', '>=', $tmtBaru)
        ->exists();

    if ($adaBenturan) {
        throw new \DomainException(
            'TMT jabatan baru bertabrakan dengan '
            . 'periode riwayat jabatan sebelumnya.'
        );
    }

}

}
