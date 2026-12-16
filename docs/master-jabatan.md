# Dokumentasi Modul Master Jabatan

## 1. Informasi Modul

- Aplikasi: SI-IDP Kabupaten Indramayu
- Modul: Master Jabatan
- Branch: feature/master-jabatan
- Tanggal dokumentasi: 16 Desember 2026
- Status: Finalisasi modul

## 2. Ruang Lingkup

- Daftar dan pencarian jabatan.
- Filter kelompok jabatan dan status.
- Statistik global dan pagination.
- Penambahan jabatan.
- Detail jabatan dan riwayat penggunaan.
- Perubahan identitas jabatan.
- Aktivasi dan deaktivasi jabatan.
- Pemetaan kelompok jabatan dan level asesmen.
- Integrasi dengan riwayat jabatan PNS.

## 3. Aturan Bisnis

1. Kode jabatan harus unik.
2. Kelompok jabatan dan level asesmen harus valid.
3. Pemetaan kelompok dan level asesmen harus aktif.
4. Satu master jabatan dapat digunakan oleh banyak PNS.
5. Identitas jabatan yang pernah digunakan dalam
   riwayat PNS tidak dapat diubah.
6. Jabatan yang masih digunakan sebagai jabatan
   aktif PNS tidak dapat dinonaktifkan.
7. Jabatan dengan riwayat sebelumnya dapat
   dinonaktifkan apabila tidak memiliki riwayat aktif.
8. Aktivasi kembali memerlukan referensi yang valid.
9. Penghapusan permanen jabatan tidak disediakan.
10. Aktivasi dan deaktivasi tidak menghapus riwayat PNS.

## 4. Hak Akses

Pengelolaan Master Jabatan dibatasi untuk:

- super_admin
- operator

Akses dilindungi oleh middleware autentikasi,
status pengguna aktif, dan role.

## 5. Integritas Transaksi

Fungsi yang dilindungi transaksi database:

- JabatanController::update()
- JabatanController::toggleStatus()
- RiwayatJabatanService::ubahJabatan()

Mekanisme perlindungan:

- DB::transaction().
- lockForUpdate() pada Master Jabatan.
- Pemeriksaan ulang riwayat penggunaan.
- Validasi ulang referensi jabatan.
- Penguncian PNS dan riwayat aktif pada service.
- Rollback apabila transaksi mengalami kegagalan.
- Aktivasi dan deaktivasi bersifat idempotent
  terhadap permintaan status yang sama.

## 6. Hasil Pengujian

| Pengujian | Hasil |
|---|---|
| Full regression sebelum perbaikan terakhir | 112 PASS, 810 assertions |
| Pengujian malformed old input | 2 PASS, 21 assertions |
| Audit sampling kode transaksi | 5/5 PASS |
| UAT sampling akhir | 3/3 PASS |
| Pengujian konkurensi MySQL | Deferred |

Automated test menggunakan SQLite in-memory.
Pengujian tersebut tidak membuktikan perilaku
konkurensi transaksi pada MySQL.

## 7. Catatan Teknis dan Backlog

- CT-01: Pengujian konkurensi MySQL ditunda
  hingga pengujian integrasi akhir.
- CT-02: Penanganan malformed old input selesai.
- CT-03: Koordinasi transaksi perubahan referensi
  kelompok, level dan pemetaan dibahas pada
  pengembangan modul referensi terkait.
- CT-04: Standarisasi tampilan zona waktu
  dibahas pada tahap berikutnya.
- CT-05: Perbedaan perilaku dropdown Create
  dan Edit dipertahankan sesuai desain.

## 8. Strategi Pengembangan

Pengembangan menggunakan pendekatan SDLC Waterfall
dengan strategi percepatan MVP dan Risk-Based Testing.

Audit dan UAT dilakukan secara sampling tanpa
mengabaikan keamanan, hak akses, aturan bisnis,
dan integritas database.

Pengujian konkurensi MySQL wajib diselesaikan
sebelum sistem dinyatakan siap produksi.
