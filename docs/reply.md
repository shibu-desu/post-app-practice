> この設計書は、この機能を実装した時点の記録です。このあとは更新していません。

# リプライ機能 設計書

関連 Issue: #1

---

## 概要

投稿詳細ページでリプライを送受信できるようにする。
現状は一覧・編集・削除のみで、投稿を読んだあとに返す手段がない。
タイムラインの既存動作は変えず、詳細ページを新設してその場で一言返せる場所を作る。

---

## 受け入れ条件

| # | 条件 |
|---|---|
| 1 | 投稿を1件開くと、その投稿の内容とリプライの一覧が表示される |
| 2 | 本文を入力してリプライを送信すると、一覧に追加される |
| 3 | 本文が空のまま送信すると、エラーが表示されてリプライは増えない |
| 4 | 自分のリプライは削除できる |
| 5 | 他人のリプライは削除できない（削除ボタンが表示されず、直接 DELETE を叩いても 403） |

---

## 変えないもの

- `PostController` の index / edit / update / destroy
- `routes/web.php` の既存ルート
- `PostPolicy` の既存ロジック
- 一覧画面（`posts.index`）のレイアウト・動作

---

## 増えるテーブル

### replies テーブル

| カラム | 型 | 制約 | 備考 |
|---|---|---|---|
| id | bigint | PK, AUTO_INCREMENT | |
| post_id | bigint | FK → posts.id | 投稿が削除されたら一緒に削除（CASCADE） |
| user_id | bigint | FK → users.id | 投稿者が削除されたら一緒に削除（CASCADE） |
| body | varchar(255) | NOT NULL | 最大140字 |
| created_at | timestamp | | |
| updated_at | timestamp | | |

### ER 図

```mermaid
erDiagram
    users {
        bigint id PK
        string name
        string email
    }
    categories {
        bigint id PK
        string name
    }
    posts {
        bigint id PK
        bigint user_id FK
        bigint category_id FK
        string title
        text content
    }
    replies {
        bigint id PK
        bigint post_id FK
        bigint user_id FK
        string body
        timestamp created_at
        timestamp updated_at
    }

    users ||--o{ posts : "書く"
    categories ||--o{ posts : "分類"
    posts ||--o{ replies : "持つ"
    users ||--o{ replies : "書く"
```

---

## 増える画面

### 投稿詳細ページ（`posts.show`）

**URL**: `GET /posts/{post}`  
**ビュー**: `resources/views/posts/show.blade.php`

表示する情報（上から順に）:

1. 投稿のタイトル・本文・投稿者・投稿日時
2. リプライの一覧（本文・投稿者・投稿日時）
   - 自分のリプライにのみ削除ボタンを表示
3. リプライ投稿フォーム（テキストエリア＋送信ボタン）
4. バリデーションエラーがある場合はフォームの上に表示

### 一覧画面への導線追加

`posts.index` の各投稿カードに「開く」リンクを追加する。
一覧画面のレイアウト自体は変えない。

---

## 入力チェックとメッセージ一覧

対象フォーム: リプライ投稿フォーム（`POST /posts/{post}/replies`）

| フィールド | ルール | エラーメッセージ |
|---|---|---|
| body | required | 本文を入力してください。 |
| body | max:140 | 本文は140文字以内で入力してください。 |

---

## テスト観点

### 表示

| # | 観点 |
|---|---|
| T-01 | ログイン済みユーザーが詳細ページを開くと、投稿の内容が表示される |
| T-02 | 該当投稿にリプライが存在する場合、一覧に表示される |
| T-03 | 該当投稿にリプライが0件の場合、一覧は空欄（エラーなし） |
| T-04 | 自分のリプライにのみ削除ボタンが表示される |
| T-05 | 他人のリプライに削除ボタンが表示されない |

### リプライ投稿（正常系）

| # | 観点 |
|---|---|
| T-06 | 本文を入力して送信すると、`replies` テーブルにレコードが1件増える |
| T-07 | 送信後、詳細ページにリダイレクトされ一覧に追加したリプライが見える |

### リプライ投稿（異常系）

| # | 観点 |
|---|---|
| T-08 | 本文が空のまま送信するとリダイレクトされず、`replies` テーブルは増えない |
| T-09 | 本文が141字以上のとき `replies` テーブルは増えない |
| T-10 | 未ログインユーザーが送信すると 302 でログインページに飛ばされる |

### リプライ削除

| # | 観点 |
|---|---|
| T-11 | 本人が自分のリプライを削除すると `replies` テーブルから消える |
| T-12 | 他人のリプライを削除しようとすると 403 が返る |
| T-13 | 未ログインユーザーが削除しようとすると 302 でログインページに飛ばされる |
