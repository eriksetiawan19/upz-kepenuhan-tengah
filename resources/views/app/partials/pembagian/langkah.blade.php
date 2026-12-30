{{--
    Langkah pengurus sampai pembagian ditetapkan, dipakai dashboard dan tab Asnaf. $periode & $hasil (PembagianService::calculate()).
    $diTab → true di tab Asnaf: tombol penetapan langsung bekerja (#btn_finalize); di dashboard hanya tautan ke tab itu.
--}}
@use('App\Models\Periode')
@php
    $user = auth()->user();
    $query = ['periode' => SecurityHelper::encode($periode->id, false)];
    $masjidAktif = $hasil['masjid'];
    $belumLapor = $masjidAktif->where('laporan', 0)->pluck('name');
    $belumIsi = $masjidAktif->filter(fn($row) => !$row['jumlah']->sum())->pluck('name');
    // Daftar panjang disingkat agar tetap mudah dibaca.
    $sebut = fn($nama) => $nama->take(5)->join(', ') . ($nama->count() > 5 ? ', dan ' . ($nama->count() - 5) . ' lainnya' : '');
    $asnafKosong = $hasil['asnaf']->filter(fn($row) => $row['dana'] && !$row['jumlah'])->pluck('name');
    $kendala = match (true) {
        $hasil['menunggu'] > 0 => 'Periksa dulu semua laporan yang masuk.',
        !$hasil['total'] => 'Belum bisa, karena belum ada laporan yang diterima.',
        $asnafKosong->isNotEmpty() => 'Belum ada penerima untuk: ' . $asnafKosong->join(', ') . '.',
        default => null,
    };
    $langkah = [];
    if ($user->can('pelaporan.view')) {
        $langkah[] = [
            'judul' => 'Periksa laporan masjid',
            'selesai' => !$hasil['menunggu'] && $belumLapor->isEmpty(),
            'keterangan' => ($hasil['menunggu'] ? $hasil['menunggu'] . ' laporan perlu diperiksa. ' : '')
                . ($belumLapor->isEmpty() ? 'Semua masjid sudah melapor.' : $belumLapor->count() . ' masjid belum melapor: ' . $sebut($belumLapor) . '.'),
            'tombol' => $hasil['menunggu'] ? 'Periksa Laporan' : 'Lihat Laporan',
            'url' => route('zakat_fitrah.pelaporan.index', $query),
        ];
    }
    if ($user->can('pembagian.view')) {
        $langkah[] = [
            'judul' => 'Lengkapi jumlah penerima',
            'selesai' => $belumIsi->isEmpty(),
            'keterangan' => $belumIsi->isEmpty() ? 'Semua masjid sudah mengisi.' : $belumIsi->count() . ' masjid belum mengisi jumlah penerima: ' . $sebut($belumIsi) . '.',
            'tombol' => $belumIsi->isEmpty() ? 'Lihat Penerima' : ($user->can('pembagian.edit') ? 'Isi Penerima' : 'Lihat Penerima'),
            'url' => route('zakat_fitrah.pembagian.index', $query) . '#rincian_masjid',
        ];
    }
    if ($user->can('pembagian.finalize')) {
        $langkah[] = [
            'judul' => 'Tetapkan pembagian',
            'selesai' => false,
            'keterangan' => $kendala ?? ($periode->status === Periode::STATUS_OPEN
                ? 'Lakukan bila semua masjid sudah selesai mengisi. Periode masih dibuka sampai ' . FunctionHelper::dateFormatter($periode->tanggal_tutup) . '.'
                : 'Semua angka dikunci, lalu masjid bisa melihat bagiannya.'),
            'tombol' => 'Tetapkan Pembagian',
        ] + ($diTab ? ['id' => 'btn_finalize', 'nonaktif' => $kendala !== null] : ['url' => route('zakat_fitrah.pembagian.index', $query)]);
        // Di dashboard tombolnya baru tampil setelah tidak ada kendala.
        if (!$diTab && $kendala !== null) {
            $langkah[array_key_last($langkah)]['tombol'] = null;
        }
    }
@endphp
@include('app.partials.langkah')
