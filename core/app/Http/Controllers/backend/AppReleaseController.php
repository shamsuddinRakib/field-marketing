<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\backend\AppRelease;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class AppReleaseController extends Controller
{
    private const MAX_APK_BYTES = 262144000; // 250 MB

    public function index()
    {
        $latestRelease = AppRelease::where('is_active', true)->latest('id')->first()
            ?? AppRelease::latest('id')->first();

        $latestDownloadUrl = route('app-releases.download-latest');

        return view('backend.modules.app_releases.index', compact('latestRelease', 'latestDownloadUrl'));
    }

    public function listAjax()
    {
        $releases = AppRelease::with('uploader:id,name')
            ->latest('id')
            ->get();

        $data = $releases->map(function (AppRelease $rel, int $idx) {
            return [
                'sl'             => $idx + 1,
                'id'             => $rel->id,
                'app_name'       => $rel->app_name,
                'version_name'   => $rel->version_name,
                'version_code'   => $rel->version_code,
                'file_name'      => $rel->file_name,
                'formatted_size' => $rel->formattedSize(),
                'short_code'     => $rel->short_code,
                'short_url'      => $rel->shortUrl(),
                'release_notes'  => $rel->release_notes,
                'is_active'      => (bool) $rel->is_active,
                'download_count' => (int) $rel->download_count,
                'uploader_name'  => $rel->uploader?->name ?? 'System',
                'created_at'     => $rel->created_at ? $rel->created_at->format('d M Y, h:i A') : '—',
                'activate_url'   => route('app-releases.activate', $rel->id),
                'delete_url'     => route('app-releases.destroy', $rel->id),
            ];
        })->values();

        return response()->json([
            'ok'   => true,
            'data' => $data,
        ]);
    }

    public function uploadChunk(Request $request)
    {
        $validated = $request->validate([
            'upload_id'    => ['required', 'string', 'regex:/^[a-zA-Z0-9_-]{8,64}$/'],
            'chunk_index'  => ['required', 'integer', 'min:0'],
            'total_chunks' => ['required', 'integer', 'min:1', 'max:500'],
            'chunk'        => ['required', 'file', 'max:5120'],
        ]);

        $chunkDir = storage_path('app/temp_apk_chunks/' . $validated['upload_id']);
        if (!File::isDirectory($chunkDir)) {
            File::makeDirectory($chunkDir, 0755, true);
        }

        $chunkPath = $chunkDir . DIRECTORY_SEPARATOR . 'chunk_' . $validated['chunk_index'];
        File::put($chunkPath, File::get($request->file('chunk')->getRealPath()));

        return response()->json([
            'ok'          => true,
            'chunk_index' => (int) $validated['chunk_index'],
        ]);
    }

    public function finalizeUpload(Request $request)
    {
        $validated = $request->validate([
            'upload_id'     => ['required', 'string', 'regex:/^[a-zA-Z0-9_-]{8,64}$/'],
            'total_chunks'  => ['required', 'integer', 'min:1', 'max:500'],
            'file_name'     => ['required', 'string', 'max:255'],
            'app_name'      => ['required', 'string', 'max:150'],
            'version_name'  => ['required', 'string', 'max:50'],
            'version_code'  => ['required', 'string', 'max:50'],
            'release_notes' => ['nullable', 'string', 'max:5000'],
            'is_active'     => ['nullable', 'boolean'],
            'notify_mrs'    => ['nullable', 'boolean'],
        ]);

        $origName = basename($validated['file_name']);
        if (!str_ends_with(strtolower($origName), '.apk')) {
            return response()->json(['ok' => false, 'msg' => 'Only .apk files are allowed.'], 422);
        }

        $chunkDir    = storage_path('app/temp_apk_chunks/' . $validated['upload_id']);
        $totalChunks = (int) $validated['total_chunks'];

        for ($i = 0; $i < $totalChunks; $i++) {
            if (!File::exists($chunkDir . DIRECTORY_SEPARATOR . 'chunk_' . $i)) {
                return response()->json(['ok' => false, 'msg' => "Missing upload chunk #{$i}. Please retry."], 422);
            }
        }

        $destDir = storage_path('app/app_releases');
        if (!File::isDirectory($destDir)) {
            File::makeDirectory($destDir, 0755, true);
        }

        $safeSlug   = Str::slug(pathinfo($origName, PATHINFO_FILENAME)) ?: 'app';
        $storedName = $safeSlug . '_v' . Str::slug($validated['version_name']) . '_' . time() . '.apk';
        $relPath    = 'app_releases/' . $storedName;
        $fullPath   = storage_path('app/' . $relPath);

        $out = fopen($fullPath, 'wb');
        if (!$out) {
            return response()->json(['ok' => false, 'msg' => 'Unable to create destination APK file.'], 500);
        }

        try {
            $totalBytes = 0;
            for ($i = 0; $i < $totalChunks; $i++) {
                $cPath = $chunkDir . DIRECTORY_SEPARATOR . 'chunk_' . $i;
                $in    = fopen($cPath, 'rb');
                if ($in) {
                    while (!feof($in)) {
                        $buf = fread($in, 65536);
                        if ($buf !== false && $buf !== '') {
                            $totalBytes += strlen($buf);
                            if ($totalBytes > self::MAX_APK_BYTES) {
                                fclose($in);
                                fclose($out);
                                File::delete($fullPath);
                                File::deleteDirectory($chunkDir);
                                return response()->json(['ok' => false, 'msg' => 'APK size exceeds maximum 250 MB limit.'], 422);
                            }
                            fwrite($out, $buf);
                        }
                    }
                    fclose($in);
                }
            }
        } finally {
            if (is_resource($out)) {
                fclose($out);
            }
        }

        File::deleteDirectory($chunkDir);

        $isActive  = $request->boolean('is_active', true);
        $notifyMrs = $request->boolean('notify_mrs', true);

        $release = DB::transaction(function () use ($validated, $origName, $relPath, $totalBytes, $isActive) {
            if ($isActive) {
                AppRelease::where('is_active', true)->update(['is_active' => false]);
            }

            return AppRelease::create([
                'app_name'      => trim($validated['app_name']),
                'version_name'  => trim($validated['version_name']),
                'version_code'  => trim($validated['version_code']),
                'file_name'     => $origName,
                'file_path'     => $relPath,
                'file_size'     => $totalBytes,
                'short_code'    => $this->generateUniqueShortCode(),
                'release_notes' => $validated['release_notes'] ?? null,
                'is_active'     => $isActive,
                'download_count' => 0,
                'uploaded_by'   => auth()->id(),
            ]);
        });

        if ($notifyMrs) {
            $noteSnippet = trim((string) ($release->release_notes ?? ''));
            $msg = "New update {$release->version_name} ({$release->formattedSize()}) is available. Download: {$release->shortUrl()}";
            if ($noteSnippet !== '') {
                $msg .= "\nNotes: " . Str::limit($noteSnippet, 180);
            }

            // mr latest apk download notification
            NotificationService::sendSafe([
                'title'        => "App Update Available: {$release->app_name} {$release->version_name}",
                'message'      => $msg,
                'category'     => 'app_update',
                'priority'     => 'important',
                'audience'     => 'all_mrs',
                'reference_id' => $release->id,
                'action_url'   => route('app-releases.download-latest'),
                'created_by'   => auth()->id(),
            ]);
        }

        return response()->json([
            'ok'        => true,
            'msg'       => 'APK uploaded successfully.',
            'short_url' => $release->shortUrl(),
            'release'   => $release,
        ]);
    }

    public function activate(AppRelease $appRelease)
    {
        DB::transaction(function () use ($appRelease) {
            AppRelease::where('is_active', true)->update(['is_active' => false]);
            $appRelease->update(['is_active' => true]);
        });

        return response()->json(['ok' => true, 'msg' => "Version {$appRelease->version_name} set as active."]);
    }

    public function destroy(AppRelease $appRelease)
    {
        $fullPath = storage_path('app/' . $appRelease->file_path);
        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }
        $appRelease->delete();

        return response()->json(['ok' => true, 'msg' => 'App release deleted.']);
    }

    public function downloadLatest()
    {
        $release = AppRelease::where('is_active', true)->latest('id')->first()
            ?? AppRelease::latest('id')->first();

        if (!$release) {
            abort(404, 'No app release is available for download.');
        }

        return $this->streamReleaseFile($release);
    }

    public function downloadByCode(string $shortCode)
    {
        $release = AppRelease::where('short_code', $shortCode)->firstOrFail();

        return $this->streamReleaseFile($release);
    }

    private function streamReleaseFile(AppRelease $release)
    {
        $fullPath = storage_path('app/' . $release->file_path);
        if (!File::exists($fullPath)) {
            abort(404, 'APK file not found on server.');
        }

        $release->increment('download_count');

        return response()->download($fullPath, $release->file_name, [
            'Content-Type' => 'application/vnd.android.package-archive',
        ]);
    }

    private function generateUniqueShortCode(): string
    {
        do {
            $code = Str::lower(Str::random(7));
        } while (AppRelease::where('short_code', $code)->exists());

        return $code;
    }
}
