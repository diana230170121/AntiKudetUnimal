@php($label = ['diproses' => 'Diproses', 'diterima' => 'Diterima (tayang)', 'ditolak' => 'Ditolak'][$status] ?? $status)
<span class="status status-{{ $status }}">{{ $label }}</span>
