@extends('layouts.admin')

@section('title', $isEdit ? 'Edit Akun' : 'Buat Akun Baru')
@section('heading', $isEdit ? 'Edit Akun: ' . $account->name : 'Buat Akun Admin / Panitia Baru')
@section('subheading', 'Tetapkan kredensial login, role hak akses, serta batasan undangan yang boleh diakses akun ini.')

@php
    $selectedInvitationIds = array_map('intval', (array) old('invitation_ids', $assignedIds));
    $restrictChecked = (bool) old('restrict_to_assigned_invitations', $account->restrict_to_assigned_invitations);
@endphp

@section('content')
    <form method="POST"
          action="{{ $isEdit ? route('admin.users.update', $account) : route('admin.users.store') }}"
          class="space-y-6 max-w-3xl">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <section class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-6 space-y-4">
            <h2 class="text-base font-semibold text-slate-900 pb-3 border-b border-slate-100">Informasi Akun</h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama Lengkap *</label>
                    <input type="text" name="name" value="{{ old('name', $account->name) }}" required
                           placeholder="Nama Panitia / Mempelai"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sage-600 focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Email Login *</label>
                    <input type="email" name="email" value="{{ old('email', $account->email) }}" required
                           placeholder="panitia@mikonku.com"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sage-600 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">
                        Password {{ $isEdit ? '(Kosongkan jika tidak diubah)' : '*' }}
                    </label>
                    <input type="password" name="password" {{ $isEdit ? '' : 'required' }} minlength="8"
                           placeholder="Minimal 8 karakter"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sage-600 focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">
                        Konfirmasi Password {{ $isEdit ? '' : '*' }}
                    </label>
                    <input type="password" name="password_confirmation" {{ $isEdit ? '' : 'required' }} minlength="8"
                           placeholder="Ulangi password"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sage-600 focus:outline-none">
                </div>
            </div>
        </section>

        <section class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-6 space-y-5">
            <h2 class="text-base font-semibold text-slate-900 pb-3 border-b border-slate-100">Role &amp; Cakupan Undangan</h2>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Pilih Role *</label>
                <select name="role_id" id="role-select" required
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sage-600 focus:outline-none">
                    <option value="" disabled @selected(! old('role_id', $account->role_id))>-- Pilih Role --</option>
                    @foreach ($roles as $role)
                        @php
                            $permLabels = $role->isSuperAdmin()
                                ? ['Semua Hak Akses (Full Control)']
                                : collect($role->permissions ?? [])
                                    ->map(fn ($p) => \App\Enums\Permission::tryFrom($p)?->label())
                                    ->filter()
                                    ->values()
                                    ->all();
                        @endphp
                        <option value="{{ $role->id }}"
                                data-super="{{ $role->isSuperAdmin() ? '1' : '0' }}"
                                data-permissions="{{ json_encode($permLabels) }}"
                                @selected((int) old('role_id', $account->role_id) === $role->id)>
                            {{ $role->name }} {{ $role->description ? '— ' . \Illuminate\Support\Str::limit($role->description, 60) : '' }}
                        </option>
                    @endforeach
                </select>
                <div id="role-permissions-preview" class="mt-2.5 flex flex-wrap gap-1.5"></div>
            </div>

            <div id="scope-wrapper" class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                <label class="flex items-start gap-2.5 text-sm text-slate-800 cursor-pointer">
                    <input type="checkbox" id="restrict-toggle" name="restrict_to_assigned_invitations" value="1"
                           @checked($restrictChecked)
                           onchange="toggleInvitationPicker()"
                           class="mt-0.5 rounded border-slate-300 text-sage-600 focus:ring-sage-600">
                    <span>
                        <strong class="block">Batasi akun ini hanya ke undangan tertentu</strong>
                        <span class="text-xs text-slate-500">Cocok jika membuat akun untuk pasangan/panitia tertentu agar tidak bisa melihat undangan klien lain.</span>
                    </span>
                </label>

                <div id="invitation-picker" class="{{ $restrictChecked ? '' : 'hidden' }} pt-2 border-t border-slate-200 space-y-2">
                    @forelse ($invitations as $inv)
                        <label class="flex items-center gap-2.5 text-sm text-slate-700 cursor-pointer">
                            <input type="checkbox" name="invitation_ids[]" value="{{ $inv->id }}"
                                   @checked(in_array($inv->id, $selectedInvitationIds, true))
                                   class="rounded border-slate-300 text-sage-600">
                            <span>{{ $inv->title }} <span class="text-xs text-slate-400">(/{{ $inv->slug }})</span></span>
                        </label>
                    @empty
                        <p class="text-xs text-slate-500">Belum ada undangan tersedia.</p>
                    @endforelse
                </div>
            </div>
        </section>

        <div class="sticky bottom-20 lg:bottom-4 z-20 bg-white/95 backdrop-blur border border-slate-200 rounded-2xl p-3.5 sm:p-4 shadow-lg flex items-center justify-between gap-3">
            <a href="{{ route('admin.users.index') }}" class="text-xs sm:text-sm text-slate-600 hover:text-slate-900 font-medium">
                ← Kembali
            </a>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-sage-600 hover:bg-sage-700 text-white text-xs sm:text-sm font-semibold shadow-sm cursor-pointer">
                {{ $isEdit ? 'Simpan Perubahan Akun' : 'Buat Akun' }}
            </button>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    function toggleInvitationPicker() {
        const checked = document.getElementById('restrict-toggle').checked;
        document.getElementById('invitation-picker').classList.toggle('hidden', !checked);
    }

    function syncRoleScopeVisibility() {
        const select = document.getElementById('role-select');
        const selected = select.options[select.selectedIndex];
        const isSuper = selected && selected.dataset.super === '1';
        document.getElementById('scope-wrapper').classList.toggle('hidden', isSuper);

        const preview = document.getElementById('role-permissions-preview');
        preview.innerHTML = '';
        if (selected && selected.dataset.permissions) {
            try {
                const perms = JSON.parse(selected.dataset.permissions);
                perms.forEach(label => {
                    const badge = document.createElement('span');
                    badge.className = 'px-2 py-0.5 rounded-lg bg-sage-50 border border-sage-200 text-sage-800 text-[11px] font-medium';
                    badge.textContent = label;
                    preview.appendChild(badge);
                });
            } catch (e) {}
        }
    }

    document.getElementById('role-select').addEventListener('change', syncRoleScopeVisibility);
    syncRoleScopeVisibility();
</script>
@endpush
