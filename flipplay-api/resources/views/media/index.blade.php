<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Media | FlipPlay</title>
    <style>
        :root {
            color-scheme: light;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            color: #172033;
            background: #f3f6fb;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-width: 320px;
            background: linear-gradient(180deg, #edf3ff 0, #f7f9fc 250px);
        }

        a { color: inherit; }

        .page {
            width: min(1120px, calc(100% - 40px));
            margin: 0 auto;
            padding: 48px 0 64px;
        }

        .page-header {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 24px;
            margin-bottom: 24px;
        }

        .eyebrow {
            color: #506ee5;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: .14em;
        }

        h1 {
            margin: 8px 0 6px;
            font-size: clamp(30px, 5vw, 40px);
            letter-spacing: -.04em;
        }

        .subtitle, .muted { color: #718096; }
        .subtitle { margin: 0; font-size: 15px; }

        .api-link, .button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 42px;
            padding: 0 16px;
            border: 0;
            border-radius: 10px;
            background: #4b67db;
            color: white;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            white-space: nowrap;
        }

        .api-link:hover, .button:hover { background: #3852bf; }

        .card {
            overflow: hidden;
            border: 1px solid #e6ebf2;
            border-radius: 16px;
            background: white;
            box-shadow: 0 14px 40px rgba(27, 45, 80, .07);
        }

        .toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            padding: 22px 24px;
            border-bottom: 1px solid #edf0f5;
        }

        h2 { margin: 0 0 5px; font-size: 18px; }
        .toolbar p { margin: 0; color: #718096; font-size: 13px; }

        .filters { display: flex; gap: 9px; }

        .filters input, .filters select {
            min-height: 42px;
            padding: 0 12px;
            border: 1px solid #dfe5ee;
            border-radius: 9px;
            background: #fff;
            color: #263248;
            font: inherit;
            font-size: 13px;
        }

        .filters input { width: min(240px, 30vw); }

        .table-wrap { overflow-x: auto; }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        th {
            padding: 13px 18px;
            background: #f8faff;
            color: #768196;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .08em;
            white-space: nowrap;
        }

        td {
            padding: 15px 18px;
            border-top: 1px solid #edf0f5;
            color: #3e4a5e;
            font-size: 13px;
            vertical-align: middle;
        }

        tbody tr:hover { background: #fbfcff; }
        .id { color: #8a94a6; font-variant-numeric: tabular-nums; }
        .title { color: #1d293d; font-weight: 700; }

        .pill {
            display: inline-flex;
            padding: 5px 9px;
            border-radius: 999px;
            background: #eef2ff;
            color: #4b60c6;
            font-size: 11px;
            font-weight: 700;
            text-transform: capitalize;
        }

        .thumbnail {
            display: flex;
            align-items: center;
            gap: 9px;
            white-space: nowrap;
        }

        .thumbnail img {
            width: 38px;
            height: 48px;
            border-radius: 5px;
            background: #eef1f6;
            object-fit: cover;
        }

        .thumbnail a {
            color: #4561d3;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
        }

        .thumbnail a:hover { text-decoration: underline; }
        .empty { padding: 44px 20px; color: #718096; text-align: center; }

        .pagination {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 16px 24px;
            border-top: 1px solid #edf0f5;
            color: #718096;
            font-size: 13px;
        }

        .pagination-links { display: flex; gap: 8px; }

        .pagination-links a, .pagination-links span {
            padding: 8px 12px;
            border: 1px solid #e1e6ef;
            border-radius: 8px;
            color: #42516a;
            text-decoration: none;
        }

        .pagination-links .disabled { color: #aab2c0; }

        @media (max-width: 720px) {
            .page { width: min(100% - 24px, 1120px); padding-top: 30px; }
            .page-header, .toolbar { align-items: flex-start; flex-direction: column; }
            .filters { width: 100%; }
            .filters input { flex: 1; width: auto; }
            .pagination { align-items: flex-start; flex-direction: column; }
        }
    </style>
</head>
<body>
    <main class="page">
        <header class="page-header">
            <div>
                <span class="eyebrow">FLIPPLAY · MEDIA LIBRARY</span>
                <h1>Daftar Media</h1>
                <p class="subtitle">Katalog film, series, dan anime di FlipPlay.</p>
            </div>
            <a class="api-link" href="{{ url('/api/media') }}" target="_blank" rel="noopener">Lihat API JSON</a>
        </header>

        <section class="card" aria-labelledby="media-heading">
            <div class="toolbar">
                <div>
                    <h2 id="media-heading">Koleksi media</h2>
                    <p>{{ $media->total() }} media ditemukan</p>
                </div>
                <form class="filters" method="GET" action="{{ route('media.page') }}">
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari judul media..." aria-label="Cari judul media">
                    <select name="type" aria-label="Filter jenis media">
                        <option value="">Semua jenis</option>
                        @foreach (['film' => 'Film', 'series' => 'Series', 'anime' => 'Anime'] as $value => $label)
                            <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <button class="button" type="submit">Cari</button>
                </form>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>JUDUL MEDIA</th>
                            <th>JENIS</th>
                            <th>GENRE</th>
                            <th>TAHUN</th>
                            <th>DIKOLEKSI</th>
                            <th>THUMBNAIL</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($media as $item)
                            <tr>
                                <td class="id">{{ $item->id }}</td>
                                <td class="title">{{ $item->title }}</td>
                                <td><span class="pill">{{ $item->type }}</span></td>
                                <td>{{ $item->genre ?: '—' }}</td>
                                <td>{{ $item->release_year ?: '—' }}</td>
                                <td>{{ $item->users_count }}</td>
                                <td>
                                    @if ($item->thumbnail_path)
                                        <div class="thumbnail">
                                            <img src="{{ $thumbnailStorage->url($item->thumbnail_path) }}" alt="Thumbnail {{ $item->title }}">
                                            <a href="{{ $thumbnailStorage->url($item->thumbnail_path) }}" target="_blank" rel="noopener">Buka</a>
                                        </div>
                                    @else
                                        <span class="muted">Tidak ada</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td class="empty" colspan="7">Belum ada media yang cocok dengan pencarian ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="pagination">
                <span>Menampilkan {{ $media->firstItem() ?? 0 }}–{{ $media->lastItem() ?? 0 }} dari {{ $media->total() }} media</span>
                <div class="pagination-links">
                    @if ($media->previousPageUrl())
                        <a href="{{ $media->previousPageUrl() }}">Sebelumnya</a>
                    @else
                        <span class="disabled">Sebelumnya</span>
                    @endif
                    @if ($media->nextPageUrl())
                        <a href="{{ $media->nextPageUrl() }}">Berikutnya</a>
                    @else
                        <span class="disabled">Berikutnya</span>
                    @endif
                </div>
            </div>
        </section>
    </main>
</body>
</html>
