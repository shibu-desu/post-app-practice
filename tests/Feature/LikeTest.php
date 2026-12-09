<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LikeTest extends TestCase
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

    // T-01: タイムラインにいいねボタンと件数が表示される
    public function test_index_displays_like_button_and_count(): void
    {
        $post = $this->makePost();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('posts.index'))
            ->assertOk()
            ->assertSee(route('likes.store', $post), false)
            ->assertSeeText('0');
    }

    // ── いいね追加（正常系） ────────────────────────────

    // T-02: いいねしていないポストのボタンを押すと likes テーブルにレコードが増える
    public function test_store_creates_like(): void
    {
        $post = $this->makePost();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('likes.store', $post));

        $this->assertDatabaseHas('likes', [
            'post_id' => $post->id,
            'user_id' => $user->id,
        ]);
    }

    // T-03: いいね後にタイムラインへリダイレクトされ、件数が1になる
    public function test_store_increments_count(): void
    {
        $post = $this->makePost();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('likes.store', $post))
            ->assertRedirect();

        $this->assertDatabaseCount('likes', 1);
    }

    // ── いいね解除（正常系） ────────────────────────────

    // T-04: 押した状態のボタンを再度押すと likes テーブルからレコードが消える
    public function test_store_toggles_like_off(): void
    {
        $post = $this->makePost();
        $user = User::factory()->create();

        // 1回目：いいね
        $this->actingAs($user)->post(route('likes.store', $post));
        $this->assertDatabaseCount('likes', 1);

        // 2回目：解除
        $this->actingAs($user)->post(route('likes.store', $post));
        $this->assertDatabaseCount('likes', 0);
    }

    // T-05: 別ユーザーがいいねしても自分のいいね状態に影響しない
    public function test_like_is_per_user(): void
    {
        $post = $this->makePost();
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $this->actingAs($userA)->post(route('likes.store', $post));

        $this->assertDatabaseHas('likes', ['post_id' => $post->id, 'user_id' => $userA->id]);
        $this->assertDatabaseMissing('likes', ['post_id' => $post->id, 'user_id' => $userB->id]);
    }

    // ── 認可 ──────────────────────────────────────────────

    // T-06: 未ログインユーザーがいいねしようとすると 302 でログインページに飛ばされる
    public function test_store_requires_auth(): void
    {
        $post = $this->makePost();

        $this->post(route('likes.store', $post))
            ->assertRedirect(route('login'));
    }
}
