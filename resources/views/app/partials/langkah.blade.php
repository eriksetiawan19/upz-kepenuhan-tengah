{{--
    Daftar langkah kerja bernomor, satu langkah satu tombol besar. Dipakai dashboard masjid, dashboard pengurus, dan tab Asnaf.
    $langkah → [['judul', 'selesai' => bool, 'keterangan', 'tombol' => teks|null, 'url' => null = <button>, 'id' => id tombol, 'nonaktif' => bool], ...]
--}}
@foreach (array_values($langkah) as $i => $item)
    @php $kelas = 'btn btn-lg tugas-tombol ' . ($item['selesai'] ? 'btn-light' : 'btn-primary'); @endphp
    <div @class(['d-flex flex-wrap align-items-center gap-3 py-3', 'border-top' => $i])>
        <span class="app-avatar app-soft-{{ $item['selesai'] ? 'success' : 'warning' }} fw-bold fs-5" aria-hidden="true">@if ($item['selesai'])<i class="ph-bold ph-check"></i>@else{{ $i + 1 }}@endif</span>
        <div class="tugas-isi">
            <div class="fw-semibold fs-5">{{ $item['judul'] }}</div>
            <div class="text-muted">{{ $item['keterangan'] }}</div>
        </div>
        @if (!empty($item['tombol']))
            @isset($item['url'])
                <a href="{{ $item['url'] }}" class="{{ $kelas }}">{{ $item['tombol'] }}</a>
            @else
                <button type="button" id="{{ $item['id'] }}" class="{{ $kelas }}" @disabled($item['nonaktif'] ?? false)>{{ $item['tombol'] }}</button>
            @endisset
        @endif
    </div>
@endforeach
