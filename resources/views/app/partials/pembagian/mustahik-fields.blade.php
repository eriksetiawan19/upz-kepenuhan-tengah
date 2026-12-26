{{-- Isian jumlah orang per asnaf, dipakai pengurus (di modal) dan petugas masjid. $asnaf = hasil PembagianService, $jumlah = [id asnaf => jumlah] atau null. --}}
<div class="row gx-3">
    @foreach ($asnaf->values() as $i => $baris)
        <div class="col-6">
            <input type="hidden" name="mustahik[{{ $i }}][asnaf_id]" value="{{ SecurityHelper::encode($baris['id'], false) }}">
            <x-form-input-number name="mustahik[{{ $i }}][jumlah]" :label="$baris['name']" :value="($jumlah[$baris['id']] ?? 0) ?: null" append="orang" placeholder="0" />
        </div>
    @endforeach
</div>
