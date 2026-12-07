<?php

namespace App\Http\Controllers;

use App\Services\LandingGallery;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Validator;

class LandingGalleryController extends Controller
{
    public function store(Request $request, LandingGallery $gallery)
    {
        $validator = Validator::make($request->all(), [
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=6000,max_height=6000'],
            'caption' => ['required', 'string', 'max:120'],
        ]);
        if ($validator->fails()) return response()->json(['message' => 'Check the photo and caption.', 'errors' => $validator->errors()], 422);
        $data = $validator->validated();
        $id = bin2hex(random_bytes(16));
        $extension = $request->file('image')->extension();
        $path = 'uploads/landing-gallery/' . $id . '.' . ($extension === 'jpeg' ? 'jpg' : $extension);
        $directory = public_path('uploads/landing-gallery');
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) abort(500);
        $request->file('image')->move($directory, basename($path));
        try {
            $gallery->mutate(function ($items) use ($id, $path, $data) {
                if (count($items) >= LandingGallery::MAX_IMAGES) throw ValidationException::withMessages(['image' => 'You can upload up to 12 photos. Remove one before adding another.']);
                $items[] = ['id' => $id, 'path' => $path, 'caption' => trim($data['caption'])];
                return $items;
            });
        } catch (ValidationException $exception) {
            if (is_file(public_path($path))) unlink(public_path($path));
            return response()->json(['message' => 'Unable to add this photo.', 'errors' => $exception->errors()], 422);
        } catch (\Throwable $exception) {
            if (is_file(public_path($path))) unlink(public_path($path));
            throw $exception;
        }
        return response()->json(['success' => true]);
    }

    public function update(Request $request, LandingGallery $gallery)
    {
        $validator = Validator::make($request->all(), [
            'id' => ['required', 'regex:/^[a-f0-9]{32}$/'],
            'action' => ['required', 'in:remove,previous,next'],
        ]);
        if ($validator->fails()) return response()->json(['message' => 'Invalid gallery action.', 'errors' => $validator->errors()], 422);
        $data = $validator->validated();
        $removed = null;
        $gallery->mutate(function ($items) use ($data, &$removed) {
            $index = array_search($data['id'], array_column($items, 'id'), true);
            if ($index === false) abort(404);
            if ($data['action'] === 'remove') {
                $removed = $items[$index]['path'];
                array_splice($items, $index, 1);
            } else {
                $target = $index + ($data['action'] === 'previous' ? -1 : 1);
                if (isset($items[$target])) [$items[$index], $items[$target]] = [$items[$target], $items[$index]];
            }
            return $items;
        });
        if ($removed && is_file(public_path($removed))) unlink(public_path($removed));
        return response()->json(['success' => true]);
    }
}
