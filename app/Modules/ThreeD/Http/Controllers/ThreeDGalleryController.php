<?php

namespace App\Modules\ThreeD\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\ThreeD\Support\GalleryLibraryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ThreeDGalleryController extends Controller
{
    public function index()
    {
        return view('filament.pages.three-d-gallery-page');
    }

    public function list(GalleryLibraryService $gallery): JsonResponse
    {
        return response()->json([
            'data' => $gallery->all(),
        ]);
    }

    public function upload(Request $request, GalleryLibraryService $gallery): JsonResponse
    {
        $validated = $request->validate([
            'files' => ['required', 'array', 'min:1'],
            'files.*' => ['required', 'image', 'max:10240'],
        ]);

        $items = [];
        foreach ($validated['files'] as $file) {
            $items[] = $gallery->store($file);
        }

        return response()->json([
            'success' => true,
            'message' => 'Files uploaded successfully.',
            'data' => $items,
        ]);
    }

    public function destroy(Request $request, GalleryLibraryService $gallery): JsonResponse
    {
        $payload = $request->validate([
            'path' => ['required', 'string'],
        ]);

        $deleted = $gallery->delete($payload['path']);

        if (! $deleted) {
            return response()->json([
                'success' => false,
                'message' => 'File not found or path is invalid.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'File deleted.',
        ]);
    }

    public function reorder(Request $request, GalleryLibraryService $gallery): JsonResponse
    {
        $payload = $request->validate([
            'paths' => ['required', 'array', 'min:1'],
            'paths.*' => ['required', 'string'],
        ]);

        $gallery->reorder($payload['paths']);

        return response()->json([
            'success' => true,
            'message' => 'Gallery order saved.',
        ]);
    }
}
