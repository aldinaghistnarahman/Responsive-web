<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MahasiswaPhotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_mahasiswa_photo_is_stored_and_displayed_from_public_disk(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        $this->post('/mahasiswa', [
            'nama' => 'Alya Putri',
            'nim' => '6501',
            'email' => 'alya-photo@example.test',
            'bio' => '<p>Bio mahasiswa.</p>',
            'foto' => UploadedFile::fake()->create('alya.png', 1, 'image/png'),
        ])->assertRedirect('/mahasiswa');

        $mahasiswa = Mahasiswa::where('email', 'alya-photo@example.test')->firstOrFail();
        $this->assertNotEmpty($mahasiswa->foto);
        Storage::disk('public')->assertExists($mahasiswa->foto);

        $this->get('/mahasiswa')
            ->assertOk()
            ->assertViewHas('page', fn (array $page) => $page['mahasiswa'][0]['fotoUrl'] === '/storage/'.$mahasiswa->foto
                && $page['mahasiswa'][0]['bio'] === 'Bio mahasiswa.');

        $this->get('/mahasiswa/'.$mahasiswa->id.'/edit')
            ->assertOk()
            ->assertViewHas('page', fn (array $page) => $page['mahasiswa']['fotoUrl'] === '/storage/'.$mahasiswa->foto);
    }

    public function test_replacing_mahasiswa_photo_deletes_the_previous_file(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());
        $oldPhoto = UploadedFile::fake()->create('old.png', 1, 'image/png')->store('mahasiswa', 'public');
        $mahasiswa = Mahasiswa::create([
            'nama' => 'Alya Putri',
            'nim' => '6501',
            'email' => 'alya-replace@example.test',
            'foto' => $oldPhoto,
        ]);

        $this->put('/mahasiswa/'.$mahasiswa->id, [
            'nama' => 'Alya Putri',
            'nim' => '6501',
            'email' => 'alya-replace@example.test',
            'foto' => UploadedFile::fake()->create('new.png', 1, 'image/png'),
        ])->assertRedirect('/mahasiswa');

        $newPhoto = $mahasiswa->fresh()->foto;
        $this->assertNotSame($oldPhoto, $newPhoto);
        Storage::disk('public')->assertMissing($oldPhoto);
        Storage::disk('public')->assertExists($newPhoto);
    }
}
