<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;

class AttachmentController extends Controller
{
    private const MAX_ATTACHMENTS_PER_TASK = 4;
    private const MAX_STORAGE_BYTES = 50 * 1024 * 1024; // 50MB
    private const IMAGE_MAX_WIDTH = 1920;
    private const IMAGE_QUALITY = 80;

    /**
     * List all attachments for a given task.
     */
    public function index(Task $task): JsonResponse
    {
        if ($task->user_id !== auth()->id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json($task->attachments);
    }

    /**
     * Upload a new attachment for a task, with image compression.
     */
    public function store(Request $request, Task $task): JsonResponse
    {
        if ($task->user_id !== auth()->id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($task->attachments()->count() >= self::MAX_ATTACHMENTS_PER_TASK) {
            return response()->json([
                'message' => 'Maximum attachment limit of ' . self::MAX_ATTACHMENTS_PER_TASK . ' per task reached.'
            ], 422);
        }

        $request->validate([
            'file' => 'required|file|mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx|max:3072'
        ]);

        $file = $request->file('file');
        $mimeType = $file->getMimeType();

        // Check user storage quota
        $userStorageUsed = auth()->user()->attachments()->sum('size');

        if (($userStorageUsed + $file->getSize()) > self::MAX_STORAGE_BYTES) {
            $usedMB = number_format($userStorageUsed / 1048576, 2);
            return response()->json([
                'message' => "Storage limit reached. You have used {$usedMB}MB out of 50MB available."
            ], 422);
        }

        $extension = $file->getClientOriginalExtension();
        $storedFilename = Str::uuid() . '.' . $extension;

        $isImage = in_array($mimeType, ['image/jpeg', 'image/jpg', 'image/png', 'image/webp']);

        if ($isImage) {
            try {
                $image = Image::read($file->getPathname());

                if ($image->width() > self::IMAGE_MAX_WIDTH) {
                    $image->scale(width: self::IMAGE_MAX_WIDTH);
                }

                // Convert to JPG to save storage space
                $storedFilename = Str::uuid() . '.jpg';
                $mimeType = 'image/jpeg';
                $path = 'attachments/' . $storedFilename;

                // Ensure the directory exists
                Storage::disk('public')->makeDirectory('attachments');

                // Save with compression
                $fullPath = Storage::disk('public')->path($path);
                $image->toJpeg(quality: self::IMAGE_QUALITY)->save($fullPath);

                $fileSize = filesize($fullPath);

            } catch (\Exception $e) {
                // Fallback: store original file without compression
                $path = $file->storeAs('attachments', $storedFilename, 'public');
                $fileSize = $file->getSize();
            }
        } else {
            $path = $file->storeAs('attachments', $storedFilename, 'public');
            $fileSize = $file->getSize();
        }

        $attachment = Attachment::create([
            'task_id'           => $task->id,
            'user_id'           => auth()->id(),
            'original_filename' => $file->getClientOriginalName(),
            'stored_filename'   => $storedFilename,
            'mime_type'         => $mimeType,
            'size'              => $fileSize,
            'path'              => $path,
        ]);

        return response()->json($attachment, 201);
    }

    /**
     * Download an attachment by its original filename.
     */
    public function download(Attachment $attachment): Response|JsonResponse
    {
        if ($attachment->task->user_id !== auth()->id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if (!Storage::disk('public')->exists($attachment->path)) {
            return response()->json(['message' => 'File not found'], 404);
        }

        return Storage::disk('public')->download($attachment->path, $attachment->original_filename);
    }

    /**
     * Delete an attachment and its physical file from storage.
     */
    public function destroy(Attachment $attachment): JsonResponse
    {
        if ($attachment->task->user_id !== auth()->id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if (Storage::disk('public')->exists($attachment->path)) {
            Storage::disk('public')->delete($attachment->path);
        }

        $attachment->delete();

        return response()->json(['message' => 'Attachment deleted successfully']);
    }
}
