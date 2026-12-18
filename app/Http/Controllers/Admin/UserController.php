<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Exceptions\QuizRuleViolation;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListingRequest;
use App\Http\Requests\UserRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class UserController extends Controller
{
    public function page(): View
    {
        return view('admin.users', ['roles' => UserRole::cases()]);
    }

    public function index(ListingRequest $request): JsonResponse
    {
        $page = User::query()
            ->select(['id', 'name', 'username', 'role', 'created_at'])
            ->when($request->searchPattern(), fn ($query, $pattern) => $query->where(
                fn ($match) => $match->whereLike('name', $pattern)->orWhereLike('username', $pattern),
            ))
            ->orderBy('name')
            ->paginate($request->length());

        return response()->json([
            'rows' => $page->getCollection()->map(fn (User $user): array => [
                'name' => $user->name,
                'username' => $user->username,
                'role' => $user->role->value,
                'role_label' => $user->role->label(),
                'joined' => $user->created_at?->translatedFormat('j M Y'),
                'is_self' => $user->is($request->user()),
            ]),
            'page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'total' => $page->total(),
        ]);
    }

    public function store(UserRequest $request): JsonResponse
    {
        $user = User::create($request->userData());
        $this->audit('user_created', $request, $user);

        return response()->json(['message' => "Akun {$user->username} siap dipakai."], 201);
    }

    public function update(UserRequest $request, User $user): JsonResponse
    {
        $changes = $request->userData();
        $isSelf = $user->is($request->user());

        if ($isSelf && $changes['role'] !== $user->role->value)
        {
            throw new QuizRuleViolation('Peran akunmu sendiri tidak bisa diubah. Minta admin lain melakukannya.');
        }

        $user->update($changes);
        $this->audit('user_updated', $request, $user, ['password_reset' => isset($changes['password'])]);

        if ($isSelf)
        {
            $request->user()->refresh();
        }

        return response()->json(['message' => "Akun {$user->username} disimpan."]);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($user->is($request->user()))
        {
            throw new QuizRuleViolation('Akunmu sendiri tidak bisa dihapus.');
        }

        $user->delete();
        $this->audit('user_deleted', $request, $user);

        return response()->json(['message' => "Akun {$user->username} dihapus. Soal dan room buatannya tetap ada."]);
    }

    /**
     * @param  array<string, bool>  $details
     */
    private function audit(string $event, Request $request, User $user, array $details = []): void
    {
        Log::channel('audit')->info($event, [
            'by' => $request->user()->username,
            'username' => $user->username,
            'role' => $user->role->value,
            ...$details,
        ]);
    }
}
