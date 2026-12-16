<?php
 
namespace App\Http\Controllers;
 
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
 
class UserController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
 
        $users = User::with('tenant:id,user_id,kode_penghuni')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', '%' . $search . '%')
                        ->orWhere('email', 'like', '%' . $search . '%')
                        ->orWhere('role', 'like', '%' . $search . '%')
                        ->orWhereHas('tenant', function ($t) use ($search) {
                            $t->where('kode_penghuni', 'like', '%' . $search . '%');
                        });
                });
            })
            ->orderBy('role')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();
 
        return inertia('Users/Index', [
            'users' => $users,
            'filters' => ['q' => $search],
        ]);
    }
 
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
        ]);
 
        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => 'admin',
            'is_active' => true,
        ]);
 
        return back()->with('success', 'Akun admin berhasil ditambahkan.');
    }
 
    // PATCH: aktif / nonaktif
    public function toggle(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }
 
        $user->update(['is_active' => ! $user->is_active]);
 
        return back()->with('success', 'Status akun diperbarui.');
    }
}
