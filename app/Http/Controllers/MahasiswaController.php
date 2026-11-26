<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Models\Prestasi;
use Illuminate\Http\UploadedFile;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class MahasiswaController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'prestasi' => ['nullable', 'string', 'max:255'],
        ]);
        $prestasi = $filters['prestasi'] ?? '';
        $hasExactPrestasi = $prestasi !== ''
            && Prestasi::where('nama_prestasi', $prestasi)->exists();

        $mahasiswa = Mahasiswa::query()
            ->with('prestasis')
            ->when($prestasi !== '', function ($query) use ($prestasi, $hasExactPrestasi) {
                $query->whereHas('prestasis', function ($prestasiQuery) use ($prestasi, $hasExactPrestasi) {
                    if ($hasExactPrestasi) {
                        $prestasiQuery->where('nama_prestasi', $prestasi);
                    } else {
                        $prestasiQuery->where('nama_prestasi', 'like', '%'.$prestasi.'%');
                    }
                });
            })
            ->orderBy('nama')
            ->paginate(5)
            ->withQueryString();

        return view('app', [
            'page' => [
                'name' => 'mahasiswa.index',
                'success' => session('success'),
                'filter' => $prestasi,
                'prestasiOptions' => Prestasi::query()->orderBy('nama_prestasi')->pluck('nama_prestasi')->unique()->values(),
                'mahasiswa' => $mahasiswa->getCollection()->map(fn (Mahasiswa $mhs) => [
                    'id' => $mhs->id,
                    'nama' => $mhs->nama,
                    'nim' => $mhs->nim,
                    'email' => $mhs->email,
                    'bio' => html_entity_decode(strip_tags($mhs->bio ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'fotoUrl' => $this->photoUrl($mhs->foto),
                    'prestasis' => $mhs->prestasis->pluck('nama_prestasi'),
                ])->values(),
                'pagination' => $this->pagination($mahasiswa),
                'old' => old(),
                'errors' => session('errors')?->getBag('default')->messages() ?? [],
                'csrfToken' => csrf_token(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nim' => ['required', 'numeric', 'unique:mahasiswas,nim'],
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:mahasiswas,email'],
            'bio' => ['nullable', 'string'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        if ($request->hasFile('foto')) {
            $data['foto'] = $this->storePhoto($request->file('foto'));
        }

        Mahasiswa::create($data);

        return redirect()->route('mahasiswa.index')->with('success', 'Data mahasiswa berhasil ditambahkan.');
    }

    public function edit(Mahasiswa $mahasiswa)
    {
        return view('app', [
            'page' => [
                'name' => 'mahasiswa.edit',
                'mahasiswa' => [
                    'id' => $mahasiswa->id,
                    'nama' => $mahasiswa->nama,
                    'nim' => $mahasiswa->nim,
                    'email' => $mahasiswa->email,
                    'bio' => $mahasiswa->bio,
                    'fotoUrl' => $this->photoUrl($mahasiswa->foto),
                ],
                'old' => old(),
                'errors' => session('errors')?->getBag('default')->messages() ?? [],
                'csrfToken' => csrf_token(),
            ],
        ]);
    }

    public function update(Request $request, Mahasiswa $mahasiswa)
    {
        $data = $request->validate([
            'nim' => ['required', 'numeric', Rule::unique('mahasiswas', 'nim')->ignore($mahasiswa->id)],
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('mahasiswas', 'email')->ignore($mahasiswa->id)],
            'bio' => ['nullable', 'string'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        $fotoLama = $mahasiswa->foto;
        if ($request->hasFile('foto')) {
            $data['foto'] = $this->storePhoto($request->file('foto'));
        }

        $mahasiswa->update($data);
        if (isset($data['foto']) && $fotoLama !== $data['foto']) {
            $this->deletePhoto($fotoLama);
        }

        return redirect()->route('mahasiswa.index')->with('success', 'Data mahasiswa berhasil diperbarui.');
    }

    public function destroy(Mahasiswa $mahasiswa)
    {
        $foto = $mahasiswa->foto;
        $mahasiswa->delete();
        $this->deletePhoto($foto);

        return redirect()->route('mahasiswa.index')->with('success', 'Data mahasiswa berhasil dihapus.');
    }

    private function storePhoto(UploadedFile $photo): string
    {
        $path = $photo->store('mahasiswa', 'public');
        if ($path === false) {
            throw new RuntimeException('Foto mahasiswa gagal disimpan.');
        }

        return $path;
    }

    private function deletePhoto(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path) && !Storage::disk('public')->delete($path)) {
            throw new RuntimeException('Foto mahasiswa lama gagal dihapus.');
        }
    }

    private function photoUrl(?string $path): ?string
    {
        if (!$path || !Storage::disk('public')->exists($path)) {
            return null;
        }

        $encodedPath = implode('/', array_map('rawurlencode', explode('/', ltrim($path, '/'))));

        return '/storage/'.$encodedPath;
    }

    private function pagination($paginator): array
    {
        return [
            'currentPage' => $paginator->currentPage(),
            'lastPage' => $paginator->lastPage(),
            'previousPageUrl' => $paginator->previousPageUrl(),
            'nextPageUrl' => $paginator->nextPageUrl(),
            'from' => $paginator->firstItem(),
            'to' => $paginator->lastItem(),
            'total' => $paginator->total(),
        ];
    }
}
