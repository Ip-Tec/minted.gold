<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $searchQuery = $request->string('search')->trim()->toString();

        $users = User::query()
            ->when($searchQuery !== '', function ($query) use ($searchQuery) {
                $query->where(function ($q) use ($searchQuery) {
                    $q->where('name', 'like', "%{$searchQuery}%")
                        ->orWhere('email', 'like', "%{$searchQuery}%");
                });
            })
            ->latest()
            ->get();

        return Inertia::render('Admin/UserPage', [
            'users' => $users,
            'searchQuery' => $searchQuery,
        ]);
    }

    /**
     * Change a user's name, email or admin flag. An admin can't remove their
     * own admin rights, so the shop is never left without one.
     */
    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|max:191|unique:users,email,' . $user->id,
            'is_admin' => 'sometimes|boolean',
        ]);

        if (array_key_exists('is_admin', $validated)) {
            if ($user->is(Auth::user()) && ! $validated['is_admin']) {
                return back()->withErrors(['is_admin' => "You can't remove your own admin rights."]);
            }
            $user->is_admin = $validated['is_admin'];
            unset($validated['is_admin']);
        }

        $user->fill($validated)->save();

        return back()->with('success', 'User updated.');
    }
}
