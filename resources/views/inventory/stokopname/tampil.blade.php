@extends('inventory.layouts.app')

@section('header', 'Stok Opname Bulanan')

@section('content')
    <input type="hidden" id="tgl_awal" value="{{ $tgl }}">
    <input type="hidden" id="jenisobat" value="{{ $jenisobat }}">
    <input type="hidden" id="id_lokasi" value="{{ optional($lokasi)->id_lokasi }}">

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Stok Opname Bulanan</h3>
        </div>
        <div class="card-body table-responsive">
            <div class="row">
                <div class="col-sm-6"><b>PETUGAS</b> : {{ Auth::guard('admin')->user()->nama_lengkap }}</div>
                <div class="col-sm-6"><b>TIME</b> : {{ now()->format('d M Y - H:i:s') }}</div>
            </div>

            <center>
                <strong>
                    STOK OPNAME RAK {{ $jenisobat }}
                    @if ($lokasi)
                        &mdash; LOKASI {{ $lokasi->kd_lokasi }} - {{ $lokasi->nm_lokasi }}
                    @else
                        &mdash; SEMUA LOKASI
                    @endif
                    <br>Tanggal : {{ $tgl }}
                </strong>
            </center>
            <hr>
            <div id="tabel_stokopname">Memuat...</div>

            <hr>
            <center><strong>REKAP STOK OPNAME</strong></center>
            <hr>
            <div id="tabel_stokopname_rekap">Memuat...</div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    $(function () {
        tabelStokopname();
        tabelStokopnameRekap();
    });

    function simpanStokOpname(param) {
        var stokFisik = $('#stok_fisik_' + param).val();
        var expDate = $('#exp_date_' + param).val();
        var jml = $('#jml_' + param).val();
        var idBarang = $('#pilih_' + param).data('id_barang');
        var kdBarang = $('#pilih_' + param).data('kd_barang');
        var hrgsatBarang = $('#pilih_' + param).data('hrgsat_barang');
        var tglAwal = $('#tgl_awal').val();
        var idLokasi = $('#id_lokasi').val();

        $.ajax({
            type: 'POST',
            url: "{{ route('inventory.stokopname.store') }}",
            data: {
                _token: "{{ csrf_token() }}",
                id_barang: idBarang,
                kd_barang: kdBarang,
                stok_fisik: stokFisik,
                exp_date: expDate,
                jml: jml,
                hrgsat_barang: hrgsatBarang,
                tgl_awal: tglAwal,
                id_lokasi: idLokasi
            },
            success: function () {
                tabelStokopname();
                tabelStokopnameRekap();
            }
        });
    }

    function hapusStokOpname(id) {
        if (!confirm('Hapus data stok opname ini?')) { return; }
        $.ajax({
            type: 'POST',
            url: "{{ url('inventory/stokopname') }}/" + id,
            data: {
                _token: "{{ csrf_token() }}",
                _method: 'DELETE'
            },
            success: function () {
                tabelStokopname();
                tabelStokopnameRekap();
            }
        });
    }

    function tabelStokopname() {
        var tglAwal = $('#tgl_awal').val();
        var jenisobat = $('#jenisobat').val();
        var idLokasi = $('#id_lokasi').val();

        $.ajax({
            url: "{{ route('inventory.stokopname.grid') }}?" + $.param({ tgl: tglAwal, jenisobat: jenisobat, id_lokasi: idLokasi }),
            type: 'GET',
            success: function (data) {
                $('#tabel_stokopname').html(data);
            }
        });
    }

    function tabelStokopnameRekap() {
        var tglAwal = $('#tgl_awal').val();
        var jenisobat = $('#jenisobat').val();
        var idLokasi = $('#id_lokasi').val();

        $.ajax({
            url: "{{ route('inventory.stokopname.rekap') }}?" + $.param({ tgl: tglAwal, jenisobat: jenisobat, id_lokasi: idLokasi }),
            type: 'GET',
            success: function (data) {
                $('#tabel_stokopname_rekap').html(data);
            }
        });
    }
</script>
@endpush
