@props(['action', 'pesan' => 'Hapus data ini? Tindakan tidak dapat dibatalkan.', 'label' => 'Hapus'])

<form method="POST" action="{{ $action }}" class="inline" onsubmit="return confirm(@js($pesan))">
    @csrf
    @method('DELETE')
    <x-admin.button variant="danger" size="sm">{{ $label }}</x-admin.button>
</form>
