<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMediaRequest;
use App\Http\Requests\UpdateMediaThumbnailRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    /** GET /api/media?search=judul&type=film */
    public function index(Request $request)
    {
        $media = Media::query()
            ->search($request->query('search'))
            ->when($request->query('type'), fn ($q, $type) => $q->where('type', $type))
            ->withCount('users')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return MediaResource::collection($media);
    }

    /** GET /api/media/{media} : detail + pengguna yang mengoleksinya */
    public function show(Media $media): MediaResource
    {
        return new MediaResource($media->load('users')->loadCount('users'));
    }

    /** POST /api/media */
    public function store(StoreMediaRequest $request): JsonResponse
    {
        $data = $request->validated();
        unset($data['thumbnail']);

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail_path'] = $request->file('thumbnail')->store('media', 'public');
        }

        $media = Media::create($data);

        return (new MediaResource($media))->response()->setStatusCode(201);
    }

    /** PATCH /api/media/{media} */
    public function update(StoreMediaRequest $request, Media $media): MediaResource
    {
        $data = $request->validated();
        unset($data['thumbnail']);

        if ($request->hasFile('thumbnail')) {
            if ($media->thumbnail_path) {
                Storage::disk('public')->delete($media->thumbnail_path);
            }
            $data['thumbnail_path'] = $request->file('thumbnail')->store('media', 'public');
        }

        $media->update($data);

        return new MediaResource($media);
    }

    /** POST /api/creator/media/{media}/thumbnail */
    public function updateThumbnail(UpdateMediaThumbnailRequest $request, Media $media): MediaResource
    {
        if ($media->thumbnail_path) {
            Storage::disk('public')->delete($media->thumbnail_path);
        }

        $media->update([
            'thumbnail_path' => $request->file('thumbnail')->store('media', 'public'),
        ]);

        return new MediaResource($media);
    }

    /** DELETE /api/media/{media} (baris pivot ikut terhapus via cascadeOnDelete) */
    public function destroy(Media $media): JsonResponse
    {
        if ($media->thumbnail_path) {
            Storage::disk('public')->delete($media->thumbnail_path);
        }

        $media->delete();

        return response()->json(['message' => 'Media berhasil dihapus']);
    }
}
