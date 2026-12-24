<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $cari = addcslashes($request->string('cari')->toString(), '%_\\');

        return view('admin.users', [
            'users' => User::when($cari !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$cari}%")->orWhere('email', 'like', "%{$cari}%")->orWhere('nim', 'like', "%{$cari}%")))
                ->orderBy('name')->paginate(15)->withQueryString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->simpan($request, new User);

        return back()->with('status', 'Akun ditambahkan.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user()) && $request->input('role') !== User::ROLE_ADMIN) {
            return back()->with('error', 'Kamu tidak bisa menurunkan role akunmu sendiri.');
        }
        $this->simpan($request, $user);

        return back()->with('status', 'Akun diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user()) || $user->items()->exists() || $user->claims()->exists()) {
            return back()->with('error', 'Akun sendiri atau akun yang punya riwayat laporan/klaim tidak bisa dihapus.');
        }
        $user->delete();

        return back()->with('status', 'Akun dihapus.');
    }

    private function simpan(Request $request, User $user): void
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'nim' => ['required_if:role,mahasiswa', 'nullable', 'string', 'max:20', Rule::unique('users')->ignore($user->id)],
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($user->id)],
            'role' => ['required', Rule::in([User::ROLE_MAHASISWA, User::ROLE_ADMIN])],
            'password' => [$user->exists ? 'nullable' : 'required', 'string', 'min:8'],
        ]);

        $user->fill(collect($data)->only(['name', 'nim', 'email'])->all());
        $user->role = $data['role'];
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        $user->save();
    }
}
