# テストルール

## 実行コマンド

```bash
./vendor/bin/sail test                                              # 全テスト
./vendor/bin/sail test --filter=テスト名                           # 1 件だけ
./vendor/bin/sail test tests/Feature/ExampleTest.php               # ファイル指定
```

`php artisan test` は Sail 環境では使わない。必ず `./vendor/bin/sail test` を使う。

## データベース

- テストは MySQL の `testing` データベースを使う（`phpunit.xml` で設定済み）。SQLite ではない。
- Sail の MySQL コンテナ初回起動時に `testing` DB は自動で作られる。
- 初回起動直後に「Connection refused」が出たら MySQL の起動待ち。少し待って再実行する。

## テストの書き方

- Feature テストは `tests/Feature/`、Unit テストは `tests/Unit/` に置く。
- DB を変更するテストクラスには `use RefreshDatabase;` を付ける。
- テストメソッド名は `test_` で始めるスネークケース（例: `test_store_creates_reply`）。
- テストケース番号はコメントで `// T-NN: 意図` の形式で記す。
- 認証が必要なテストは `$this->actingAs($user)` でユーザーを指定する。

## アサーションの使い分け

| 確認内容 | アサーション |
|---|---|
| DB にレコードがある | `assertDatabaseHas('table', [...])` |
| DB にレコードが無い | `assertDatabaseMissing('table', [...])` |
| DB の件数 | `assertDatabaseCount('table', n)` |
| バリデーションエラー | `assertSessionHasErrors('field')` |
| リダイレクト先 | `assertRedirect(route('name', $model))` |
| 403 Forbidden | `assertForbidden()` |
| ページに文字列あり | `assertSeeText('文字列')` |

## テストの観点

Feature テストは次の観点でカバーする。

- **表示**: ログイン済みユーザーが正しい内容を見られるか
- **正常系**: 操作が成功したとき DB と画面が期待どおりになるか
- **異常系**: バリデーション違反のとき DB が増えずエラーが返るか
- **認可**: 他人のリソースへのアクセスで 403 が返るか。未ログインで 302 ログインページへ飛ぶか

## 実装時のフロー

1. 実装する
2. テストを書く
3. `./vendor/bin/sail test` で全テストが通るまで修正する
4. 通ったら件数と実行時間をチャットで報告する
