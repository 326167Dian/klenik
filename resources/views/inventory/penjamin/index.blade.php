@extends('inventory.layouts.app')

@section('header', 'Penjamin & Harga')

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Penjamin (Umum, BPJS, Asuransi, Perusahaan)</h3>
        </div>
        <div class="card-body">
            <a class="btn btn-sm btn-primary mb-3" href="{{ route('inventory.penjamin.create') }}">
                <i class="fas fa-plus"></i> Tambah Penjamin
            </a>
            <table id="example1" class="table table-auto table-sm table-bordered table-striped w-100">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode</th>
                        <th>Nama Penjamin</th>
                        <th>Jenis</th>
                        <th>Aturan Harga</th>
                        <th class="text-end">Ditanggung</th>
                        <th class="text-end">Margin/Jenis</th>
                        <th class="text-end">Harga Khusus</th>
                        <th>Kontrak</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($penjamin as $i => $p)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td><b>{{ $p->kd_penjamin }}</b></td>
                            <td>{{ $p->nm_penjamin }}</td>
                            <td>{{ \App\Models\Penjamin::JENIS[$p->jenis] ?? $p->jenis }}</td>
                            <td class="small">
                                {{ \App\Models\Penjamin::DASAR[$p->dasar_harga] }}
                                {{ $p->margin_persen >= 0 ? '+' : '' }}{{ rtrim(rtrim(number_format($p->margin_persen, 2, ',', '.'), '0'), ',') }}%
                                @if ($p->pembulatan > 1)
                                    <br><span class="text-muted">bulat ke atas {{ number_format($p->pembulatan, 0, ',', '.') }}</span>
                                @endif
                            </td>
                            <td class="text-end">{{ rtrim(rtrim(number_format($p->ditanggung_persen, 2, ',', '.'), '0'), ',') }}%</td>
                            <td class="text-end">{{ $p->margin_count }}</td>
                            <td class="text-end">{{ $p->harga_khusus_count }}</td>
                            <td class="small">
                                {{ $p->no_kontrak ?: '-' }}
                                @if ($p->kontrak_sampai)
                                    <br><span class="{{ $p->kontrakHabis() ? 'text-danger fw-bold' : 'text-muted' }}">
                                        s/d {{ $p->kontrak_sampai->format('d-m-Y') }}{{ $p->kontrakHabis() ? ' (habis)' : '' }}
                                    </span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-{{ $p->aktif ? 'success' : 'secondary' }}">{{ $p->aktif ? 'Aktif' : 'Nonaktif' }}</span>
                            </td>
                            <td class="text-nowrap">
                                <a href="{{ route('inventory.penjamin.show', $p->id_penjamin) }}" class="btn btn-info btn-sm">
                                    <i class="feather icon-list"></i> Harga
                                </a>
                                <a href="{{ route('inventory.penjamin.edit', $p->id_penjamin) }}" class="btn btn-warning btn-sm">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                @if ($p->kd_penjamin !== 'UMUM')
                                    <form action="{{ route('inventory.penjamin.destroy', $p->id_penjamin) }}" method="POST" class="d-inline"
                                        onsubmit="return confirm('Hapus penjamin {{ $p->nm_penjamin }} beserta margin & harga khususnya?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm"><i class="fa fa-trash"></i> Hapus</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
