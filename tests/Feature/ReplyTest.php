<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\Reply;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReplyTest extends TestCase
{
    use RefreshDatabase;

    private function makePost(): Post
    {
        $category = Category::create(['name' => 'テスト']);
        $user = User::factory()->create();

        return Post::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'title' => 'テスト投稿',
            'content' => '本文',
        ]);
    }

    // ── 表示 ──────────────────────────────────────────────

    // T-01: ログイン済みユーザーが詳細ページを開くと投稿の内容が表示される
    public function test_show_displays_post_content(): void
    {
        $post = $this->makePost();
        $viewer = User::factory()->create();

        $this->actingAs($viewer)
            ->get(route('posts.show', $post))
            ->assertOk()
            ->assertSeeText($post->title)
            ->assertSeeText($post->content);
    }

    // T-02: リプライが存在する場合、一覧に表示される
    public function test_show_displays_existing_replies(): void
    {
        $post = $this->makePost();
        $replier = User::factory()->create();
        Reply::create(['post_id' => $post->id, 'user_id' => $replier->id, 'body' => 'はじめてのリプライ']);

        $this->actingAs($replier)
            ->get(route('posts.show', $post))
            ->assertOk()
            ->assertSeeText('はじめてのリプライ');
    }

    // T-03: リプライが0件でもエラーなく表示される
    public function test_show_works_with_no_replies(): void
    {
        $post = $this->makePost();
        $viewer = User::factory()->create();

        $this->actingAs($viewer)
            ->get(route('posts.show', $post))
            ->assertOk()
            ->assertSeeText('まだリプライはありません。');
    }

    // T-04: 自分のリプライにのみ削除ボタンが表示される
    public function test_delete_button_shown_for_own_reply(): void
    {
        $post = $this->makePost();
        $owner = User::factory()->create();
        Reply::create(['post_id' => $post->id, 'user_id' => $owner->id, 'body' => '自分のリプライ']);

        $response = $this->actingAs($owner)->get(route('posts.show', $post));
        $response->assertOk();
        $response->assertSee(route('replies.destroy', Reply::first()), false);
    }

    // T-05: 他人のリプライに削除ボタンが表示されない
    public function test_delete_button_hidden_for_others_reply(): void
    {
        $post = $this->makePost();
        $replier = User::factory()->create();
        $reply = Reply::create(['post_id' => $post->id, 'user_id' => $replier->id, 'body' => '他人のリプライ']);

        $other = User::factory()->create();
        $response = $this->actingAs($other)->get(route('posts.show', $post));
        $response->assertOk();
        $response->assertDontSee(route('replies.destroy', $reply), false);
    }

    // ── リプライ投稿（正常系） ────────────────────────────

    // T-06: 本文を入力して送信すると replies テーブルにレコードが1件増える
    public function test_store_creates_reply(): void
    {
        $post = $this->makePost();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('replies.store', $post), ['body' => 'こんにちは']);

        $this->assertDatabaseCount('replies', 1);
        $this->assertDatabaseHas('replies', [
            'post_id' => $post->id,
            'user_id' => $user->id,
            'body' => 'こんにちは',
        ]);
    }

    // T-07: 送信後、詳細ページにリダイレクトされる
    public function test_store_redirects_to_show(): void
    {
        $post = $this->makePost();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('replies.store', $post), ['body' => 'リダイレクトテスト'])
            ->assertRedirect(route('posts.show', $post));
    }

    // ── リプライ投稿（異常系） ────────────────────────────

    // T-08: 本文が空のまま送信すると replies テーブルは増えない
    public function test_store_requires_body(): void
    {
        $post = $this->makePost();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('replies.store', $post), ['body' => ''])
            ->assertSessionHasErrors('body');

        $this->assertDatabaseCount('replies', 0);
    }

    // T-09: 本文が141字以上のとき replies テーブルは増えない
    public function test_store_rejects_body_over_140_chars(): void
    {
        $post = $this->makePost();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('replies.store', $post), ['body' => str_repeat('あ', 141)])
            ->assertSessionHasErrors('body');

        $this->assertDatabaseCount('replies', 0);
    }

    // T-10: 未ログインユーザーが送信すると 302 でログインページに飛ばされる
    public function test_store_requires_auth(): void
    {
        $post = $this->makePost();

        $this->post(route('replies.store', $post), ['body' => '未ログイン'])
            ->assertRedirect(route('login'));
    }

    // ── リプライ削除 ──────────────────────────────────────

    // T-11: 本人が自分のリプライを削除すると replies テーブルから消える
    public function test_destroy_deletes_own_reply(): void
    {
        $post = $this->makePost();
        $owner = User::factory()->create();
        $reply = Reply::create(['post_id' => $post->id, 'user_id' => $owner->id, 'body' => '削除するリプライ']);

        $this->actingAs($owner)
            ->delete(route('replies.destroy', $reply))
            ->assertRedirect(route('posts.show', $post));

        $this->assertDatabaseMissing('replies', ['id' => $reply->id]);
    }

    // T-12: 他人のリプライを削除しようとすると 403 が返る
    public function test_destroy_forbidden_for_others_reply(): void
    {
        $post = $this->makePost();
        $owner = User::factory()->create();
        $reply = Reply::create(['post_id' => $post->id, 'user_id' => $owner->id, 'body' => '他人のリプライ']);

        $other = User::factory()->create();

        $this->actingAs($other)
            ->delete(route('replies.destroy', $reply))
            ->assertForbidden();

        $this->assertDatabaseHas('replies', ['id' => $reply->id]);
    }

    // T-13: 未ログインユーザーが削除しようとすると 302 でログインページに飛ばされる
    public function test_destroy_requires_auth(): void
    {
        $post = $this->makePost();
        $owner = User::factory()->create();
        $reply = Reply::create(['post_id' => $post->id, 'user_id' => $owner->id, 'body' => '未ログイン削除テスト']);

        $this->delete(route('replies.destroy', $reply))
            ->assertRedirect(route('login'));
    }
}
