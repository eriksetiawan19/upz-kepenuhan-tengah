{{-- Dari DashboardService::pageData(): $periode, $hasil, $berikutnya; hanya ada bila $bolehZakat. --}}
@use('App\Models\Periode')
<x-app-layout :web="$web">
    <p class="fs-5 mb-3">Assalamu'alaikum, <strong>{{ auth()->user()->name }}</strong></p>

    @if (!$bolehZakat)
        <div class="alert app-soft-info">Silakan pilih menu di samping untuk mulai bekerja.</div>
    @elseif (!$periode)
        <div class="card">
            <div class="card-body p-4">
                <h2 class="h4 mb-1">{{ $berikutnya ? $berikutnya->name . ' belum dibuka' : 'Belum ada periode' }}</h2>
                <p class="text-muted">{{ $berikutnya ? 'Masjid bisa mulai melapor pada ' . FunctionHelper::dateFormatter($berikutnya->tanggal_buka) . '.' : 'Buat periode Ramadan dulu agar masjid bisa melaporkan zakatnya.' }}</p>
                <a href="{{ route('zakat_fitrah.periode.index') }}" class="btn btn-primary btn-lg">{{ !$berikutnya && auth()->user()->can('periode.create') ? 'Buat Periode' : 'Lihat Periode' }}</a>
            </div>
        </div>
    @else
        <div class="card mb-3">
            <div class="card-body p-4">
                <h2 class="h4 mb-1">{{ $periode->pembagian_ditetapkan_at ? 'Pembagian sudah selesai ditetapkan' : 'Yang perlu dikerjakan' }}</h2>
                <p class="text-muted mb-2">{{ $periode->name }}, {{ $periode->status === Periode::STATUS_OPEN ? 'dibuka sampai' : 'ditutup' }} <strong>{{ FunctionHelper::dateFormatter($periode->tanggal_tutup) }}</strong></p>
                @if (!$periode->pembagian_ditetapkan_at)
                    @include('app.partials.pembagian.langkah', ['diTab' => false])
                @elseif (auth()->user()->can('pembagian.view'))
                    <a href="{{ route('zakat_fitrah.pembagian.index', ['periode' => SecurityHelper::encode($periode->id, false)]) }}" class="btn btn-primary btn-lg mt-2">Lihat Hasil Pembagian</a>
                @endif
            </div>
        </div>
        <div class="row g-3">
            @foreach ([
                ['Masjid sudah melapor', $hasil['masjid']->where('laporan', '>', 0)->count() . ' dari ' . $hasil['masjid']->count()],
                ['Total zakat diterima', FunctionHelper::moneyFormatter($hasil['total'])],
                ['Jumlah penerima', FunctionHelper::numberFormatter($hasil['asnaf']->sum('jumlah')) . ' orang'],
            ] as [$label, $nilai])
                <div class="col-md-4">
                    <div class="card h-100">
                        <div class="card-body p-3">
                            <div class="text-muted">{{ $label }}</div>
                            <div class="fw-semibold fs-4">{{ $nilai }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-app-layout>
