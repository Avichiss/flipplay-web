<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddToCollectionRequest;
use App\Http\Resources\MediaResource;
use App\Http\Resources\UserResource;
use App\Models\Media;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    /** GET /api/users */
    public function index()
    {
        return UserResource::collection(User::withCount('media')->paginate(10));
    }

    /** GET /api/users/{user} : profil + koleksi media */
    public function show(User $user): UserResource
    {
        return new UserResource($user->load('media')->loadCount('media'));
    }

    /** GET /api/users/{user}/collection : koleksi media milik pengguna */
    public function collection(User $user)
    {
        return MediaResource::collection($user->media()->latest('media_user.created_at')->paginate(10));
    }

    /** POST /api/users/{user}/collection  body: { "media_id": 1 } */
    public function addToCollection(AddToCollectionRequest $request, User $user): JsonResponse
    {
        if ($user->id !== $request->user('api')->id) {
            return response()->json(['message' => 'Anda hanya dapat mengubah koleksi sendiri'], 403);
        }

        $mediaId = $request->validated()['media_id'];

        // 409: request valid, tapi bertentangan dengan data yang sudah ada
        if ($user->media()->where('media.id', $mediaId)->exists()) {
            return response()->json(['message' => 'Media sudah ada di koleksi'], 409);
        }

        try {
            $user->media()->attach($mediaId);
        } catch (UniqueConstraintViolationException) {
            // Dua request bersamaan lolos pengecekan di atas: unique index di pivot yang menahan
            return response()->json(['message' => 'Media sudah ada di koleksi'], 409);
        }

        return response()->json([
            'message' => 'Media berhasil ditambahkan ke koleksi',
            'data' => new MediaResource(Media::findOrFail($mediaId)),
        ], 201);
    }

    /** DELETE /api/users/{user}/collection/{media} */
    public function removeFromCollection(Request $request, User $user, Media $media): JsonResponse
    {
        if ($user->id !== $request->user('api')->id) {
            return response()->json(['message' => 'Anda hanya dapat mengubah koleksi sendiri'], 403);
        }

        if (! $user->media()->where('media.id', $media->id)->exists()) {
            return response()->json(['message' => 'Media tidak ada di koleksi pengguna'], 404);
        }

        $user->media()->detach($media->id);

        return response()->json(['message' => 'Media berhasil dihapus dari koleksi']);
    }
}
