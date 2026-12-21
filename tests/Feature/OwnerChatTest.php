<?php

namespace Tests\Feature;

use App\Models\ChatConversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** "Hubungi Owner": buyers chat with an owner, who answers in their own Admin > Live chat. */
class OwnerChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_buyer_chats_with_an_owner_apart_from_the_store_chat(): void
    {
        $owner = User::factory()->regularAdmin()->create(['name' => 'Baim', 'store_name' => 'Baim Store']);
        $buyer = User::factory()->buyer()->create(['name' => 'Budi', 'email' => 'budi@contoh.test']);
        $this->actingAs($buyer);
        $this->postJson('/chat/pesan', ['body' => 'Halo toko'])->assertCreated();
        $sent = $this->postJson('/chat/pesan', ['body' => 'Halo Baim', 'toko' => $owner->id])->assertCreated()->json('message.id');
        $this->postJson('/chat/pesan', ['body' => 'Masih ada?', 'toko' => $owner->id])->assertCreated();
        $this->assertSame(2, ChatConversation::count());
        $this->assertSame(['Halo toko'], array_column($this->getJson('/chat/pesan')->json('messages'), 'body'));
        $this->assertSame(['Halo Baim', 'Masih ada?'], array_column($this->getJson('/chat/pesan?toko='.$owner->id)->json('messages'), 'body'));
        $chat = ChatConversation::where('owner_id', $owner->id)->sole();

        // The owner sees and answers only their own chat, without the buyer's contact details or a delete button.
        $this->actingAs($owner);
        $this->getJson('/admin/chat-unread')->assertExactJson(['count' => 1]);
        $this->get('/')->assertSee('1 belum dibalas');
        $this->get('/admin/chat')->assertOk()->assertSee('Budi')->assertSee('Masih ada?')->assertDontSee('Halo toko')->assertDontSee('Hapus chat');
        $this->get('/admin/chat/'.$chat->id)->assertOk()->assertSee('Halo Baim')->assertDontSee('budi@contoh.test')->assertDontSee('Hapus chat');
        $this->getJson('/admin/chat-unread')->assertExactJson(['count' => 0]);
        $this->postJson('/admin/chat/'.$chat->id.'/pesan', ['body' => 'Masih kak'])->assertCreated();
        $this->delete('/admin/chat/'.$chat->id)->assertForbidden();

        // On any page the buyer sees which chat has the reply; reading it clears only that one.
        $this->actingAs($buyer);
        $poll = $this->getJson('/chat/pesan?seen=1')->assertOk();
        $this->assertSame(1, $poll->json('unread'));
        $this->assertSame([[0, 0], [$owner->id, 1]], array_map(fn (array $thread): array => [$thread['toko'], $thread['unread']], $poll->json('threads')));
        $this->assertSame(['Baim Store', true], [$poll->json('threads.1.name'), $poll->json('threads.1.online')]);
        $poll = $this->getJson('/chat/pesan?seen=1&after='.$sent.'&toko='.$owner->id);
        $this->assertSame([['Masih ada?', 'Masih kak'], 0], [array_column($poll->json('messages'), 'body'), $poll->json('unread')]);
    }

    public function test_owners_never_see_each_others_chats_and_the_super_admin_reads_along(): void
    {
        [$baim, $opal] = [User::factory()->regularAdmin()->create(['name' => 'Baim']), User::factory()->regularAdmin()->create(['name' => 'Opal'])];
        $buyer = User::factory()->buyer()->create(['name' => 'Budi']);
        $this->actingAs($buyer)->postJson('/chat/pesan', ['body' => 'Rahasia Baim', 'toko' => $baim->id])->assertCreated();
        $chat = ChatConversation::sole();

        $this->actingAs($opal);
        $this->get('/admin/chat')->assertOk()->assertDontSee('Budi');
        $this->get('/admin/chat/'.$chat->id)->assertForbidden();
        $this->getJson('/admin/chat/'.$chat->id.'/pesan')->assertForbidden();
        $this->postJson('/admin/chat/'.$chat->id.'/pesan', ['body' => 'x'])->assertForbidden();
        $this->getJson('/admin/chat-unread')->assertExactJson(['count' => 0]);

        // The super admin finds it behind the second tab; reading along does not mark it as read for the owner.
        $this->actingAs(User::factory()->create());
        $this->getJson('/admin/chat-unread')->assertExactJson(['count' => 0]);
        $this->get('/admin/chat')->assertOk()->assertDontSee('Budi');
        $this->get('/admin/chat?tab=owner')->assertOk()->assertSee('Budi')->assertSee('→ Baim');
        $this->get('/admin/chat/'.$chat->id)->assertOk()->assertSee('Rahasia Baim')->assertSee('Chat ke Baim');
        $this->postJson('/admin/chat/'.$chat->id.'/pesan', ['body' => 'Dibantu admin'])->assertCreated();
        $this->actingAs($baim)->getJson('/admin/chat-unread')->assertExactJson(['count' => 1]);

        // Another buyer talking to the same owner has their own chat.
        $this->actingAs(User::factory()->buyer()->create())->getJson('/chat/pesan?toko='.$baim->id)->assertExactJson(['messages' => [], 'unread' => 0]);
    }

    public function test_messages_never_reach_hidden_stores_or_accounts_that_are_no_owner(): void
    {
        $hidden = User::factory()->regularAdmin()->create(['store_visible' => false]);
        $this->actingAs($buyer = User::factory()->buyer()->create());
        foreach ([$hidden->id, $buyer->id, 999999] as $id) {
            $this->postJson('/chat/pesan', ['body' => 'Halo', 'toko' => $id])->assertUnprocessable()->assertJsonValidationErrors(['body' => 'Toko ini sedang tidak menerima chat.']);
        }
        $this->assertDatabaseCount('chat_messages', 0);
        // An owner who is gone never shows the store's messages instead.
        $this->postJson('/chat/pesan', ['body' => 'Halo toko'])->assertCreated();
        $this->getJson('/chat/pesan?toko=999999')->assertExactJson(['messages' => [], 'unread' => 0]);
    }

    public function test_an_owners_chats_continue_in_the_store_chat_when_their_account_is_removed(): void
    {
        $super = User::factory()->create(['password' => 'rahasia-123']);
        $owner = User::factory()->regularAdmin()->create();
        [$both, $only] = [User::factory()->buyer()->create(), User::factory()->buyer()->create()];
        $this->actingAs($both)->postJson('/chat/pesan', ['body' => 'Ke toko']);
        $this->postJson('/chat/pesan', ['body' => 'Ke owner', 'toko' => $owner->id]);
        $this->actingAs($only)->postJson('/chat/pesan', ['body' => 'Hanya owner', 'toko' => $owner->id]);

        $this->actingAs($super)->delete(route('admin.admins.destroy', $owner), ['current_password' => 'rahasia-123'])->assertSessionHasNoErrors();
        $this->assertModelMissing($owner);
        $this->assertSame([2, 0], [ChatConversation::count(), ChatConversation::whereNotNull('owner_id')->count()]);
        $this->getJson('/admin/chat-unread')->assertExactJson(['count' => 2]);
        $this->assertSame(['Ke toko', 'Ke owner'], array_column($this->actingAs($both)->getJson('/chat/pesan')->json('messages'), 'body'));
        $this->assertSame(['Hanya owner'], array_column($this->actingAs($only)->getJson('/chat/pesan')->json('messages'), 'body'));
    }

    public function test_the_contact_button_fits_the_visitor(): void
    {
        $owner = User::factory()->regularAdmin()->create(['name' => 'Baim']);
        $super = User::factory()->create();

        // Guests sign in first and come back to the store.
        $this->get($owner->storeUrl())->assertOk()->assertSee('data-chat-owner="'.$owner->id.'"', false)->assertSee(route('account.login', ['toko' => $owner->id]), false);
        $buyer = User::factory()->buyer()->create(['password' => 'rahasia-123']);
        $this->get('/masuk?toko='.$owner->id)->assertOk();
        $this->post('/masuk', ['email' => $buyer->email, 'password' => 'rahasia-123'])->assertRedirect($owner->storeUrl());
        // A super admin's store is the main store.
        $this->get($super->storeUrl())->assertSee('data-chat-owner="0"', false);

        // Admins have no buyer chat.
        $this->actingAs($owner)->get($owner->storeUrl())->assertOk()->assertDontSee('data-chat-owner=', false)->assertSee('Buka Live chat admin');
        $this->actingAs($super)->get($owner->storeUrl())->assertOk()->assertSee(route('admin.chat', ['tab' => 'owner']), false);
        $this->actingAs(User::factory()->regularAdmin()->create())->get($owner->storeUrl())->assertOk()->assertDontSee('Hubungi Owner')->assertDontSee('admin.chat');
    }
}
