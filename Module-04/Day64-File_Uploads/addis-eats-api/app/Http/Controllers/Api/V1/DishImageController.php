<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\StoreDishImageRequest;
use App\Http\Resources\DishResource;
use App\Http\Responses\ApiResponse;
use App\Models\Dish;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class DishImageController extends Controller
{
    /**
     * Upload or replace a dish image.
     *
     * @group Dish Images
     * @urlParam dish integer required Dish id. Example: 1
     * @bodyParam image file required JPEG, PNG or WebP image up to 5 MB. Example: doro.jpg
     * @response 201 {"data":{"id":1,"has_image":true,"image_url":"http://localhost/storage/dishes/1/example.jpg"}}
     * @response 422 {"error":{"code":"validation_failed","msg":"The given data was invalid.","meta":{}}}
     */
    public function store(StoreDishImageRequest $request, Dish $dish)
    {
        $this->authorize('update', $dish);

        $file = $request->file('image');
        $oldPath = $dish->image_path;

        // Store first. If the database update fails, remove the new file and
        // leave the existing database reference and image untouched.
        $newPath = $file->store("dishes/{$dish->id}", 'public');

        if (! is_string($newPath) || $newPath === '') {
            throw new \RuntimeException('The image could not be stored.');
        }

        try {
            $dish->update([
                'image_path' => $newPath,
                'image_original_name' => $file->getClientOriginalName(),
                'image_bytes' => $file->getSize(),
            ]);
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($newPath);
            throw $exception;
        }

        if ($oldPath && $oldPath !== $newPath) {
            Storage::disk('public')->delete($oldPath);
        }

        Log::channel('api')->info('dish.image.uploaded', [
            'dish_id' => $dish->id,
            'image_bytes' => $dish->image_bytes,
        ]);

        return ApiResponse::created(
            new DishResource($dish->refresh()),
            route('v1.dishes.show', $dish)
        );
    }

    /**
     * Delete the current dish image.
     *
     * @group Dish Images
     * @urlParam dish integer required Dish id. Example: 1
     * @response 204
     */
    public function destroy(Dish $dish)
    {
        $this->authorize('update', $dish);

        if ($dish->image_path && ! Storage::disk('public')->delete($dish->image_path)) {
            throw new \RuntimeException('The dish image could not be deleted.');
        }

        $dish->update([
            'image_path' => null,
            'image_original_name' => null,
            'image_bytes' => null,
        ]);

        Log::channel('api')->info('dish.image.deleted', [
            'dish_id' => $dish->id,
        ]);

        return ApiResponse::noContent();
    }
}
