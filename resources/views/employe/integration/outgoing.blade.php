@extends('layouts.master')
@section('title', 'Permintaan Stok Keluar')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div><h4 class="mb-1">Permintaan Stok Keluar</h4><p class="text-muted mb-0">Pantau permintaan Accessories dan Item yang dikirim ke aplikasi partner, termasuk status persetujuan dan penerimaan.</p></div>
    <a href="{{ route('employe.integration.create') }}" class="btn btn-primary"><i class="bx bx-plus"></i> Buat Permintaan</a>
</div>
<div class="card"><div class="card-body">
    <div class="table-responsive"><table id="integrationTransfersTable" class="table table-striped table-hover align-middle w-100">
        <thead><tr><th>UUID</th><th>Referensi</th><th>Barang</th><th>Status</th><th>Tanggal</th><th>Aksi</th></tr></thead>
        <tbody>
        @foreach($transfers as $transfer)
            <tr>
                <td><small>{{ $transfer->transfer_uuid }}</small></td>
                <td>{{ $transfer->reference ?: '-' }}<small class="text-muted d-block">{{ $partners->get($transfer->provider_system)?->name ?? $transfer->provider_system }}</small></td>
                <td>@foreach($transfer->lines as $line)<div>{{ $line->name }} <span class="text-muted">({{ ucfirst($line->item_type) }} · {{ $line->quantity }}{{ $line->serial_number ? ' · '.$line->serial_number : '' }})</span></div>@endforeach</td>
                <td><span class="badge bg-{{ in_array($transfer->status, ['received']) ? 'success' : (in_array($transfer->status, ['rejected', 'cancelled']) ? 'danger' : 'warning') }}">{{ strtoupper(str_replace('_', ' ', $transfer->status)) }}</span></td>
                <td><span data-order="{{ $transfer->created_at->timestamp }}">{{ $transfer->created_at->format('d/m/Y H:i') }}</span></td>
                <td>
                    @if(data_get($transfer->metadata, 'sync_error') || data_get($transfer->metadata, 'status_sync_error'))
                    <form method="POST" action="{{ route('employe.integration.retry-sync', $transfer) }}">@csrf<button class="btn btn-sm btn-outline-primary">Sinkronkan Ulang</button></form>
                    @endif
                    @if($transfer->status === 'shipped')
                    <form method="POST" action="{{ route('employe.integration.receive', $transfer) }}">@csrf<button class="btn btn-sm btn-success" onclick="return confirm('Konfirmasi barang sudah diterima?')">Konfirmasi Terima</button></form>
                    @elseif($transfer->status === 'received' && !data_get($transfer->metadata, 'status_sync_error'))
                    <form method="POST" action="{{ route('employe.integration.return', $transfer) }}">@csrf<button class="btn btn-sm btn-outline-warning" onclick="return confirm('Ajukan retur ke {{ $partners->get($transfer->provider_system)?->name ?? $transfer->provider_system }}? Stok baru berubah setelah dikonfirmasi aplikasi tujuan.')">Ajukan Retur</button></form>
                    @elseif($transfer->status === 'return_requested')
                    <span class="text-warning">Menunggu konfirmasi retur aplikasi tujuan</span>
                    @elseif($transfer->status === 'return_accepted')
                    <span class="text-success">Retur dikonfirmasi kedua pihak</span>
                    @else <span class="text-muted">-</span> @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    
</div></div>

@push('js')
<script>
$(function () {
    var selector = '#integrationTransfersTable';
    if ($.fn.DataTable && !$.fn.DataTable.isDataTable(selector)) {
        $(selector).DataTable({
            pageLength: 10,
            lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
            order: [[4, 'desc']],
            autoWidth: false,
            language: {
                search: 'Cari:',
                lengthMenu: 'Tampilkan _MENU_ data',
                info: 'Menampilkan _START_–_END_ dari _TOTAL_ data',
                infoEmpty: 'Tidak ada data',
                zeroRecords: 'Data tidak ditemukan',
                emptyTable: 'Belum ada permintaan.',
                paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' }
            },
            columnDefs: [{ targets: 5, orderable: false, searchable: false }]
        });
    }
});
</script>
@endpush
@endsection
