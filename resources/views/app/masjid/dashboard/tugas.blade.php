{{-- Yang perlu dikerjakan petugas di periode yang dibuka, satu langkah satu tombol besar. Dari Masjid\PelaporanService::dashboardData(): $periode, $tugas. --}}
@if (!$periode)
    <div class="alert app-soft-info mb-4">Saat ini <strong>tidak ada yang perlu diisi</strong>. Laporan zakat bisa diisi setelah UPZ membuka periode berikutnya.</div>
@else
    @php
        $query = ['periode' => SecurityHelper::encode($periode->id, false)];
        $tertunda = $tugas['perluDiperbaiki'] + $tugas['belumDikirim'];
        $langkah = [
            [
                'judul' => 'Laporkan zakat yang diterima',
                'selesai' => $tugas['terkirim'] && !$tertunda,
                'keterangan' => match (true) {
                    $tugas['perluDiperbaiki'] > 0 => $tugas['perluDiperbaiki'] . ' laporan dikembalikan UPZ dan perlu diperbaiki.',
                    $tugas['belumDikirim'] > 0 => $tugas['belumDikirim'] . ' laporan sudah disimpan tapi belum dikirim ke UPZ.',
                    $tugas['terkirim'] > 0 => $tugas['terkirim'] . ' laporan sudah dikirim. Bila ada zakat baru yang masuk, buat laporan lagi.',
                    default => 'Belum ada laporan. Isi jumlah zakat fitrah dan zakat mal yang diterima masjid.',
                },
                'tombol' => $tertunda ? 'Lihat Laporan' : ($tugas['terkirim'] ? 'Tambah Laporan' : 'Isi Laporan'),
                'url' => $tertunda ? route('masjid.pelaporan.index', $query) : route('masjid.pelaporan.create'),
            ],
            [
                'judul' => 'Isi jumlah penerima zakat',
                'selesai' => !$tugas['isiPenerima'],
                'keterangan' => $tugas['penerima'] ? 'Sudah diisi: ' . FunctionHelper::numberFormatter($tugas['penerima']) . ' orang.' : 'Berapa orang fakir, miskin, dan lainnya di masjid ini yang berhak menerima.',
                'tombol' => $tugas['isiPenerima'] ? 'Isi Penerima' : 'Lihat Penerima',
                'url' => route('masjid.pembagian.index', $query),
            ],
        ];
    @endphp
    <div class="card mb-4">
        <div class="card-body p-4">
            <h2 class="h4 mb-1">Yang perlu dikerjakan</h2>
            <p class="text-muted mb-2">{{ $periode->name }}, paling lambat <strong>{{ FunctionHelper::dateFormatter($periode->tanggal_tutup) }}</strong></p>
            @include('app.partials.langkah')
        </div>
    </div>
@endif
