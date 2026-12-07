<?php

namespace App\Http\Controllers;

use App\Models\Investor;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $users = User::orderBy('created_at', 'desc')->paginate(10);
        
        return view('users.index', compact('users'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        User::ensureInvestorColumnExists();
        $investors = Schema::hasTable('investors')
            ? Investor::orderBy('name')->get(['id', 'name', 'email', 'status'])
            : collect();
        return view('users.create', compact('investors'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        User::ensureInvestorColumnExists();

        $rules = [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name'  => ['nullable', 'string', 'max:255'],
            'email'      => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'title'      => ['nullable', 'string', 'max:255'],
            'role'       => ['required', 'in:super_admin,admin,manager,operator,investor'],
            'password'   => ['required', 'string', 'min:8', 'confirmed'],
            'status'     => ['required', 'in:active,inactive'],
        ];
        if (Schema::hasTable('investors')) {
            $rules['investor_id'] = ['nullable', 'required_if:role,investor', 'exists:investors,id'];
        }

        $validated = $request->validate($rules, [
            'investor_id.required_if' => 'Silakan pilih Profil Investor untuk akun dengan role Investor.',
        ]);

        try {
            // Combine first and last name for the name field
            $lastName = trim((string) ($validated['last_name'] ?? ''));
            $validated['name'] = trim($validated['first_name'] . ($lastName !== '' ? ' ' . $lastName : ''));

            // Instantiate user dengan field yang ada di $fillable saja
            $userData = [
                'name'       => $validated['name'],
                'first_name' => $validated['first_name'],
                'last_name'  => $lastName,
                'email'      => $validated['email'],
                'title'      => $validated['title'] ?? null,
                'user_type'  => $validated['role'] === 'investor' ? 'investor' : 'admin',
            ];
            if (Schema::hasColumn('users', 'investor_id')) {
                $userData['investor_id'] = $validated['role'] === 'investor' ? ($validated['investor_id'] ?? null) : null;
            }

            $user = new User($userData);

            // Set field privileged secara eksplisit (tidak ada di $fillable)
            $user->password  = Hash::make($validated['password']);
            $user->is_active = ($validated['status'] === 'active');
            $user->status    = $validated['status'];
            $user->is_verified = true;
            $user->email_verified_at = Carbon::now();
            $user->save();

            // Set role via dedicated method (validasi internal)
            $user->assignRole($validated['role']);

            return redirect()->route('users.index')
                ->with('success', 'Pengguna "' . $user->name . '" berhasil dibuat.');
        } catch (\Exception $e) {
            Log::error('Failed creating user: ' . $e->getMessage(), ['exception' => $e]);
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal membuat pengguna: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user)
    {
        return view('users.show', compact('user'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $user)
    {
        User::ensureInvestorColumnExists();

        // If first_name and last_name are empty, split from name field
        if (empty($user->first_name) && empty($user->last_name) && !empty($user->name)) {
            $nameParts = explode(' ', $user->name, 2);
            $user->first_name = $nameParts[0] ?? '';
            $user->last_name = $nameParts[1] ?? '';
        }

        $investors = Schema::hasTable('investors')
            ? Investor::orderBy('name')->get(['id', 'name', 'email', 'status'])
            : collect();

        return view('users.edit', compact('user', 'investors'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, User $user)
    {
        User::ensureInvestorColumnExists();

        $rules = [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name'  => ['nullable', 'string', 'max:255'],
            'email'      => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'title'      => ['nullable', 'string', 'max:255'],
            'role'       => ['required', 'in:super_admin,admin,manager,operator,investor'],
            'status'     => ['required', 'in:active,inactive'],
        ];
        if (Schema::hasTable('investors')) {
            $rules['investor_id'] = ['nullable', 'required_if:role,investor', 'exists:investors,id'];
        }

        $validated = $request->validate($rules, [
            'investor_id.required_if' => 'Silakan pilih Profil Investor untuk akun dengan role Investor.',
        ]);

        try {
            // Combine first and last name for the name field
            $lastName = trim((string) ($validated['last_name'] ?? ''));
            $validated['name'] = trim($validated['first_name'] . ($lastName !== '' ? ' ' . $lastName : ''));

            // Update field yang ada di $fillable
            $userData = [
                'name'       => $validated['name'],
                'first_name' => $validated['first_name'],
                'last_name'  => $lastName,
                'email'      => $validated['email'],
                'title'      => $validated['title'] ?? null,
            ];
            if (Schema::hasColumn('users', 'investor_id')) {
                $userData['investor_id'] = $validated['role'] === 'investor' ? ($validated['investor_id'] ?? null) : null;
            }
            $user->update($userData);

            // Update field privileged secara eksplisit
            $user->is_active = ($validated['status'] === 'active');
            $user->status    = $validated['status'];
            $user->save();

            // Update role via dedicated method
            $user->assignRole($validated['role']);

            // If this is the current user, refresh user data in session
            if ($user->id === auth()->id()) {
                auth()->setUser($user->fresh());
            }

            return redirect()->route('users.index')
                ->with('success', 'Pengguna "' . $user->name . '" berhasil diperbarui.');
        } catch (\Exception $e) {
            Log::error('Failed updating user: ' . $e->getMessage(), ['exception' => $e]);
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal memperbarui pengguna: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user)
    {
        try {
            // Prevent deleting current user
            if ($user->id === auth()->id()) {
                return redirect()->route('users.index')
                    ->with('error', 'You cannot delete your own account.');
            }

            // Prevent deleting Administrator (protection)
            if ($user->role === 'super_admin') {
                return redirect()->route('users.index')
                    ->with('error', 'Administrator account cannot be deleted for security reasons.');
            }

            $userName = $user->name;
            $user->delete();

            return redirect()->route('users.index')
                ->with('success', 'User "' . $userName . '" has been deleted successfully.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Failed to delete user. Please try again.');
        }
    }

    /**
     * Show reset password form for specific user
     */
    public function showResetPasswordForm(User $user)
    {
        // Only Administrator can reset password
        if (!auth()->user()->isSuperAdmin()) {
            abort(403, 'Unauthorized action.');
        }

        return view('users.reset-password', compact('user'));
    }

    /**
     * Reset password for specific user (Administrator feature)
     */
    public function resetPassword(Request $request, User $user)
    {
        // Only Administrator can reset password
        if (!auth()->user()->isSuperAdmin()) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'new_password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        // Set password secara eksplisit (tidak ada di $fillable)
        $user->password = Hash::make($request->new_password);
        $user->save();

        // TODO: Send email notification to user (when email is configured)
        // Mail::to($user->email)->send(new PasswordResetByAdmin($user));

        return redirect()->route('users.show', $user)
            ->with('success', 'Password for user "' . $user->name . '" has been reset successfully.');
    }
}
