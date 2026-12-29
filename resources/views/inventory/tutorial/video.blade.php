@extends('inventory.layouts.app')

@section('header', 'Video Tutorial')

@section('content')
    @unless ($tabelSiap)
        <div class="alert alert-warning">Tabel <b>tutorial_video</b> belum ada. Jalankan <code>php artisan migrate</code> dulu sebelum mengisi link.</div>
    @endunless
    @if ($errors->any())
        <div class="alert alert-danger">Belum ada yang disimpan. Perbaiki link yang ditandai merah, lalu simpan lagi.</div>
    @endif

    @foreach ($halaman as $kode => $h)
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0">{{ $h['judul'] }}
                    <small class="text-muted">({{ $video[$kode]->count() }} dari {{ count($h['tahap']) }} terisi)</small></h3>
                <a class="btn btn-sm btn-default" href="{{ route($h['route']) }}" target="_blank" rel="noopener">Lihat tutorial</a>
            </div>
            <div class="card-body">
                <p class="text-muted">Tempel link YouTube di tahap yang sesuai, lalu klik Simpan. Kosongkan kolomnya untuk menghapus video.</p>
                <form action="{{ route('inventory.tutorial.video.update', $kode) }}" method="POST">
                    @csrf
                    @method('PUT')
                    @foreach ($h['tahap'] as $tahap => $judulTahap)
                        @php($kolom = "link.$kode.$tahap")
                        <div class="row mb-3" id="video-{{ $kode }}-{{ $tahap }}" style="scroll-margin-top: 90px">
                            <label class="col-md-5 col-form-label" for="link-{{ $kode }}-{{ $tahap }}">{{ $loop->iteration }}. {{ $judulTahap }}</label>
                            <div class="col-md-7">
                                <input type="text" inputmode="url" maxlength="255" autocomplete="off"
                                    id="link-{{ $kode }}-{{ $tahap }}" name="link[{{ $kode }}][{{ $tahap }}]"
                                    class="form-control @error($kolom) is-invalid @enderror"
                                    value="{{ old($kolom, $video[$kode]->get($tahap)?->url) }}"
                                    placeholder="https://www.youtube.com/watch?v=...">
                                @error($kolom)
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    @endforeach
                    <button class="btn btn-primary" @disabled(! $tabelSiap)>Simpan link {{ $h['judul'] }}</button>
                </form>
            </div>
        </div>
    @endforeach
@endsection
