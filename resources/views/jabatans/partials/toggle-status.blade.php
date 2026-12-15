
{{-- Tombol aktivasi dan deaktivasi Master Jabatan --}}

@if ($jabatan->is_active && $jabatan->riwayat_aktif_count > 0)

    {{-- Deaktivasi ditolak jika masih memiliki riwayat aktif. --}}
    <button type="button"
            class="btn btn-sm btn-outline-secondary"
            disabled
            title="Jabatan masih digunakan sebagai jabatan aktif">

        <i class="bi bi-toggle-on me-1"></i>
        Nonaktifkan

    </button>

@else

    <form method="POST"
          action="{{ route('jabatans.toggle-status', $jabatan) }}"
          class="d-inline-block"
          onsubmit="
              if (this.dataset.submitting === 'true') {
                  return false;
              }

              if (!confirm(this.dataset.confirm)) {
                  return false;
              }

              this.dataset.submitting = 'true';
              this.querySelector('button[type=submit]').disabled = true;

              return true;
          "
          data-confirm="{{ $jabatan->is_active
              ? 'Apakah Anda yakin ingin menonaktifkan jabatan ini? Seluruh riwayat penggunaan tetap tersimpan.'
              : 'Apakah Anda yakin ingin mengaktifkan kembali jabatan ini?' }}">


            @csrf
            @method('PATCH')

            {{-- Status tujuan untuk menjamin idempotensi request --}}
            <input type="hidden"
                name="is_active"
                value="{{ $jabatan->is_active ? '0' : '1' }}">

            @if ($jabatan->is_active)


            <button type="submit"
                    class="btn btn-sm btn-outline-danger">

                <i class="bi bi-toggle-off me-1"></i>
                Nonaktifkan

            </button>

        @else

            <button type="submit"
                    class="btn btn-sm btn-outline-success">

                <i class="bi bi-toggle-on me-1"></i>
                Aktifkan

            </button>

        @endif

    </form>

@endif
