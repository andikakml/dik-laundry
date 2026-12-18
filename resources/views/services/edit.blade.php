<x-layouts.app title="Edit Layanan" subtitle="Ubah nama, harga, atau tahapan proses {{ $service->name }}">
    <form method="POST" action="{{ route('services.update', $service) }}">
        @csrf
        @method('PUT')
        @include('services._form', ['submitLabel' => 'Simpan Perubahan'])
    </form>
</x-layouts.app>
