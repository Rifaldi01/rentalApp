@extends('layouts.master')
@section('title', 'Permintaan dari Aplikasi Lain')
@section('content')
<div class="mb-3"><h4 class="mb-1">Permintaan dari Aplikasi Lain</h4><p class="text-muted mb-0">Tinjau permintaan stok yang masuk dari partner integrasi.</p></div>
<div class="card"><div class="card-body"><div class="table-responsive"><table id="integrationTransfersTable" class="table table-striped table-hover align-middle w-100">
<thead><tr><th>Referensi</th><th>Barang</th><th>Catatan</th><th>Status</th><th>Tanggal</th><th>Aksi</th></tr></thead><tbody>
@foreach($transfers as $transfer)
<tr>
<td>{{ $transfer->reference ?: $transfer->transfer_uuid }}<small class="text-muted d-block">{{ $partners->get($transfer->requester_system)?->name ?? $transfer->requester_system }}</small></td>
<td>@foreach($transfer->lines as $line)<div>{{ $line->name }} <small class="text-muted">({{ ucfirst($line->item_type) }} · {{ $line->quantity }}{{ $line->serial_number ? ' · '.$line->serial_number : '' }})</small></div>@endforeach</td>
<td>{{ $transfer->notes ?: '-' }}</td>
<td><span class="badge bg-warning">{{ strtoupper(str_replace('_', ' ', $transfer->status)) }}</span></td>
<td><span data-order="{{ $transfer->created_at->timestamp }}">{{ $transfer->created_at->format('d/m/Y H:i') }}</span></td>
<td class="text-nowrap">
                    @if(data_get($transfer->metadata, 'sync_error') || data_get($transfer->metadata, 'status_sync_error'))
                    <form method="POST" action="{{ route('employe.integration.retry-sync', $transfer) }}">@csrf<button class="btn btn-sm btn-outline-primary">Sinkronkan Ulang</button></form>
                    @endif
@if($transfer->status === 'return_requested')
<form method="POST" action="{{ route('employe.integration.confirm-return', $transfer) }}">@csrf<button class="btn btn-sm btn-success" onclick="return confirm('Konfirmasi barang retur sudah diterima dan sesuai?')">Konfirmasi Retur</button></form>
@elseif($transfer->status === 'pending')
<form class="d-inline" method="POST" action="{{ route('employe.integration.approve', $transfer) }}">@csrf<button class="btn btn-sm btn-success">Setujui</button></form>
<form class="d-inline" method="POST" action="{{ route('employe.integration.reject', $transfer) }}">@csrf<input type="hidden" name="reason" value="Stok tidak dapat dipenuhi"><button class="btn btn-sm btn-outline-danger" onclick="return confirm('Tolak permintaan ini?')">Tolak</button></form>
@else <span class="text-muted">-</span> @endif
</td>
</tr>
@endforeach
</tbody></table></div></div></div>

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
                emptyTable: 'Belum ada permintaan masuk dari aplikasi lain.',
                paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' }
            },
            columnDefs: [{ targets: 5, orderable: false, searchable: false }]
        });
    }
});
</script>
@endpush
@endsection
