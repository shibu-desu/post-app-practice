<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostEditedMarkTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(): User
    {
        return User::factory()->create();
    }

    private function makePost(User $user): Post
    {
        $category = Category::create(['name' => 'テスト']);

        return Post::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'title' => 'テスト投稿',
            'content' => '本文',
        ]);
    }

    // ── 表示 ──────────────────────────────────────────────

    // T-01: 一度も編集していないポストに「編集済み」が表示されない
    public function test_index_does_not_show_edited_badge_for_new_post(): void
    {
        $user = $this->makeUser();
        $post = $this->makePost($user);

        $this->actingAs($user)
            ->get(route('posts.index'))
            ->assertOk()
            ->assertDontSeeText('編集済み');
    }

    // T-02: 編集済みのポストに「編集済み」が表示される
    public function test_index_shows_edited_badge_after_update(): void
    {
        $user = $this->makeUser();
        $post = $this->makePost($user);

        // updated_at が created_at より後になるよう1秒ずらす
        $post->updated_at = $post->created_at->copy()->addSecond();
        $post->saveQuietly();

        $this->actingAs($user)
            ->get(route('posts.index'))
            ->assertOk()
            ->assertSeeText('編集済み');
    }

    // T-03: 編集されたポストと未編集のポストが混在するとき、編集済みのポストだけにバッジが出る
    public function test_index_shows_badge_only_for_edited_posts(): void
    {
        $user = $this->makeUser();
        $edited = $this->makePost($user);
        $unedited = $this->makePost($user);

        $edited->title = '編集済み投稿タイトル';
        $edited->updated_at = $edited->created_at->copy()->addSecond();
        $edited->saveQuietly();

        $unedited->title = '未編集投稿タイトル';
        // updated_at はそのまま（created_at と同じ）
        $unedited->saveQuietly();
        $unedited->updated_at = $unedited->created_at;
        $unedited->saveQuietly();

        $response = $this->actingAs($user)->get(route('posts.index'));
        $response->assertOk();
        $response->assertSeeText('編集済み');
        // 編集済みバッジは1件分だけ出ているか（span タグで数える。CSS の .edited-badge は除外）
        $this->assertEquals(1, substr_count($response->getContent(), '<span class="edited-badge">'));
    }

    // ── 正常系（編集操作後に表示される） ────────────────────────────

    // T-04: update アクション後、タイムラインで該当ポストに「編集済み」が出る
    public function test_edited_badge_appears_after_update_action(): void
    {
        $user = $this->makeUser();
        $post = $this->makePost($user);

        // 1秒待って updated_at が created_at と異なる値になるようにする
        $this->travel(1)->seconds();

        $this->actingAs($user)
            ->put(route('posts.update', $post), [
                'title' => '更新後タイトル',
                'content' => '更新後本文',
                'category_id' => $post->category_id,
            ])
            ->assertRedirect(route('posts.index'));

        $post->refresh();
        $this->assertTrue($post->isEdited());
    }

    // ── isEdited() ユニット ──────────────────────────────

    // T-05: isEdited() は updated_at == created_at のとき false を返す
    public function test_is_edited_returns_false_when_not_edited(): void
    {
        $user = $this->makeUser();
        $post = $this->makePost($user);

        $this->assertFalse($post->isEdited());
    }

    // T-06: isEdited() は updated_at > created_at のとき true を返す
    public function test_is_edited_returns_true_when_edited(): void
    {
        $user = $this->makeUser();
        $post = $this->makePost($user);

        $post->updated_at = $post->created_at->copy()->addSecond();
        $post->saveQuietly();
        $post->refresh();

        $this->assertTrue($post->isEdited());
    }
}
