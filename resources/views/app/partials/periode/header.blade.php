{{--
    Kepala halaman satu periode: nama, status, tanggal, dan tab Zakat | Asnaf. Tiap tab adalah halaman sendiri (?periode=).
    $tab     → 'pelaporan' atau 'pembagian'
    $periode → periode yang dibuka halamannya; $module dari controller membedakan pengurus dan masjid.
--}}
@php
    $tabs = collect(['pelaporan' => ['Zakat', 'ph-hand-coins'], 'pembagian' => ['Asnaf', 'ph-chart-pie-slice']])
        ->filter(fn($isi, $nama) => $module === 'masjid' || auth()->user()->can("$nama.view"));
@endphp
<div class="card mb-3">
    <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route("$module.periode.index") }}" class="btn btn-icon btn-light btn-sm" title="Semua periode" aria-label="Kembali ke semua periode"><i class="ph ph-arrow-left"></i></a>
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <h2 class="h5 mb-0">{{ $periode->name }}</h2>
                    @include('app.partials.periode.status')
                </div>
                <div class="text-muted small">{{ FunctionHelper::dateFormatter($periode->tanggal_buka) }} – {{ FunctionHelper::dateFormatter($periode->tanggal_tutup) }}</div>
            </div>
        </div>
        <ul class="nav nav-pills gap-1 periode-tab">
            @foreach ($tabs as $nama => [$label, $ikon])
                <li class="nav-item">
                    <a href="{{ route("$module.$nama.index", ['periode' => SecurityHelper::encode($periode->id, false)]) }}" @class(['nav-link d-flex align-items-center justify-content-center gap-2', 'active' => $nama === $tab]) @if ($nama === $tab) aria-current="page" @endif><i class="ph-duotone {{ $ikon }}"></i>{{ $label }}</a>
                </li>
            @endforeach
        </ul>
    </div>
</div>
