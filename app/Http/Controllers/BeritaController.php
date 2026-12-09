<?php

namespace App\Http\Controllers;

use App\Support\SekolahAktif;
use App\Berita;
use App\BeritaMedia;
use App\Kategori;
use App\Support\DataTableResponse;
use App\Support\Html;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class BeritaController extends Controller
{
    public const MAKS_FOTO = 20;
    public const MAKS_VIDEO_FILE = 3;
    public const MAKS_VIDEO_URL = 5;

    // ---------------------------------------------------------------- admin & guru

    public function index(): View
    {
        return view('berita.index');
    }

    public function data(Request $request): JsonResponse
    {
        $user = auth()->user();
        $query = Berita::query()->with('kategori:id,kategori_nama');

        // Admin melihat semua berita; guru hanya berita tulisannya sendiri.
        if ($user->panel !== 'admin') {
            $query->where('author', $user->name);
        }

        return DataTableResponse::make(
            $request,
            $query,
            searchable: ['berita_judul', 'author'],
            orderable: ['berita_judul', 'author', 'berita_views', 'created_at'],
            map: fn (Berita $berita) => [
                'id' => $berita->id,
                'slug' => $berita->berita_slug,
                'gambar_url' => $berita->gambar_url,
                'berita_judul' => $berita->berita_judul,
                'kategori' => $berita->kategori?->kategori_nama ?? '-',
                'author' => $berita->author,
                'berita_views' => $berita->berita_views,
                'tanggal' => $berita->created_at?->translatedFormat('d M Y') ?? '-',
            ],
            searchRelations: ['kategori' => ['kategori_nama']],
        );
    }

    public function create(): View
    {
        return view('berita.form', ['berita' => null, 'kategori' => Kategori::orderBy('kategori_nama')->get(['id', 'kategori_nama'])]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);

        $berita = new Berita($data);
        $berita->berita_isi = Html::clean($data['berita_isi']);
        $berita->author = auth()->user()->name;
        $berita->berita_gambar = $this->storeImage($request);
        $berita->save();
        $this->simpanMedia($request, $berita);

        return response()->json([
            'message' => 'Berita berhasil dipublikasikan.',
            'redirect' => route(auth()->user()->panel.'/berita'),
        ], 201);
    }

    public function edit(Berita $berita): View
    {
        $this->authorizeOwner($berita);

        return view('berita.form', ['berita' => $berita->load('media'), 'kategori' => Kategori::orderBy('kategori_nama')->get(['id', 'kategori_nama'])]);
    }

    public function update(Request $request, Berita $berita): JsonResponse
    {
        $this->authorizeOwner($berita);
        $data = $this->validated($request);
        $data['berita_isi'] = Html::clean($data['berita_isi']);

        if ($image = $this->storeImage($request)) {
            $this->deleteImage($berita);
            $data['berita_gambar'] = $image;
        }

        $berita->update($data);
        $this->hapusMedia($berita, (array) $request->input('hapus_media', []));
        $this->simpanMedia($request, $berita);

        return response()->json([
            'message' => 'Berita berhasil diperbarui.',
            'redirect' => route(auth()->user()->panel.'/berita'),
        ]);
    }

    public function destroy(Berita $berita): JsonResponse
    {
        $this->authorizeOwner($berita);

        $this->deleteImage($berita);
        $this->hapusMedia($berita, $berita->media()->pluck('id')->all());
        $berita->delete();

        return response()->json(['message' => 'Berita berhasil dihapus.']);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'berita_judul' => ['required', 'string', 'max:100'],
            'kategori_id' => ['required', 'integer', SekolahAktif::ada('kategori')],
            'berita_isi' => ['required', 'string'],
            'berita_gambar' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'foto' => ['nullable', 'array', 'max:'.self::MAKS_FOTO],
            'foto.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'video_file' => ['nullable', 'array', 'max:'.self::MAKS_VIDEO_FILE],
            'video_file.*' => ['file', 'mimes:mp4,webm', 'max:51200'],
            'video_url' => ['nullable', 'array', 'max:'.self::MAKS_VIDEO_URL],
            'video_url.*' => ['nullable', 'string', 'max:255', fn ($a, $v, $gagal) => $v && BeritaMedia::embedDari($v) === null ? $gagal('Tautan video harus dari YouTube atau Vimeo.') : null],
            'hapus_media' => ['nullable', 'array'],
            'hapus_media.*' => ['integer'],
        ], [
            'foto.max' => 'Maksimal '.self::MAKS_FOTO.' foto tambahan.',
            'foto.*.max' => 'Setiap foto maksimal 4 MB.',
            'foto.*.mimes' => 'Foto harus berformat JPG, PNG, atau WEBP.',
            'video_file.max' => 'Maksimal '.self::MAKS_VIDEO_FILE.' video unggahan.',
            'video_file.*.max' => 'Setiap video maksimal 50 MB. Untuk video lebih besar, tempel tautan YouTube.',
            'video_file.*.mimes' => 'Video harus berformat MP4 atau WEBM.',
            'video_url.max' => 'Maksimal '.self::MAKS_VIDEO_URL.' tautan video.',
        ], [
            'berita_judul' => 'judul',
            'kategori_id' => 'kategori',
            'berita_isi' => 'isi berita',
            'berita_gambar' => 'gambar',
        ]);

        return Arr::only($data, ['berita_judul', 'kategori_id', 'berita_isi']);
    }

    /** Simpan foto/video tambahan yang baru dikirim, melanjutkan urutan yang sudah ada. */
    private function simpanMedia(Request $request, Berita $berita): void
    {
        $urutan = (int) $berita->media()->max('urutan');
        $tambah = function (string $jenis, array $nilai) use ($berita, &$urutan) {
            BeritaMedia::create(['berita_id' => $berita->id, 'jenis' => $jenis, 'urutan' => ++$urutan] + $nilai);
        };

        foreach ((array) $request->file('foto', []) as $file) {
            $tambah('foto', ['file' => $this->simpanBerkas($file)]);
        }
        foreach ((array) $request->file('video_file', []) as $file) {
            $tambah('video', ['file' => $this->simpanBerkas($file)]);
        }
        foreach (array_unique(array_filter(array_map('trim', (array) $request->input('video_url', [])))) as $url) {
            $tambah('video', ['url' => $url]);
        }
    }

    private function simpanBerkas($file): string
    {
        $nama = Str::random(24).'.'.$file->extension();
        $file->move(public_path(BeritaMedia::DIR), $nama);

        return $nama;
    }

    /** @param array<int, int|string> $ids hanya media milik berita ini yang dihapus */
    private function hapusMedia(Berita $berita, array $ids): void
    {
        foreach ($berita->media()->whereIn('id', array_map('intval', $ids))->get() as $m) {
            if ($m->path() && File::isFile($m->path())) {
                File::delete($m->path());
            }
            $m->delete();
        }
    }

    /** Guru hanya boleh mengubah/menghapus berita miliknya; admin boleh semuanya. */
    private function authorizeOwner(Berita $berita): void
    {
        $user = auth()->user();
        abort_unless($user->punyaPeran('admin') || $berita->author === $user->name, 403);
    }

    private function storeImage(Request $request): ?string
    {
        if (! $request->hasFile('berita_gambar')) {
            return null;
        }

        $file = $request->file('berita_gambar');
        $name = Str::random(24).'.'.$file->extension();
        $file->move(public_path(Berita::IMAGE_DIR), $name);

        return $name;
    }

    private function deleteImage(Berita $berita): void
    {
        foreach ($berita->gambarPaths() as $path) {
            if (File::isFile($path)) {
                File::delete($path);
            }
        }
    }
}
