<?php

use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/media', function (Request $request) {
    $media = Media::query()
        ->when($request->filled('search'), fn ($query) => $query->where('title', 'like', '%' . $request->query('search') . '%'))
        ->when($request->filled('type'), fn ($query) => $query->where('type', $request->query('type')))
        ->withCount('users')
        ->latest('id')
        ->paginate(10)
        ->withQueryString();

    return view('media.index', [
        'media' => $media,
        'thumbnailStorage' => Storage::disk('public'),
    ]);
})->name('media.page');
