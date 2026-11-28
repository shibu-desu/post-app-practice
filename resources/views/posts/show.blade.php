<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ポスト / つぶやき投稿アプリ</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, "Hiragino Sans", "Noto Sans JP", sans-serif; background: #FFFFFF; color: #0F1419; font-feature-settings: "palt"; }
        a { text-decoration: none; color: inherit; }
        .col { max-width: 600px; margin: 0 auto; min-height: 100dvh; border-left: 1px solid #EFF1F4; border-right: 1px solid #EFF1F4; }
        .chrome { position: sticky; top: 0; z-index: 10; background: rgba(255, 255, 255, 0.85); backdrop-filter: blur(12px); border-bottom: 1px solid #EFF1F4; }
        .chrome-row { display: flex; justify-content: space-between; align-items: center; gap: 0.8rem; padding: 0.6rem 1rem; }
        .brand { display: flex; align-items: center; gap: 0.5rem; font-weight: 800; font-size: 1.05rem; letter-spacing: -0.02em; }
        .brand .mark { width: 28px; height: 28px; border-radius: 38%; background: linear-gradient(135deg, #FFB03A, #FF7A59); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 0.9rem; font-weight: 800; flex-shrink: 0; }
        .me { display: flex; align-items: center; gap: 0.7rem; min-width: 0; }
        .me .name { font-size: 0.8rem; color: #5B6570; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .logout-btn { background: #FFFFFF; color: #0F1419; border: 1px solid #D3D9DE; padding: 0.38rem 1rem; border-radius: 999px; font-size: 0.8rem; font-weight: 700; cursor: pointer; font-family: inherit; flex-shrink: 0; }
        .logout-btn:hover { background: #F7F8F9; }
        .back-row { display: flex; align-items: center; gap: 0.5rem; padding: 0.55rem 1rem; border-bottom: 1px solid #EFF1F4; }
        .back-link { font-size: 0.85rem; color: #5B6570; font-weight: 600; }
        .back-link:hover { color: #0F1419; text-decoration: underline; text-underline-offset: 3px; }
        .post { display: flex; gap: 0.75rem; padding: 1rem 1rem 0.75rem; border-bottom: 1px solid #EFF1F4; }
        .avatar { width: 44px; height: 44px; border-radius: 999px; flex-shrink: 0; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 1.1rem; }
        .post-body { flex: 1; min-width: 0; }
        .post-head { display: flex; align-items: baseline; gap: 0.3rem; flex-wrap: wrap; }
        .post-head .uname { font-weight: 700; font-size: 0.94rem; }
        .post-head .time { color: #5B6570; font-size: 0.82rem; font-variant-numeric: tabular-nums; }
        .post-head .time::before { content: "・"; margin-right: 0.05rem; color: #98A1A8; }
        .topic { margin-left: auto; border-radius: 999px; padding: 0.1rem 0.6rem; font-size: 0.7rem; font-weight: 700; }
        .post-title { font-weight: 700; font-size: 1rem; margin: 0.3rem 0 0.1rem; }
        .post-text { font-size: 0.94rem; line-height: 1.7; color: #0F1419; overflow-wrap: anywhere; }

        /* リプライエリア */
        .replies-heading { padding: 0.6rem 1rem; font-size: 0.75rem; font-weight: 700; color: #5B6570; letter-spacing: 0.05em; text-transform: uppercase; border-bottom: 1px solid #EFF1F4; background: #FAFAFA; }
        .reply { display: flex; gap: 0.65rem; padding: 0.75rem 1rem; border-bottom: 1px solid #EFF1F4; }
        .reply-avatar { width: 36px; height: 36px; border-radius: 999px; flex-shrink: 0; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.9rem; }
        .reply-body { flex: 1; min-width: 0; }
        .reply-head { display: flex; align-items: baseline; gap: 0.3rem; flex-wrap: wrap; }
        .reply-head .uname { font-weight: 700; font-size: 0.88rem; }
        .reply-head .time { color: #5B6570; font-size: 0.78rem; font-variant-numeric: tabular-nums; }
        .reply-head .time::before { content: "・"; margin-right: 0.05rem; color: #98A1A8; }
        .reply-text { font-size: 0.9rem; line-height: 1.65; color: #0F1419; overflow-wrap: anywhere; margin-top: 0.1rem; }
        .reply-del { margin-left: auto; }
        .reply-del button { background: none; border: none; padding: 0; color: #5B6570; font-size: 0.75rem; font-weight: 600; cursor: pointer; font-family: inherit; }
        .reply-del button:hover { color: #D6402C; text-decoration: underline; text-underline-offset: 3px; }
        .no-replies { color: #5B6570; text-align: center; padding: 1.5rem 1rem; font-size: 0.88rem; }

        /* 投稿フォーム */
        .form-area { padding: 0.9rem 1rem; border-bottom: 1px solid #EFF1F4; }
        .form-area textarea { width: 100%; border: 1px solid #D3D9DE; border-radius: 8px; padding: 0.65rem 0.75rem; font-size: 0.92rem; font-family: inherit; resize: vertical; min-height: 72px; color: #0F1419; }
        .form-area textarea:focus { outline: 2px solid #E8792B; outline-offset: 1px; border-color: transparent; }
        .form-footer { display: flex; justify-content: space-between; align-items: center; margin-top: 0.5rem; }
        .char-count { font-size: 0.75rem; color: #5B6570; font-variant-numeric: tabular-nums; }
        .char-count.over { color: #D6402C; }
        .submit-btn { background: #0F1419; color: #fff; border: none; padding: 0.42rem 1.1rem; border-radius: 999px; font-size: 0.82rem; font-weight: 700; cursor: pointer; font-family: inherit; }
        .submit-btn:hover { background: #2C3E50; }
        .submit-btn:focus-visible { outline: 2px solid #E8792B; outline-offset: 2px; }
        .error-list { margin-bottom: 0.6rem; padding: 0.6rem 0.75rem; background: #FFF0EE; border: 1px solid #FBCDC6; border-radius: 6px; }
        .error-list li { font-size: 0.84rem; color: #B93245; list-style: none; }
    </style>
</head>
<body>
    <div class="col">
        <header class="chrome">
            <div class="chrome-row">
                <a href="{{ route('posts.index') }}" class="brand"><span class="mark">つ</span>つぶやき投稿アプリ</a>
                <div class="me">
                    <span class="name">{{ auth()->user()->name }}（{{ auth()->user()->email }}）</span>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="logout-btn">ログアウト</button>
                    </form>
                </div>
            </div>
        </header>

        <div class="back-row">
            <a href="{{ route('posts.index') }}" class="back-link">← ホームに戻る</a>
        </div>

        @php
            $grad = [
                ['#5B8DEF', '#3F5FD0'], ['#E8A23D', '#C97F1B'], ['#34B58B', '#1E8A6E'],
                ['#E05252', '#B93245'], ['#8E6AE0', '#6748BE'], ['#3FB0C9', '#2884A5'],
                ['#F2865C', '#DB5A34'], ['#6D7BE0', '#4A55C2'], ['#8FAE3E', '#6C8A26'],
                ['#31B183', '#188064'], ['#7C93B5', '#56718F'], ['#F7A934', '#E8721F'],
                ['#EF6A6A', '#CE3A50'], ['#9B6CE8', '#6E48C9'], ['#E45FA3', '#C13A85'],
                ['#B58A5C', '#8F653A'], ['#55A8E2', '#3380BC'], ['#4E9E8E', '#2F7A6B'],
            ];
            $topicTone = [
                'お知らせ' => ['#FFF3DC', '#8A5714'],
                '技術メモ' => ['#E8F1FD', '#2F5AA8'],
                '雑記' => ['#F0F1F3', '#57606A'],
            ];
            [$g1, $g2] = $grad[crc32($post->user->name) % count($grad)];
            [$tBg, $tFg] = $topicTone[$post->category->name] ?? ['#F0F1F3', '#57606A'];
        @endphp

        <article class="post">
            <div class="avatar" style="background: linear-gradient(135deg, {{ $g1 }}, {{ $g2 }});">{{ mb_substr($post->user->name, 0, 1) }}</div>
            <div class="post-body">
                <div class="post-head">
                    <span class="uname">{{ $post->user->name }}</span>
                    <span class="time">{{ $post->created_at->format('n月j日 H:i') }}</span>
                    <span class="topic" style="background: {{ $tBg }}; color: {{ $tFg }};">{{ $post->category->name }}</span>
                </div>
                <p class="post-title">{{ $post->title }}</p>
                <p class="post-text">{{ $post->content }}</p>
            </div>
        </article>

        <div class="replies-heading">リプライ {{ $post->replies->count() }}件</div>

        @forelse ($post->replies as $reply)
            @php
                [$rg1, $rg2] = $grad[crc32($reply->user->name) % count($grad)];
            @endphp
            <div class="reply">
                <div class="reply-avatar" style="background: linear-gradient(135deg, {{ $rg1 }}, {{ $rg2 }});">{{ mb_substr($reply->user->name, 0, 1) }}</div>
                <div class="reply-body">
                    <div class="reply-head">
                        <span class="uname">{{ $reply->user->name }}</span>
                        <span class="time">{{ $reply->created_at->format('n月j日 H:i') }}</span>
                        @can('delete', $reply)
                            <span class="reply-del">
                                <form action="{{ route('replies.destroy', $reply) }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit">削除</button>
                                </form>
                            </span>
                        @endcan
                    </div>
                    <p class="reply-text">{{ $reply->body }}</p>
                </div>
            </div>
        @empty
            <p class="no-replies">まだリプライはありません。</p>
        @endforelse

        <div class="form-area">
            @if ($errors->any())
                <ul class="error-list">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
            <form action="{{ route('replies.store', $post) }}" method="POST">
                @csrf
                <textarea name="body" placeholder="返信を入力…" maxlength="140" id="reply-body">{{ old('body') }}</textarea>
                <div class="form-footer">
                    <span class="char-count" id="char-count">0 / 140</span>
                    <button type="submit" class="submit-btn">リプライ</button>
                </div>
            </form>
        </div>
    </div>
    <script>
        const ta = document.getElementById('reply-body');
        const cc = document.getElementById('char-count');
        function update() {
            const n = ta.value.length;
            cc.textContent = n + ' / 140';
            cc.classList.toggle('over', n > 140);
        }
        ta.addEventListener('input', update);
        update();
    </script>
</body>
</html>
