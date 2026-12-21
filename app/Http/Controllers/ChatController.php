<?php

namespace App\Http\Controllers;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Live chat. Signed-in buyers chat from the floating widget (layouts/chat-widget) with the store or, from a store page,
 * with that "Owner Resmi" (?toko=<owner id>). The super admin answers the store's chats in Admin > Live chat and can read
 * all of them; owners get the same page with only their own. Both sides poll the JSON endpoints with
 * ?after=<last message id> to pick up new messages.
 */
class ChatController extends Controller
{
    private const HISTORY = 100;

    public function messages(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_if($user->is_admin, 403);
        $after = max(0, (int) $request->query('after', 0));
        $owner = $this->owner($request);
        // An owner who is gone has no chat any more; never fall back to the store's messages.
        $conversation = $owner || ! $this->asksForOwner($request)
            ? ChatConversation::where('user_id', $user->id)->where('owner_id', $owner?->id)->oldest('id')->first()
            : null;
        $messages = $conversation ? $this->messagesAfter($conversation, $after) : collect();
        // The widget says seen=1 while it is open: everything the buyer can see is read.
        if ($conversation && $request->boolean('seen') && ($last = $conversation->messages()->max('id'))) {
            $conversation->forceFill(['buyer_read_id' => $last])->save();
        }

        $threads = $this->threads($user);

        return $this->json($messages, $threads->sum('unread'), false, [
            // after > 0 without a chat: the widget still shows messages of a chat the admin deleted, so it clears them.
            ...(! $conversation && $after > 0 ? ['cleared' => true] : []),
            // Buyers who also chat with owners get the list of their chats, to switch between them.
            ...($threads->contains(fn (array $thread): bool => $thread['toko'] > 0) ? ['threads' => $threads->all()] : []),
        ]);
    }

    /** ?toko=0 or no ?toko is the store itself, also from a super admin's store page (User::chatKey). */
    private function asksForOwner(Request $request): bool
    {
        return (int) $request->input('toko', 0) > 0;
    }

    private function owner(Request $request): ?User
    {
        return $this->asksForOwner($request) ? User::where('is_admin', true)->find((int) $request->input('toko')) : null;
    }

    /**
     * The buyer's chats, the store first: owner id (0 = the store), name, unread replies and whether they are online.
     *
     * @return Collection<int, array{toko: int, name: string, unread: int, online: bool}>
     */
    private function threads(User $buyer): Collection
    {
        $conversations = ChatConversation::with('owner')->where('user_id', $buyer->id)->latest('last_message_at')
            ->withCount(['messages as unread_count' => fn ($q) => $q->where('from_admin', true)->whereColumn('chat_messages.id', '>', 'chat_conversations.buyer_read_id')])->get();
        [$store, $owners] = $conversations->partition(fn (ChatConversation $chat): bool => $chat->owner_id === null || ! $chat->owner);

        return collect([['toko' => 0, 'name' => Setting::valueFor('store_name'), 'unread' => (int) $store->sum('unread_count'), 'online' => User::onlineChatAdmins()->isNotEmpty()]])
            ->concat($owners->whereNotNull('last_message_at')->map(fn (ChatConversation $chat): array => [
                'toko' => $chat->owner_id, 'name' => $chat->owner->storeName(), 'unread' => (int) $chat->unread_count, 'online' => $chat->owner->isOnline(),
            ]))->values();
    }

    public function send(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_if($user->is_admin, 403);
        $data = $this->validateBody($request);
        $owner = $this->owner($request);
        // Never let a message meant for an owner end up in the store's chat, or reach a store that was hidden.
        if ($this->asksForOwner($request) && ! $owner?->store_visible) {
            throw ValidationException::withMessages(['body' => 'Toko ini sedang tidak menerima chat.']);
        }
        $conversation = ChatConversation::between($user->id, $owner?->id);
        $message = $conversation->messages()->create(['body' => $data['body'], 'from_admin' => false]);
        $conversation->forceFill(['last_message_at' => $message->created_at, 'buyer_read_id' => $message->id])->save();

        return response()->json(['message' => $message->toChatArray(false)], 201);
    }

    public function adminIndex(Request $request): View
    {
        $admin = $request->user();
        // The super admin's own chats come first; the owners' chats sit behind a second tab, to read along.
        $others = $admin->is_super_admin && $request->query('tab') === 'owner';

        return view('admin.chat.index', [
            'others' => $others,
            'conversations' => ChatConversation::with(['user:id,name,email,whatsapp', 'owner', 'messages' => fn ($q) => $q->latest('id')->limit(1)])
                ->when($others, fn ($q) => $q->whereNotNull('owner_id')->where('owner_id', '!=', $admin->id), fn ($q) => $q->handledBy($admin))
                ->whereNotNull('last_message_at')->latest('last_message_at')->paginate(30)->withQueryString(),
        ]);
    }

    public function adminShow(Request $request, ChatConversation $conversation): View
    {
        abort_unless($conversation->isVisibleTo($request->user()), 403);
        $messages = $conversation->messages()->latest('id')->limit(self::HISTORY)->get()->reverse()->values();
        $this->markAdminRead($conversation, $request->user());

        return view('admin.chat.show', ['conversation' => $conversation->load('user', 'owner'), 'messages' => $messages]);
    }

    public function adminMessages(Request $request, ChatConversation $conversation): JsonResponse
    {
        abort_unless($conversation->isVisibleTo($request->user()), 403);
        $messages = $this->messagesAfter($conversation, max(0, (int) $request->query('after', 0)));
        $this->markAdminRead($conversation, $request->user());

        return $this->json($messages, 0, true);
    }

    public function adminReply(Request $request, ChatConversation $conversation): JsonResponse
    {
        abort_unless($conversation->isVisibleTo($request->user()), 403);
        $data = $this->validateBody($request);
        $message = $conversation->messages()->create(['body' => $data['body'], 'from_admin' => true, 'admin_id' => $request->user()->id]);
        $conversation->forceFill(['last_message_at' => $message->created_at] + ($conversation->isHandledBy($request->user()) ? ['admin_read_id' => $message->id] : []))->save();

        return response()->json(['message' => $message->toChatArray(true)], 201);
    }

    /** Super admin only, so an owner cannot erase what was agreed with a buyer. If the buyer writes again, a fresh conversation starts. */
    public function adminDestroy(ChatConversation $conversation): RedirectResponse
    {
        $name = $conversation->user?->name ?? 'pembeli';
        $conversation->delete();

        return redirect()->route('admin.chat')->with('success', 'Chat dengan '.$name.' dihapus.');
    }

    /** Number of conversations waiting for this admin, for the menu badge. */
    public function adminUnread(Request $request): JsonResponse
    {
        return response()->json(['count' => ChatConversation::handledBy($request->user())->unreadByAdmin()->count()])->header('Cache-Control', 'no-store');
    }

    /** @return array{body: string} */
    private function validateBody(Request $request): array
    {
        $request->merge(['body' => trim((string) $request->input('body'))]);

        return $request->validate(['body' => ['required', 'string', 'max:'.ChatMessage::MAX_LENGTH]], [
            'body.required' => 'Tulis pesan dulu.',
            'body.max' => 'Pesan maksimal '.ChatMessage::MAX_LENGTH.' karakter.',
        ]);
    }

    /**
     * First load (after=0): the latest HISTORY messages; afterwards only newer ones.
     *
     * @return Collection<int, ChatMessage>
     */
    private function messagesAfter(ChatConversation $conversation, int $after): Collection
    {
        $query = $conversation->messages()->where('id', '>', $after);

        return $after === 0
            ? $query->latest('id')->limit(self::HISTORY)->get()->reverse()->values()
            : $query->oldest('id')->limit(self::HISTORY)->get();
    }

    private function markAdminRead(ChatConversation $conversation, User $admin): void
    {
        if ($conversation->isHandledBy($admin) && ($last = $conversation->messages()->max('id'))) {
            $conversation->forceFill(['admin_read_id' => $last])->save();
        }
    }

    /** @param  Collection<int, ChatMessage>  $messages */
    private function json(Collection $messages, int $unread, bool $viewerIsAdmin, array $extra = []): JsonResponse
    {
        return response()->json([
            'messages' => $messages->map(fn (ChatMessage $message): array => $message->toChatArray($viewerIsAdmin))->values(),
            'unread' => $unread,
        ] + $extra)->header('Cache-Control', 'no-store');
    }
}
