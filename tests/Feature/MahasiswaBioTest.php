<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MahasiswaBioTest extends TestCase
{
    use RefreshDatabase;

    public function test_mahasiswa_bio_can_be_created_and_updated(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/mahasiswa', [
            'nama' => 'Alya Putri',
            'nim' => '5501',
            'email' => 'alya@example.test',
            'bio' => 'Mahasiswa pecinta astronomi.',
        ])->assertRedirect('/mahasiswa');

        $mahasiswa = Mahasiswa::where('email', 'alya@example.test')->firstOrFail();
        $this->assertSame('Mahasiswa pecinta astronomi.', $mahasiswa->bio);

        $this->put('/mahasiswa/'.$mahasiswa->id, [
            'nama' => 'Alya Putri',
            'nim' => '5501',
            'email' => 'alya@example.test',
            'bio' => 'Aktif di klub astronomi.',
        ])->assertRedirect('/mahasiswa');

        $this->assertDatabaseHas('mahasiswas', [
            'id' => $mahasiswa->id,
            'bio' => 'Aktif di klub astronomi.',
        ]);
    }

    public function test_mahasiswa_edit_page_includes_saved_bio(): void
    {
        $this->actingAs(User::factory()->create());
        $mahasiswa = Mahasiswa::create([
            'nama' => 'Alya Putri',
            'nim' => '5501',
            'email' => 'alya@example.test',
            'bio' => 'Bio yang sudah tersimpan.',
        ]);

        $this->get('/mahasiswa/'.$mahasiswa->id.'/edit')
            ->assertOk()
            ->assertViewHas('page', fn (array $page) => $page['mahasiswa']['bio'] === 'Bio yang sudah tersimpan.');
    }
}
