<?php

namespace App\Http\Controllers;

use App\Http\Requests\InviteMemberRequest;
use App\Http\Requests\StoreWalletRequest;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\User;
use App\Models\Wallet;
use App\Services\WalletPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class WalletController extends Controller
{
    /**
     * Default categories seeded automatically for every newly created wallet.
     *
     * @var list<array{name: string, type: string, icon: string}>
     */
    private const DEFAULT_CATEGORIES = [
        ['name' => 'Gaji & Pendapatan', 'type' => 'income', 'icon' => 'salary'],
        ['name' => 'Setoran Anggota', 'type' => 'income', 'icon' => 'gift'],
        ['name' => 'Makanan & Minuman', 'type' => 'expense', 'icon' => 'food'],
        ['name' => 'Transportasi', 'type' => 'expense', 'icon' => 'transport'],
        ['name' => 'Tagihan & Utilitas', 'type' => 'expense', 'icon' => 'bills'],
        ['name' => 'Belanja Kebutuhan', 'type' => 'expense', 'icon' => 'shopping'],
        ['name' => 'Hiburan', 'type' => 'expense', 'icon' => 'entertainment'],
    ];

    public function index(Request $request): View
    {
        $user = $request->user();

        $wallets = $user->wallets()
            ->withCount(['users', 'transactions'])
            ->orderBy('wallets.name')
            ->get();

        $currencyTotals = $wallets
            ->groupBy('currency')
            ->map(fn ($group, $currency) => [
                'currency' => $currency,
                'total' => $group->sum(fn (Wallet $w) => (float) $w->balance),
                'formatted' => Wallet::formatCurrency($group->sum(fn (Wallet $w) => (float) $w->balance), $currency),
                'count' => $group->count(),
            ])
            ->values();

        $ownerWallets = $wallets->filter(fn (Wallet $w) => $w->pivot?->role === 'owner')->values();

        return view('wallets.index', [
            'wallets' => $wallets,
            'currencyTotals' => $currencyTotals,
            'ownerWallets' => $ownerWallets,
        ]);
    }

    public function store(StoreWalletRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $wallet = DB::transaction(function () use ($user, $data) {
            $wallet = Wallet::create([
                'name' => trim($data['name']),
                'currency' => strtoupper($data['currency']),
                'balance' => 0,
                'description' => isset($data['description']) && trim((string) $data['description']) !== ''
                    ? trim((string) $data['description'])
                    : null,
            ]);

            $wallet->users()->attach($user->id, ['role' => 'owner']);

            foreach (self::DEFAULT_CATEGORIES as $cat) {
                Category::create([
                    'wallet_id' => $wallet->id,
                    'name' => $cat['name'],
                    'type' => $cat['type'],
                    'icon' => $cat['icon'],
                ]);
            }

            ActivityLog::create([
                'wallet_id' => $wallet->id,
                'user_id' => $user->id,
                'action' => 'wallet.created',
                'description' => "{$user->name} membuat dompet kolaboratif \"{$wallet->name}\" ({$wallet->currency}).",
            ]);

            return $wallet;
        });

        return redirect()
            ->route('wallets.show', $wallet)
            ->with('status', "Dompet \"{$wallet->name}\" berhasil dibuat.");
    }

    public function show(Request $request, Wallet $wallet, WalletPresenter $presenter): View
    {
        Gate::authorize('view', $wallet);

        $user = $request->user();
        $userRole = $wallet->roleFor($user);
        $isOwner = $userRole === 'owner';

        $requestedMonth = $request->input('month');
        $activeMonth = is_string($requestedMonth) && preg_match('/^\d{4}-\d{2}$/', $requestedMonth)
            ? $requestedMonth
            : now()->format('Y-m');

        $wallet->load([
            'users' => fn ($query) => $query->orderByPivot('role')->orderBy('name'),
            'categories' => fn ($query) => $query->orderBy('type')->orderBy('name'),
        ]);

        $transactions = $wallet->transactions()
            ->with(['category', 'user', 'relatedWallet'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        $budgetLimits = $wallet->budgetLimits()
            ->with('category')
            ->where('month', $activeMonth)
            ->orderBy('id')
            ->get();

        $summary = $presenter->summary($wallet);

        $activityLogs = $isOwner
            ? $wallet->activityLogs()->with('user')->orderByDesc('created_at')->orderByDesc('id')->limit(40)->get()
            : collect();

        $expenseBreakdown = collect();
        if ($isOwner) {
            $year = (int) substr($activeMonth, 0, 4);
            $mon = (int) substr($activeMonth, 5, 2);

            $expenseBreakdown = $wallet->transactions()
                ->with('category')
                ->where('type', 'expense')
                ->whereYear('transaction_date', $year)
                ->whereMonth('transaction_date', $mon)
                ->get()
                ->groupBy('category_id')
                ->map(function ($rows) use ($wallet) {
                    $total = round($rows->sum(fn ($r) => (float) $r->amount), 2);
                    $first = $rows->first();

                    return [
                        'category' => $first?->category?->name ?? 'Tanpa Kategori',
                        'total' => $total,
                        'formatted' => $wallet->formatAmount($total),
                        'count' => $rows->count(),
                    ];
                })
                ->sortByDesc('total')
                ->values();
        }

        $transferDestinations = $isOwner
            ? $user->wallets()
                ->where('wallets.id', '!=', $wallet->id)
                ->where('wallets.currency', $wallet->currency)
                ->orderBy('wallets.name')
                ->get()
            : collect();

        return view('wallets.show', [
            'wallet' => $wallet,
            'userRole' => $userRole,
            'isOwner' => $isOwner,
            'activeMonth' => $activeMonth,
            'transactions' => $transactions,
            'serializedTransactions' => $transactions->map(fn ($tx) => $presenter->transaction($tx, $wallet, $user))->values(),
            'budgetLimits' => $budgetLimits,
            'serializedBudgets' => $budgetLimits->map(fn ($limit) => $presenter->budgetLimit($limit, $wallet))->values(),
            'summary' => $summary,
            'activityLogs' => $activityLogs,
            'expenseBreakdown' => $expenseBreakdown,
            'transferDestinations' => $transferDestinations,
        ]);
    }

    public function update(Request $request, Wallet $wallet): RedirectResponse
    {
        Gate::authorize('update', $wallet);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $wallet->update([
            'name' => trim($validated['name']),
            'description' => isset($validated['description']) && trim((string) $validated['description']) !== ''
                ? trim((string) $validated['description'])
                : null,
        ]);

        ActivityLog::create([
            'wallet_id' => $wallet->id,
            'user_id' => $request->user()->id,
            'action' => 'wallet.updated',
            'description' => "{$request->user()->name} memperbarui informasi dompet \"{$wallet->name}\".",
        ]);

        return redirect()
            ->route('wallets.show', $wallet)
            ->with('status', 'Informasi dompet berhasil diperbarui.');
    }

    public function destroy(Request $request, Wallet $wallet): RedirectResponse
    {
        Gate::authorize('delete', $wallet);

        $walletName = $wallet->name;
        $wallet->delete();

        return redirect()
            ->route('wallets.index')
            ->with('status', "Dompet \"{$walletName}\" berhasil dihapus.");
    }

    public function inviteMember(InviteMemberRequest $request, Wallet $wallet): RedirectResponse
    {
        $validated = $request->validated();
        $invitedUser = User::where('email', $validated['email'])->firstOrFail();

        if ($wallet->users()->where('users.id', $invitedUser->id)->exists()) {
            return back()->withErrors([
                'email' => "{$invitedUser->name} sudah menjadi anggota dompet ini.",
            ]);
        }

        $role = $validated['role'] ?? 'member';

        DB::transaction(function () use ($wallet, $invitedUser, $role, $request) {
            $wallet->users()->attach($invitedUser->id, ['role' => $role]);

            ActivityLog::create([
                'wallet_id' => $wallet->id,
                'user_id' => $request->user()->id,
                'action' => 'member.invited',
                'description' => "{$request->user()->name} mengundang {$invitedUser->name} ({$invitedUser->email}) sebagai {$role}.",
            ]);
        });

        return back()->with('status', "{$invitedUser->name} berhasil ditambahkan sebagai {$role}.");
    }

    public function removeMember(Request $request, Wallet $wallet, User $member): RedirectResponse
    {
        Gate::authorize('manageMembers', $wallet);

        $targetRole = $wallet->roleFor($member);
        if ($targetRole === null) {
            return back()->withErrors(['member' => 'Pengguna tersebut bukan anggota dompet ini.']);
        }

        if ($targetRole === 'owner' && $wallet->owners()->count() <= 1) {
            return back()->withErrors(['member' => 'Dompet harus memiliki minimal satu Owner aktif.']);
        }

        DB::transaction(function () use ($wallet, $member, $request) {
            $wallet->users()->detach($member->id);

            ActivityLog::create([
                'wallet_id' => $wallet->id,
                'user_id' => $request->user()->id,
                'action' => 'member.removed',
                'description' => "{$request->user()->name} mengeluarkan {$member->name} dari dompet.",
            ]);
        });

        if ((int) $member->id === (int) $request->user()->id) {
            return redirect()->route('wallets.index')
                ->with('status', 'Anda telah keluar dari dompet.');
        }

        return back()->with('status', "{$member->name} telah dikeluarkan dari dompet.");
    }
}
