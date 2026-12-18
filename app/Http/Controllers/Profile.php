<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Request;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\User;

class Profile extends Controller
{
    public function index()
    {
        return view('profile.page', [
            'user' => Auth::user(),
            'page' => (object)[
                'page_title' => 'Profile',
                'page_description' => 'Manage your profile information',
            ]
        ]);
    }

    public function update(UpdateProfileRequest $request)
    {
        try {
            $user = Auth::user();
            $validated = $request->validated();

            // Prepare update data
            $updateData = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'address' => $validated['address'] ?? null,
                'contact' => $validated['contact'],
                'gender' => $validated['gender'] ?? null,
                'updated_date' => now(),
            ];

            // Update password if provided
            if (!empty($validated['password'])) {
                $updateData['password'] = Hash::make($validated['password']);
            }

            // Handle profile image upload
            if ($request->hasFile('file')) {
                $imageData = $this->handleImageUpload($request->file('file'));
                if ($imageData) {
                    $updateData['profile_image'] = $imageData['path'];
                    $updateData['profile_image_thumb'] = $imageData['thumb_path'];
                }
            }

            // Update user
            $user->update($updateData);

            return response()->json([
                'success' => true,
                'message' => 'Profile updated successfully!',
                'user' => $user,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error updating profile: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Handle profile image upload and resizing
     */
    private function handleImageUpload($file)
    {
        try {
            $filename = time() . '_' . uniqid() . '.' . $file->extension();
            $storagePath = storage_path('app/public/profile_images/');

            // Create directory if it doesn't exist
            if (!is_dir($storagePath)) {
                mkdir($storagePath, 0755, true);
            }

            $fullPath = $storagePath . $filename;
            $thumbPath = $storagePath . 'thumb_' . $filename;

            // Get image dimensions
            $imageInfo = getimagesize($file);
            if (!$imageInfo) {
                throw new \Exception('Invalid image file');
            }

            list($width, $height) = $imageInfo;

            // Resize main image
            $resized = $this->resizeImage($file, $width, $height, 400);
            $this->saveImage($resized, $fullPath, $file->extension());

            // Create and save thumbnail
            $thumb = $this->createThumbnail($fullPath, 150, 150, $file->extension());
            $this->saveImage($thumb, $thumbPath, $file->extension());

            return [
                'path' => 'profile_images/' . $filename,
                'thumb_path' => 'profile_images/thumb_' . $filename,
            ];
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Resize image to fit within maxDim
     */
    private function resizeImage($file, $width, $height, $maxDim)
    {
        $ratio = $width / $height;

        if ($width > $maxDim || $height > $maxDim) {
            if ($ratio > 1) {
                $newWidth = $maxDim;
                $newHeight = $maxDim / $ratio;
            } else {
                $newHeight = $maxDim;
                $newWidth = $maxDim * $ratio;
            }
        } else {
            $newWidth = $width;
            $newHeight = $height;
        }

        // Load image based on extension
        switch (strtolower($file->extension())) {
            case 'jpeg':
            case 'jpg':
                $image = imagecreatefromjpeg($file);
                break;
            case 'png':
                $image = imagecreatefrompng($file);
                break;
            case 'gif':
                $image = imagecreatefromgif($file);
                break;
            case 'webp':
                $image = imagecreatefromwebp($file);
                break;
            default:
                throw new \Exception('Unsupported image type');
        }

        $resized = imagecreatetruecolor((int)$newWidth, (int)$newHeight);

        // Preserve transparency for PNG
        if (strtolower($file->extension()) === 'png') {
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
        }

        imagecopyresampled($resized, $image, 0, 0, 0, 0, (int)$newWidth, (int)$newHeight, $width, $height);
        imagedestroy($image);

        return $resized;
    }

    /**
     * Create thumbnail from existing image
     */
    private function createThumbnail($imagePath, $thumbWidth, $thumbHeight, $extension)
    {
        switch (strtolower($extension)) {
            case 'jpeg':
            case 'jpg':
                $image = imagecreatefromjpeg($imagePath);
                break;
            case 'png':
                $image = imagecreatefrompng($imagePath);
                break;
            case 'gif':
                $image = imagecreatefromgif($imagePath);
                break;
            case 'webp':
                $image = imagecreatefromwebp($imagePath);
                break;
            default:
                throw new \Exception('Unsupported image type');
        }

        $thumb = imagecreatetruecolor($thumbWidth, $thumbHeight);

        // Preserve PNG transparency
        if (strtolower($extension) === 'png') {
            imagealphablending($thumb, false);
            imagesavealpha($thumb, true);
        }

        // Get original dimensions for proper resizing
        $origWidth = imagesx($image);
        $origHeight = imagesy($image);

        imagecopyresampled($thumb, $image, 0, 0, 0, 0, $thumbWidth, $thumbHeight, $origWidth, $origHeight);
        imagedestroy($image);

        return $thumb;
    }

    /**
     * Save image resource to file
     */
    private function saveImage($imageResource, $filepath, $extension)
    {
        switch (strtolower($extension)) {
            case 'jpeg':
            case 'jpg':
                imagejpeg($imageResource, $filepath, 85);
                break;
            case 'png':
                imagepng($imageResource, $filepath, 8);
                break;
            case 'gif':
                imagegif($imageResource, $filepath);
                break;
            case 'webp':
                imagewebp($imageResource, $filepath, 85);
                break;
        }
        imagedestroy($imageResource);
    }
}
