@extends('layouts.admin')

@section('title', $isEdit ? 'Edit Role' : 'Generate Role Baru')
@section('heading', $isEdit ? 'Edit Role: ' . $role->name : 'Generate Role Baru')
@section('subheading', 'Tentukan nama role dan pilih hak akses (permission) yang diizinkan untuk role ini.')

@php
    $selectedPermissions = old('permissions', $role->permissions ?? []);
@endphp

@section('content')
    <form method="POST"
          action="{{ $isEdit ? route('admin.roles.update', $role) : route('admin.roles.store') }}"
          class="space-y-6 max-w-4xl">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <section class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-6 space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama Role *</label>
                    <input type="text" name="name" value="{{ old('name', $role->name) }}" required
                           placeholder="mis. Panitia Tamu VIP"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sage-600 focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Slug (Otomatis jika kosong)</label>
                    <input type="text" name="slug" value="{{ old('slug', $role->slug) }}"
                           @readonly($role->is_system)
                           placeholder="panitia-tamu-vip"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sage-600 focus:outline-none {{ $role->is_system ? 'bg-slate-100 text-slate-500' : '' }}">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Deskripsi Role</label>
                <input type="text" name="description" value="{{ old('description', $role->description) }}"
                       placeholder="Contoh: Hanya boleh menambah tamu undangan dan membagikan link WhatsApp"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sage-600 focus:outline-none">
            </div>
        </section>

        <section class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100 mb-5">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Hak Akses (Permissions)</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Pilih kemampuan yang diberikan ke role ini.</p>
                </div>

                @if (! $role->isSuperAdmin())
                    <div class="flex flex-wrap gap-1.5">
                        <button type="button" onclick="applyPreset(['invitations.view','guests.view','guests.manage'])"
                                class="px-2.5 py-1.5 rounded-lg bg-sage-50 border border-sage-200 text-sage-800 text-xs font-medium cursor-pointer">
                            Preset: Khusus Tamu
                        </button>
                        <button type="button" onclick="applyPreset(['invitations.view','rsvps.view','rsvps.moderate','rsvps.export'])"
                                class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-700 text-xs font-medium cursor-pointer">
                            Preset: Moderator RSVP
                        </button>
                        <button type="button" onclick="toggleAllPermissions(true)"
                                class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-700 text-xs font-medium cursor-pointer">
                            Pilih Semua
                        </button>
                        <button type="button" onclick="toggleAllPermissions(false)"
                                class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-700 text-xs font-medium cursor-pointer">
                            Reset
                        </button>
                    </div>
                @endif
            </div>

            @if ($role->isSuperAdmin())
                <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">
                    Role <strong>Super Admin</strong> secara permanen memiliki seluruh hak akses sistem agar tidak terjadi lockout.
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach ($permissionGroups as $groupName => $permissions)
                        <div class="rounded-xl border border-slate-200 p-4 bg-slate-50/50 space-y-2.5">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-sage-700">{{ $groupName }}</h3>
                            @foreach ($permissions as $permission)
                                <label class="flex items-start gap-2.5 text-sm text-slate-700 cursor-pointer py-0.5">
                                    <input type="checkbox"
                                           name="permissions[]"
                                           value="{{ $permission->value }}"
                                           @checked(in_array($permission->value, $selectedPermissions, true))
                                           class="perm-checkbox mt-0.5 rounded border-slate-300 text-sage-600 focus:ring-sage-600">
                                    <span>
                                        <span class="font-medium block leading-snug">{{ $permission->label() }}</span>
                                        <span class="text-[11px] text-slate-400">{{ $permission->value }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <div class="sticky bottom-20 lg:bottom-4 z-20 bg-white/95 backdrop-blur border border-slate-200 rounded-2xl p-3.5 sm:p-4 shadow-lg flex items-center justify-between gap-3">
            <a href="{{ route('admin.roles.index') }}" class="text-xs sm:text-sm text-slate-600 hover:text-slate-900 font-medium">
                ← Kembali
            </a>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-sage-600 hover:bg-sage-700 text-white text-xs sm:text-sm font-semibold shadow-sm cursor-pointer">
                {{ $isEdit ? 'Simpan Perubahan Role' : 'Generate Role' }}
            </button>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    function applyPreset(values) {
        document.querySelectorAll('.perm-checkbox').forEach(cb => {
            cb.checked = values.includes(cb.value);
        });
    }

    function toggleAllPermissions(state) {
        document.querySelectorAll('.perm-checkbox').forEach(cb => {
            cb.checked = state;
        });
    }
</script>
@endpush
