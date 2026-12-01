<?php

namespace App\Http\Controllers;

use App\Models\Pengumuman;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;

class AdminPengumumanController extends Controller
{
    public function index(): View
    {
        $pengumuman = Pengumuman::query()
            ->with('admin')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.pengumuman.index', compact('pengumuman'));
    }

    public function create(): View
    {
        return view('admin.pengumuman.form', [
            'pengumuman' => new Pengumuman,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedData($request);
        $media = $validated['media'] ?? null;
        unset($validated['media']);

        if ($media instanceof UploadedFile) {
            $validated = [...$validated, ...$this->storeMedia($media)];
        }

        try {
            $request->user()->pengumuman()->create($validated);
        } catch (QueryException $exception) {
            $this->deleteMedia($validated['media_path'] ?? null);

            throw $exception;
        }

        return redirect()
            ->route('admin.pengumuman.index')
            ->with('success', 'Pengumuman berhasil dibuat.');
    }

    public function edit(Pengumuman $pengumuman): View
    {
        return view('admin.pengumuman.form', compact('pengumuman'));
    }

    public function update(Request $request, Pengumuman $pengumuman): RedirectResponse
    {
        $validated = $this->validatedData($request);
        $media = $validated['media'] ?? null;
        unset($validated['media']);
        $mediaPathLama = $pengumuman->media_path;
        $mediaPathBaru = null;

        if ($media instanceof UploadedFile) {
            $mediaAttributes = $this->storeMedia($media);
            $mediaPathBaru = $mediaAttributes['media_path'];
            $validated = [...$validated, ...$mediaAttributes];
        }

        try {
            if (! $pengumuman->update($validated)) {
                $this->deleteMedia($mediaPathBaru);

                throw new RuntimeException('Pengumuman gagal diperbarui.');
            }
        } catch (QueryException $exception) {
            $this->deleteMedia($mediaPathBaru);

            throw $exception;
        }

        if ($mediaPathBaru !== null && $mediaPathLama !== $mediaPathBaru) {
            $this->deleteMedia($mediaPathLama);
        }

        return redirect()
            ->route('admin.pengumuman.index')
            ->with('success', 'Pengumuman berhasil diperbarui.');
    }

    public function destroy(Pengumuman $pengumuman): RedirectResponse
    {
        $mediaPath = $pengumuman->media_path;

        if (! $pengumuman->delete()) {
            throw new RuntimeException('Pengumuman gagal dihapus.');
        }

        $this->deleteMedia($mediaPath);

        return redirect()
            ->route('admin.pengumuman.index')
            ->with('success', 'Pengumuman berhasil dihapus.');
    }

    /**
     * @return array{judul: string, isi: string, media?: UploadedFile}
     */
    private function validatedData(Request $request): array
    {
        return $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'isi' => ['required', 'string', 'max:20000'],
            'media' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,webp,gif,mp4,webm,mov',
                'max:20480',
            ],
        ]);
    }

    /**
     * @return array{media_path: string, media_mime_type: string}
     */
    private function storeMedia(UploadedFile $media): array
    {
        $mediaPath = $media->store('pengumuman', 'public');

        if (! \is_string($mediaPath)) {
            throw new RuntimeException('Media pengumuman gagal disimpan.');
        }

        $mimeType = $media->getMimeType();

        if (! \is_string($mimeType)) {
            $this->deleteMedia($mediaPath);

            throw new RuntimeException('Jenis media pengumuman tidak dapat dikenali.');
        }

        return [
            'media_path' => $mediaPath,
            'media_mime_type' => $mimeType,
        ];
    }

    private function deleteMedia(?string $mediaPath): void
    {
        $disk = Storage::disk('public');

        if ($mediaPath === null || ! $disk->exists($mediaPath)) {
            return;
        }

        if (! $disk->delete($mediaPath)) {
            throw new RuntimeException('Media pengumuman gagal dihapus.');
        }
    }
}
