@extends('layouts.admin')

@section('title', 'Akun Operator')

@section('content')
    <div>
        <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-[#141619]">Akun Operator</h1>
        <p class="text-xs sm:text-sm text-[#575B64] mt-0.5">Kelola nama, alamat email login, dan kata sandi akun admin Sat Set Print.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 items-start">
        <form action="{{ route('admin.account.profile') }}" method="POST" class="bg-white border border-[#E3E1DA] rounded-xl p-4 sm:p-5 space-y-4 text-xs">
            @csrf
            <h2 class="text-sm font-bold text-[#141619] border-b border-[#EFECE5] pb-2.5">Profil Masuk</h2>

            <div>
                <label for="account-name" class="block font-semibold text-[#141619] mb-1.5">Nama Operator</label>
                <input id="account-name" type="text" name="name" value="{{ old('name', $user->name) }}" required
                       class="w-full min-h-[42px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
            </div>

            <div>
                <label for="account-email" class="block font-semibold text-[#141619] mb-1.5">Email Login</label>
                <input id="account-email" type="email" name="email" value="{{ old('email', $user->email) }}" required
                       class="w-full min-h-[42px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
            </div>

            <button type="submit" class="w-full sm:w-auto min-h-[42px] px-5 py-2 rounded-lg bg-[#141619] hover:bg-[#272A30] text-white font-semibold cursor-pointer transition">
                Simpan Profil
            </button>
        </form>

        <form action="{{ route('admin.account.password') }}" method="POST" class="bg-white border border-[#E3E1DA] rounded-xl p-4 sm:p-5 space-y-4 text-xs">
            @csrf
            <h2 class="text-sm font-bold text-[#141619] border-b border-[#EFECE5] pb-2.5">Ubah Kata Sandi</h2>

            <div>
                <label for="current_password" class="block font-semibold text-[#141619] mb-1.5">Kata Sandi Saat Ini</label>
                <input id="current_password" type="password" name="current_password" required autocomplete="current-password"
                       class="w-full min-h-[42px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
            </div>

            <div>
                <label for="new_password" class="block font-semibold text-[#141619] mb-1.5">Kata Sandi Baru (min. 8 karakter)</label>
                <input id="new_password" type="password" name="password" required minlength="8" autocomplete="new-password"
                       class="w-full min-h-[42px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
            </div>

            <div>
                <label for="password_confirmation" class="block font-semibold text-[#141619] mb-1.5">Ulangi Kata Sandi Baru</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"
                       class="w-full min-h-[42px] px-3 py-2 rounded-lg bg-[#F8F7F3] border border-[#DBD8CE] text-[#141619] focus:bg-white focus:outline-none focus:border-[#141619]">
            </div>

            <button type="submit" class="w-full sm:w-auto min-h-[42px] px-5 py-2 rounded-lg bg-[#141619] hover:bg-[#272A30] text-white font-semibold cursor-pointer transition">
                Perbarui Kata Sandi
            </button>
        </form>
    </div>
@endsection
