<form action="{{ route('water.store', ['operation' => $operation, ...$filters]) }}" method="post" enctype="multipart/form-data">
    @csrf
    @include('prototype.water-fields', ['fields' => $fields])
    <button class="button">{{ $submit ?? 'Guardar' }}</button>
</form>
