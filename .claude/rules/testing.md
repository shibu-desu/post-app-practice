# テストのルール

## テストの実行

```bash
./vendor/bin/sail test                     # テストを全部実行する
./vendor/bin/sail test --filter ReplyTest  # テストを1クラスだけ実行する
```

- テストは必ず `./vendor/bin/sail test` で実行する。`php artisan test` は Docker の外からは動かない。
