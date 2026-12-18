@foreach ($lampiran as $l)
    @if (preg_match('/\.pdf$/i', $l->file_path))
        <a href="{{ $l->url }}" target="_blank">Lihat {{ $l->tipe_file }} (PDF)</a>
    @else
        <img src="{{ $l->url }}" alt="{{ $l->tipe_file }}" width="300">
    @endif
@endforeach
