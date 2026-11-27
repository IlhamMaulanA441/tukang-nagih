<?php

namespace App\Livewire\Admin;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Kelola akun')]
class UserManager extends Component
{
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $role = 'host';

    public ?int $resettingId = null;
    public string $newPassword = '';

    public function mount(): void
    {
        Gate::authorize('manage-users');
    }

    public function createUser(): void
    {
        Gate::authorize('manage-users');

        $this->validate([
            'name'     => ['required', 'string', 'max:100'],
            'email'    => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role'     => ['required', 'in:admin,host'],
        ], [
            'name.required'     => 'Nama wajib diisi.',
            'email.required'    => 'Email wajib diisi.',
            'email.email'       => 'Format email salah. Contoh: nama@email.com',
            'email.unique'      => 'Email ini sudah dipakai akun lain.',
            'password.required' => 'Password sementara wajib diisi.',
            'password.min'      => 'Password minimal 8 karakter.',
        ]);

        User::create([
            'name'      => $this->name,
            'email'     => $this->email,
            'password'  => $this->password,
            'role'      => $this->role,
            'is_active' => true,
        ]);

        $this->reset(['name', 'email', 'password']);
        $this->role = 'host';
        session()->flash('pesan', 'Akun dibuat. Kasih email dan password sementaranya ke orangnya.');
    }

    public function bukaReset(int $id): void
    {
        Gate::authorize('manage-users');

        $this->resettingId = $this->resettingId === $id ? null : $id;
        $this->newPassword = '';
        $this->resetErrorBag('newPassword');
    }

    public function resetPassword(): void
    {
        Gate::authorize('manage-users');

        $this->validate([
            'newPassword' => ['required', 'string', 'min:8'],
        ], [
            'newPassword.required' => 'Password baru wajib diisi.',
            'newPassword.min'      => 'Password baru minimal 8 karakter.',
        ]);

        $user = User::findOrFail($this->resettingId);
        $user->update(['password' => $this->newPassword]);

        $this->reset(['resettingId', 'newPassword']);
        session()->flash('pesan', "Password {$user->name} sudah diganti.");
    }

    public function toggleActive(int $id): void
    {
        Gate::authorize('manage-users');

        if ($id === auth()->id()) {
            session()->flash('pesan', 'Akun lu sendiri nggak bisa dinonaktifkan.');

            return;
        }

        $user = User::findOrFail($id);
        $user->update(['is_active' => ! $user->is_active]);

        session()->flash('pesan', $user->is_active
            ? "Akun {$user->name} aktif lagi."
            : "Akun {$user->name} dinonaktifkan. Histori patungannya tetap aman.");
    }

    public function render()
    {
        return view('livewire.admin.user-manager', [
            'users' => User::orderByDesc('is_active')->orderBy('name')->get(),
        ]);
    }
}
