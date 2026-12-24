<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Models\User;
use App\Models\UserConnection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** Platform admin: every account, when and from where it connected, and the switches to stop it. */
class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $users = User::query()
            ->where('is_admin', false)
            ->with(['shop', 'connections'])
            ->withMax('connections as seen_at', 'last_seen_at')
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.$search.'%')
                ->orWhere('email', 'like', '%'.$search.'%')
                ->orWhereHas('shop', fn ($s) => $s->where('name', 'like', '%'.$search.'%'))))
            ->orderByDesc('seen_at')->orderByDesc('id')
            ->paginate(30)->withQueryString();

        return view('admin.users', [
            'users' => $users,
            'search' => $search,
            'counts' => [
                'all' => User::query()->where('is_admin', false)->count(),
                'day' => UserConnection::query()->where('last_seen_at', '>=', now()->subDay())->distinct()->count('user_id'),
                'week' => UserConnection::query()->where('last_seen_at', '>=', now()->subDays(7))->distinct()->count('user_id'),
                'disabled' => User::query()->whereNotNull('disabled_at')->count(),
            ],
        ]);
    }

    public function show(User $user): View
    {
        return view('admin.user', ['account' => $user->load(['shop', 'connections'])]);
    }

    /** A cashier's permissions, set by the admin. */
    public function permissions(Request $request, User $user): RedirectResponse
    {
        abort_if($user->isOwner() || $user->is_admin, 403);
        $user->forceFill(['permissions' => Permission::fromForm((array) $request->input('permissions', []))])->save();

        return back()->with('status', __('Droits de :name enregistrés.', ['name' => $user->name]));
    }

    /** A new password for someone who lost theirs. Their devices are logged out. */
    public function password(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 403);
        $data = $request->validate(['password' => ['required', 'confirmed', Password::defaults()]]);

        $user->forceFill(['password' => $data['password']])->save();
        $this->endSessions($user);
        Log::info('Password reset by admin', ['user' => $user->id, 'by' => $request->user()->id]);

        return back()->with('status', __('Mot de passe changé. Donnez-le à :name en personne.', ['name' => $user->name]));
    }

    /** Stop one account, or give its access back. */
    public function access(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 403);
        $disabled = $request->validate(['disabled' => ['required', 'boolean']])['disabled'];

        $user->forceFill(['disabled_at' => $disabled ? now() : null])->save();
        if ($disabled) {
            $this->endSessions($user);
        }
        Log::info($disabled ? 'Account disabled' : 'Account enabled', ['user' => $user->id, 'by' => $request->user()->id]);

        return back()->with('status', $disabled ? __('Compte arrêté.') : __('Compte réactivé.'));
    }

    /** Log the account out of every device (it can log in again with its password). */
    public function logout(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 403);
        $this->endSessions($user);

        return back()->with('status', __('Déconnecté de tous les appareils.'));
    }

    private function endSessions(User $user): void
    {
        $user->forceFill(['remember_token' => Str::random(60)])->save();
        DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
    }
}
