<x-layouts.app title="Tambah Layanan" subtitle="Tambahkan jenis layanan baru beserta tahapan pengerjaannya">
    <form method="POST" action="{{ route('services.store') }}">
        @csrf
        @include('services._form', ['submitLabel' => 'Simpan Layanan'])
    </form>
</x-layouts.app>
