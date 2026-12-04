---
name: sail-playwright-uat
description: >
  Laravel Sail（Docker）で動くアプリを Playwright でブラウザ操作して UAT（受け入れテスト）を実施するスキル。
  スクリーンショットを証拠として保存し、各検証項目がパスしているかを報告する。
  ユーザーが「動作確認して」「UAT して」「画面を確認して」「スクショで確認して」などと言ったときに使う。
  Playwright MCP が使えない環境（WSL2 など、ホスト側に共有ライブラリが足りない場合）でも、
  Sail コンテナ内で Playwright を動かすことで対応する。
---

# sail-playwright-uat

Laravel Sail アプリの UAT を Playwright で実施するスキル。

## 全体の流れ

```
0. 受け入れ条件を確認する
1. uat-shots/ ディレクトリを作る
2. コンテナ内に Playwright をインストール（初回のみ）
3. テストシナリオを .mjs スクリプトとして書く
4. docker cp でコンテナにコピーして sail exec で実行する
5. スクリーンショットを読んでパス/フェイルを判定し報告する
```

---

## ステップ 0: 受け入れ条件を確認する

確かめる受け入れ条件は `$ARGUMENTS` で渡される。渡され方は 2 通りある。

**条件そのものが書かれている場合**（箇条書きや文章）
: そのまま読んで、各条件をテストケースとして扱う。

**ファイルパスが渡された場合**
: `Read` ツールでそのファイルを開き、書かれている受け入れ条件を読んでから始める。
  パスかどうかの見分け方：`/` や `./` で始まる、または `.md` `.txt` などの拡張子がある。

条件を確認したら、テストケースの一覧をチャットに出力してからスクリプトを書く。

---

## ステップ 1: uat-shots/ を用意する

```bash
mkdir -p uat-shots
```

スクリーンショットはすべてここに保存する。ファイル名は「どの検証項目のどのタイミングか」が分かる名前にする（例: `1-post-detail.png`、`2-after-reply.png`）。

---

## ステップ 2: コンテナ内に Playwright をインストールする

ホスト（WSL2）では `libnspr4` などの共有ライブラリが足りず Chromium が起動しないことが多い。
Sail コンテナ内は依存ライブラリが揃っているので、そちらで動かす。

```bash
# コンテナ内に作業ディレクトリを作り npm init + playwright をインストール
./vendor/bin/sail exec laravel.test bash -c "
  mkdir -p /tmp/pw_uat &&
  cd /tmp/pw_uat &&
  npm init -y 2>&1 | tail -1 &&
  npm install playwright 2>&1 | tail -3
"

# Chromium ブラウザをダウンロード（初回のみ、数分かかる）
./vendor/bin/sail exec laravel.test bash -c "
  cd /tmp/pw_uat && node_modules/.bin/playwright install chromium 2>&1 | tail -3
"
```

> **注意**: コンテナを `sail down` して再起動すると `/tmp/pw_uat/` は消える。
> 再起動後は上記を再実行する。

---

## ステップ 3: テストスクリプトを書く

スクリプトは `/tmp/claude-*/scratchpad/` のスクラッチパッドに `uat_<機能名>.mjs` として保存する。

### スクリプトの骨格

```js
import { chromium } from '/tmp/pw_uat/node_modules/playwright/index.mjs';
import path from 'path';

const BASE = 'http://localhost';
const SHOTS = '/var/www/html/uat-shots';  // コンテナ内から見たパス

// ログイン関数
async function login(page, user) {
  await page.goto(BASE + '/login');
  await page.fill('input[name="email"]', user.email);
  await page.fill('input[name="password"]', user.password);
  await page.click('button[type="submit"]');
  await page.waitForLoadState('networkidle', { timeout: 15000 });
  if (page.url().includes('/login')) {
    throw new Error('Login failed for ' + user.email);
  }
}

// スクリーンショット関数
async function shot(page, name) {
  await page.screenshot({ path: path.join(SHOTS, name + '.png'), fullPage: true });
  console.log('SHOT:', name + '.png');
}

const browser = await chromium.launch({
  headless: true,
  args: ['--no-sandbox', '--disable-setuid-sandbox'],
});

// ── テストケース ──────────────────────────────
// (下記のパターンを参考に記述する)

await browser.close();
console.log('=== ALL DONE ===');
```

### よく使うパターン

**リンクの href を取得して遷移する（絶対 URL 対応）**
```js
const href = await page.locator('a[href*="/posts/"]').first().getAttribute('href');
const url = href.startsWith('http') ? href : BASE + href;
await page.goto(url);
```

**フォーム送信してエラーを確認する**
```js
await page.locator('button[type="submit"]').last().click();
await page.waitForLoadState('networkidle');
const hasError = await page.content().then(c =>
  c.includes('必須') || c.includes('エラー') || c.includes('error')
);
```

**リプライ件数を確認する**
```js
const count = await page.locator('.reply-item, [class*="reply"], li').count();
```

**削除ボタンの有無をリプライ要素ごとに調べる**
```js
const items = await page.locator('li, .card, article, [class*="reply"]').all();
for (const item of items) {
  const text = await item.innerText().catch(() => '');
  if (text.includes('確認したいテキスト')) {
    const delBtn = await item.locator('button:has-text("削除")').count();
    console.log('delete button count:', delBtn);
  }
}
```

---

## ステップ 4: コンテナにコピーして実行する

```bash
# コンテナ ID を取得
CONTAINER=$(docker compose ps -q laravel.test 2>/dev/null || docker ps -f name=laravel -q | head -1)

# スクリプトをコンテナにコピー
docker cp /tmp/claude-.../scratchpad/uat_xxx.mjs $CONTAINER:/tmp/pw_uat/uat_xxx.mjs

# 実行（ログが出るので目視確認する）
./vendor/bin/sail exec laravel.test bash -c "cd /tmp/pw_uat && node uat_xxx.mjs 2>&1"
```

---

## ステップ 5: スクリーンショットを確認して報告する

スクリーンショットは `uat-shots/` に保存されているので `Read` ツールで読む。

報告フォーマット（1 行ずつ）:

```
### 1. <検証項目のタイトル>
✅ / ❌ 満たしている / 満たしていない

**理由**: <スクリーンショットで確認したこと>
**証拠**: `uat-shots/<ファイル名>.png`
```

---

## トラブルシューティング

| 症状 | 対処 |
|------|------|
| `libnspr4.so: No such file` | ホスト側ライブラリ不足。コンテナ内で実行する（ステップ 2） |
| `net::ERR_NAME_NOT_RESOLVED` | href が絶対 URL になっている。`href.startsWith('http') ? href : BASE + href` で対応 |
| ログイン後タイムアウト | `waitForURL` を `waitForLoadState('networkidle')` に変更する |
| `sail down` 後に Playwright が消える | `/tmp/pw_uat/` は揮発性。ステップ 2 を再実行する |
| `npm init` がプロジェクトの `package.json` を上書き | カレントディレクトリを変えずに `--prefix` を使わない。コンテナ内またはスクラッチパッド内で npm init する |
