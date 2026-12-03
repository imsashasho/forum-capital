<?php

namespace Tests\Feature;

use App\Http\Controllers\ImageController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class ImageControllerSecurityTest extends TestCase
{
    public function test_image_controller_rejects_path_traversal_outside_allowed_roots(): void
    {
        $filePath = base_path('escape-from-public.txt');
        File::put($filePath, 'secret');

        try {
            $this->expectException(NotFoundHttpException::class);

            (new ImageController())->show(
                Request::create('/img/../escape-from-public.txt', 'GET'),
                '../escape-from-public.txt'
            );
        } finally {
            File::delete($filePath);
        }
    }
}
