# CLAUDE.md

つぶやき投稿アプリです。Laravel を Sail（Docker）で動かしています。
タイムラインでポストの一覧・作成・編集・削除と、ポストへのリプライができます。
機能ごとの設計書は `docs/` の中にあります（例: `docs/reply.md`）。

## 開発環境

すべて Laravel Sail（Docker）経由で実行する。PHP / MySQL はコンテナ側にあり、ホストの `php` は前提にしない。

```bash
./vendor/bin/sail up -d                         # 開発環境を起動する
./vendor/bin/sail down                          # 停止する
./vendor/bin/sail artisan migrate               # マイグレーションを実行する
./vendor/bin/sail artisan migrate:fresh --seed  # DB を作り直して練習用データを入れる
./vendor/bin/sail pint                          # コード整形（Laravel Pint）
./vendor/bin/sail npm run dev                   # Vite
```

PHP と artisan は必ず `./vendor/bin/sail` を頭に付けて実行してください。
このアプリは Docker の中で動いているので、`php artisan` では動きません。

## アーキテクチャ

- **認証は Laravel Fortify**。ログイン・登録・ログアウト・パスワードリセットのルートは Fortify が提供するので `routes/web.php` には無い。ビューの割り当ては `app/Providers/FortifyServiceProvider.php`（`auth/login`, `auth/register`）、ユーザー作成処理は `app/Actions/Fortify/`。ログイン後の遷移先は `config/fortify.php` の `home`（`/posts`）。
- **投稿機能**は `PostController` の index / edit / update / destroy のみで、すべて `auth` ミドルウェア配下。投稿の新規作成ルートはまだ無い。
- **認可は `PostPolicy`**（投稿者本人だけが update / delete 可）。`AuthServiceProvider` の `$policies` は空で、ポリシーは命名規約による自動検出で `Post` に結び付いている。コントローラーは各アクションで `$this->authorize()` を呼び、他人の投稿は 403。ビュー側でも編集・削除ボタンを出し分けている。
- **データ**: `users` 1—* `posts` *—1 `categories`。ファクトリーは `UserFactory` のみ（Post / Category には無い）。
- **シーダー**（`DatabaseSeeder`）はカテゴリ 3 件と検証用アカウント 2 人（`usera@example.com` / `userb@example.com`、パスワードはどちらも `password`）、投稿各 2 件を入れる。検証用アカウントのメールとパスワードは変更しないこと（教材が前提にしている）。

## コードの書き方

- 入力チェックはコントローラーの `validate()` に書き、設計書の「入力チェックとメッセージ一覧」と同じ内容にする。
- 画面に出す入力チェックのメッセージは日本語にする。

## 設計上の決めごと

- タイムラインの今ある動き（一覧・編集・削除）を壊さない。
- 「自分のものだけ編集・削除できる」の判定は `app/Policies/PostPolicy.php` のやり方に揃える。
- 一覧で関連するデータを出すときは `with()` を付ける。
- ポスト本文に文字数の上限を付けるときは、140字に揃える（編集画面で使っている値）。

## Git とプルリクエスト

PR 本文に次のセクションを必ず設ける。

- **変更内容**: 何を変えたか（箇条書き）
- **受け入れ条件と照合**: 受け入れ条件を列挙し、各条件が満たされているかをテスト結果と照らし合わせて記述する
- **テスト結果**: `./vendor/bin/sail test` の出力（件数・OK/FAIL）を貼る（詳細は `.claude/rules/testing.md`）

## 触らないでほしいもの

- `.env`: 読む必要も書く必要もありません。値が要るときは私に聞いてください。
- `vendor/`・`node_modules/`・`storage/`: 自動で作られるフォルダです。
- すでに実行済みのマイグレーションファイル: 書き換えず、新しく1つ追加してください。

## ドキュメント用フォルダ

- `docs/13-x/`: 学習者が Tutorial 13 の各章で作る設計書（Markdown と draw.io）。
- `answers/13-x/`: 設計書の解答例。アプリのコードとは無関係で、機能追加時に読む必要はない。ファイル名の接頭辞は `post-`（このアプリ）、`cafe-`（章末演習のカフェアプリ）、`register-`（会員登録のテスト設計）。
