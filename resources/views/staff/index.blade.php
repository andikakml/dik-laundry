<x-layouts.app title="Manajemen Staff" subtitle="Kelola akun admin dan staff operasional">
    <x-slot:headerActions>
        <a href="{{ route('staff.create') }}" class="btn-primary">
            <x-icon name="plus" class="w-4 h-4" />
            Tambah Staff
        </a>
    </x-slot:headerActions>

    <x-card>
        <form method="GET" action="{{ route('staff.index') }}" class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center">
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute left-3.5 top-3 w-4 h-4 text-slate-400" />
                <input type="text"
                       name="search"
                       value="{{ $search }}"
                       placeholder="Cari nama atau email..."
                       class="form-input pl-10">
            </div>

            <select name="role" class="form-select sm:w-44">
                <option value="">Semua Role</option>
                @foreach ($roles as $r)
                    <option value="{{ $r->value }}" {{ $role === $r->value ? 'selected' : '' }}>{{ $r->label() }}</option>
                @endforeach
            </select>

            <div class="flex items-center gap-2">
                <button type="submit" class="btn-dark py-2.5 px-4">Filter</button>
                @if ($search !== '' || $role !== '')
                    <a href="{{ route('staff.index') }}" class="btn-secondary py-2.5">Reset</a>
                @endif
            </div>
        </form>

        <div class="table-wrap">
            <table class="table-modern">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $member)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $member->isAdmin() ? 'bg-sky-50 text-sky-700 ring-sky-600/15' : 'bg-slate-100 text-slate-600 ring-slate-600/10' }} text-xs font-bold ring-1">
                                        {{ strtoupper(substr($member->name, 0, 2)) }}
                                    </div>
                                    <div>
                                        <span class="font-semibold text-slate-900">{{ $member->name }}</span>
                                        @if (auth()->id() === $member->id)
                                            <span class="ml-1.5 rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-500">Anda</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="text-slate-600">{{ $member->email }}</td>
                            <td>
                                <x-badge :variant="$member->isAdmin() ? 'sky' : 'slate'">
                                    {{ $member->role->label() }}
                                </x-badge>
                            </td>
                            <td>
                                <x-badge :variant="$member->is_active ? 'emerald' : 'rose'">
                                    {{ $member->is_active ? 'Aktif' : 'Nonaktif' }}
                                </x-badge>
                            </td>
                            <td class="text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('staff.edit', $member) }}" class="btn-secondary py-1.5 px-2.5">
                                        <x-icon name="pencil" class="w-3.5 h-3.5" />
                                        Edit
                                    </a>
                                    @if (auth()->id() !== $member->id)
                                        <form method="POST" action="{{ route('staff.toggle-active', $member) }}"
                                              data-confirm-title="{{ $member->is_active ? 'Nonaktifkan Akun?' : 'Aktifkan Akun?' }}"
                                              data-confirm-message="Apakah Anda yakin ingin {{ $member->is_active ? 'menonaktifkan' : 'mengaktifkan kembali' }} akun {{ $member->name }}?"
                                              data-confirm-button="{{ $member->is_active ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan' }}"
                                              data-confirm-variant="{{ $member->is_active ? 'rose' : 'emerald' }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    class="{{ $member->is_active ? 'btn-danger-outline' : 'inline-flex items-center rounded-xl border border-emerald-200 bg-white px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-50 cursor-pointer' }}">
                                                {{ $member->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center text-sm text-slate-500">
                                Tidak ada data akun ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="mt-5 border-t border-slate-100 pt-4">
                {{ $users->links() }}
            </div>
        @endif
    </x-card>
</x-layouts.app>
