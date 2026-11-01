<?php

namespace Modules\Media\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Modules\Media\Services\ImageStore;

/** A generic image upload for hero, brand and SEO images. `ratio=16:9` also checks the picture's shape (offer pop-up). */
class UploadController
{
    private const RATIOS = ['16:9' => 16 / 9];

    private const RATIO_TOLERANCE = 0.02;

    private const RATIO_MIN_WIDTH = 1280;

    public function store(Request $request): JsonResponse
    {
        $request->validate(['file' => ['required', 'file', 'max:20480'], 'ratio' => ['nullable', 'in:'.implode(',', array_keys(self::RATIOS))]]);

        if ($ratio = $request->input('ratio')) {
            $this->requireRatio($request->file('file')->getRealPath(), $ratio);
        }

        return response()->json(ImageStore::store($request->file('file'), 'file', 'site'), 201);
    }

    /** @throws ValidationException */
    private function requireRatio(string $path, string $ratio): void
    {
        [$width, $height] = @getimagesize($path) ?: [0, 0];
        if ($width === 0 || $height === 0) {
            return; // not an image: ImageStore reports it
        }
        $target = self::RATIOS[$ratio];
        if (abs($width / $height - $target) / $target > self::RATIO_TOLERANCE) {
            throw ValidationException::withMessages(['file' => "Use a {$ratio} image, for example 1920×1080. This one is {$width}×{$height}."]);
        }
        if ($width < self::RATIO_MIN_WIDTH) {
            throw ValidationException::withMessages(['file' => 'The image is too small: use at least '.self::RATIO_MIN_WIDTH.'×720 so it stays sharp. This one is '.$width.'×'.$height.'.']);
        }
    }
}
