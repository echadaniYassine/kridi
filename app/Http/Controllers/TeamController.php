<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** Owner only: cashiers, what they may do, and the activity log. */
class TeamController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('manage-team');

        $shop = $request->user()->shop;

        return view('team.index', [
            'members' => $shop->users()->orderByRaw('role = ? desc', [Role::Owner->value])->orderBy('name')->get(),
            // This month, per member: what they lent and what they collected
            'monthly' => Transaction::query()
                ->where('occurred_at', '>=', now()->startOfMonth())
                ->whereNotNull('created_by')
                ->selectRaw('created_by, type, SUM(amount) as total')
                ->groupBy('created_by', 'type')
                ->toBase()
                ->get()
                ->groupBy('created_by')
                ->map(fn ($rows) => $rows->pluck('total', 'type')),
            'log' => ActivityLog::query()->with('user')->latest('created_at')->latest('id')->limit(30)->get(),
        ]);
    }

    /** The owner creates the cashier's login and gives them the password in person. */
    public function storeMember(Request $request): RedirectResponse
    {
        Gate::authorize('manage-team');

        $data = $request->validateWithBag('member', [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $cashier = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'], // hashed by the model cast
            'locale' => $request->user()->locale,
        ]);
        $cashier->shop()->associate($request->user()->shop);
        $cashier->role = Role::Cashier;
        $cashier->save();

        return back()->with('status', __('Caissier ajouté. Donnez-lui son e-mail et son mot de passe.'));
    }

    /** The member's profile: name and login e-mail. */
    public function updateMember(Request $request, User $member): RedirectResponse
    {
        Gate::authorize('manage-team');
        abort_unless($member->shop_id === $request->user()->shop_id, 404);
        abort_if($member->isOwner(), 403);

        // one error bag per member, so a mistake shows under that member only
        $data = $request->validateWithBag('profile'.$member->id, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($member), Rule::notIn(array_filter([config('kridi.admin_email')]))],
        ]);
        $member->update($data);

        return back()->with('status', __('Profil de :name enregistré.', ['name' => $member->name]));
    }

    /** Switch a cashier off: they can't log in, but their past lines keep their name. */
    public function disableMember(Request $request, User $member): RedirectResponse
    {
        Gate::authorize('manage-team');
        abort_unless($member->shop_id === $request->user()->shop_id, 404);
        abort_if($member->isOwner(), 403);

        $member->forceFill(['disabled_at' => $member->isDisabled() ? null : now()])->save();

        return back()->with('status', $member->isDisabled() ? __('Accès retiré.') : __('Accès rétabli.'));
    }

    /** What this member may do: each one has their own switches. */
    public function updatePermissions(Request $request, User $member): RedirectResponse
    {
        Gate::authorize('manage-team');
        abort_unless($member->shop_id === $request->user()->shop_id, 404);
        abort_if($member->isOwner(), 403);

        $member->forceFill(['permissions' => Permission::fromForm((array) $request->input('permissions', []))])->save();

        return back()->with('status', __('Droits de :name enregistrés.', ['name' => $member->name]));
    }

    /** A cashier forgot the password: the owner sets a new one. Their open sessions are closed. */
    public function resetMemberPassword(Request $request, User $member): RedirectResponse
    {
        Gate::authorize('manage-team');
        abort_unless($member->shop_id === $request->user()->shop_id, 404);
        abort_if($member->isOwner(), 403);

        $data = $request->validateWithBag('password'.$member->id, [
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $member->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
        DB::table(config('session.table', 'sessions'))->where('user_id', $member->id)->delete();

        return back()->with('status', __('Mot de passe changé. Donnez-le à :name en personne.', ['name' => $member->name]));
    }
}
