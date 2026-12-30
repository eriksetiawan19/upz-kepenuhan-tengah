{{--
    Kartu per periode, dipakai pengurus (/u/periode) dan petugas masjid (/m/periode). Klik kartu = buka halaman periodenya.
    Dari PeriodeService::cards(): $daftarPeriode. $module dari controller membedakan pengurus dan masjid.
--}}
@use('App\Models\Periode')
@php
    $pengurus = $module !== 'masjid';
    // Tab pertama yang boleh dibuka; null = kartu tidak bisa diklik.
    $tujuan = $pengurus ? collect(['pelaporan', 'pembagian'])->first(fn($nama) => auth()->user()->can("$nama.view")) : 'pelaporan';
    $canEdit = $pengurus && auth()->user()->can('periode.edit');
    $canDelete = $pengurus && auth()->user()->can('periode.delete');
@endphp
<div class="row g-3">
    @forelse ($daftarPeriode as $periode)
        @php
            $angka = [
                'Laporan' => $periode->pelaporan_count,
                ($pengurus ? 'Perlu diperiksa' : 'Sedang diperiksa') => $periode->menunggu_count,
                'Diterima UPZ' => $periode->terverifikasi_count,
            ];
            $bisaHapus = $canDelete && $periode->status === Periode::STATUS_UPCOMING;
        @endphp
        <div class="col-md-6 col-xxl-4">
            <div class="card h-100 position-relative periode-card">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between gap-2 mb-3">
                        <div>
                            <h2 class="h5 mb-1">
                                {{ $periode->name }}
                            </h2>
                            <div class="text-muted small">{{ FunctionHelper::dateFormatter($periode->tanggal_buka) }} – {{ FunctionHelper::dateFormatter($periode->tanggal_tutup) }}</div>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            @include('app.partials.periode.status')
                            @if ($canEdit || $bisaHapus)
                                <div class="dropdown periode-card-action">
                                    <button type="button" class="btn btn-icon btn-sm btn-light" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Aksi {{ $periode->name }}"><i class="ph ph-dots-three-vertical"></i></button>
                                    <div class="dropdown-menu dropdown-menu-end">
                                        @php $dataId = 'data-id="' . SecurityHelper::encode($periode->id) . '"'; @endphp
                                        @if ($canEdit)
                                            {!! FunctionHelper::renderDropdownMenuItem('edit-data', attr: $dataId) !!}
                                        @endif
                                        @if ($bisaHapus)
                                            {!! FunctionHelper::renderDropdownMenuItem('delete-data', attr: $dataId) !!}
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        @foreach ($angka as $label => $nilai)
                            <div class="col-4">
                                <div class="fw-semibold fs-5">{{ FunctionHelper::numberFormatter($nilai) }}</div>
                                <div class="text-muted small">{{ $label }}</div>
                            </div>
                        @endforeach
                    </div>
                    <div class="small mb-2">
                        <i class="ph-duotone ph-chart-pie-slice"></i>
                        Pembagian asnaf {{ $periode->pembagian_ditetapkan_at ? 'sudah' : 'belum' }} ditetapkan
                    </div>
                    <details class="ketentuan-detail periode-card-action">
                        <summary><i class="ph ph-caret-down"></i>Harga &amp; ketentuan ({{ FunctionHelper::numberFormatter($periode->takaran_beras) }} kg/jiwa)</summary>
                        <div class="ketentuan-list">
                            @foreach ($periode->ketentuan as $ketentuan)
                                <div class="ketentuan-list-item">
                                    <div class="ketentuan-list-info">
                                        <div class="fw-semibold">{{ $ketentuan->name }}</div>
                                        @if ($ketentuan->description)
                                            <div class="text-muted small">{{ $ketentuan->description }}</div>
                                        @endif
                                    </div>
                                    <div class="ketentuan-list-price">
                                        <div class="fw-semibold">{{ FunctionHelper::moneyFormatter($periode->pricePerPerson($ketentuan)) }}/jiwa</div>
                                        <div class="text-muted small">{{ FunctionHelper::moneyFormatter($ketentuan->harga_per_kg) }}/kg</div>
                                    </div>
                                </div>
                            @endforeach
                            <div class="ketentuan-list-item">
                                <div class="ketentuan-list-info fw-semibold">Padi</div>
                                <div class="ketentuan-list-price fw-semibold">{{ $periode->harga_padi ? FunctionHelper::moneyFormatter($periode->harga_padi) . '/gantang' : 'Belum diisi' }}</div>
                            </div>
                        </div>
                    </details>
                    @if ($tujuan)
                        <a href="{{ route("$module.$tujuan.index", ['periode' => SecurityHelper::encode($periode->id, false)]) }}" class="btn {{ $periode->status === Periode::STATUS_OPEN ? 'btn-primary' : 'btn-light' }} w-100 mt-3 stretched-link">Buka {{ $periode->name }}<i class="ph ph-arrow-right"></i></a>
                    @endif
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="alert app-soft-warning mb-0">{{ $pengurus ? 'Belum ada periode.' : 'Belum ada periode yang dibuka.' }}</div>
        </div>
    @endforelse
</div>
