<?php

namespace Tests\Feature;

use App\Models\Buku;
use App\Models\Kategori;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KatalogFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $pembaca;
    private Kategori $pemrograman;
    private Kategori $basisData;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'Mahasiswa Praktikum',
            'email' => 'mahasiswa@example.test',
            'role' => 'admin',
        ]);

        $this->pembaca = User::factory()->create([
            'name' => 'Pembaca Uji',
            'email' => 'pembaca@example.test',
            'role' => 'pembaca',
        ]);

        $this->pemrograman = Kategori::create(['nama' => 'Pemrograman']);
        $this->basisData = Kategori::create(['nama' => 'Basis Data']);

        Buku::create([
            'kode' => 'BK001',
            'judul' => 'Dasar PHP',
            'kategori_id' => $this->pemrograman->id,
        ]);

        Buku::create([
            'kode' => 'BK002',
            'judul' => 'Belajar Laravel',
            'kategori_id' => $this->pemrograman->id,
        ]);
    }

    public function test_guest_redirected_to_login(): void
    {
        $this->get('/buku')->assertRedirect('/login');
    }

    public function test_admin_cari_laravel_menampilkan_bk002_dan_kolom_aksi(): void
    {
        $response = $this->actingAs($this->admin)->get('/buku?cari=Laravel');

        $response->assertStatus(200);
        $response->assertSee('BK002');
        $response->assertDontSee('BK001');
        $response->assertSee('Tambah Buku');
        $response->assertSee('<th>Aksi</th>', false);
        $response->assertSee('Ubah');
        $response->assertSee('Hapus');
    }

    public function test_pembaca_cari_laravel_menampilkan_bk002_tanpa_kolom_aksi(): void
    {
        $response = $this->actingAs($this->pembaca)->get('/buku?cari=Laravel');

        $response->assertStatus(200);
        $response->assertSee('BK002');
        $response->assertDontSee('BK001');
        $response->assertDontSee('Tambah Buku');
        $response->assertDontSee('<th>Aksi</th>', false);
    }

    public function test_filter_kategori_pemrograman_menampilkan_bk001_dan_bk002(): void
    {
        $response = $this->actingAs($this->pembaca)->get('/buku?kategori_id=' . $this->pemrograman->id);

        $response->assertStatus(200);
        $response->assertSee('BK001');
        $response->assertSee('BK002');
    }

    public function test_cari_tidak_ada_menampilkan_pesan_kosong(): void
    {
        $response = $this->actingAs($this->pembaca)->get('/buku?cari=TidakAda');

        $response->assertStatus(200);
        $response->assertSee('Buku tidak ditemukan.');
    }

    public function test_filter_kosong_menampilkan_semua_buku(): void
    {
        $response = $this->actingAs($this->admin)->get('/buku?cari=&kategori_id=');

        $response->assertStatus(200);
        $response->assertSee('BK001');
        $response->assertSee('BK002');
    }

    public function test_filter_tidak_valid_ditolak_validasi(): void
    {
        $responseKategori = $this->actingAs($this->admin)
            ->from('/buku')
            ->get('/buku?kategori_id=999');
        $responseKategori->assertRedirect('/buku');
        $responseKategori->assertSessionHasErrors('kategori_id');

        $responseCari = $this->actingAs($this->admin)
            ->from('/buku')
            ->get('/buku?cari=' . str_repeat('a', 101));
        $responseCari->assertRedirect('/buku');
        $responseCari->assertSessionHasErrors('cari');
    }

    public function test_pencarian_tag_html_di_escape_dengan_aman(): void
    {
        $response = $this->actingAs($this->admin)->get('/buku?cari=' . urlencode('<b>'));

        $response->assertStatus(200);
        $response->assertSee('value="&lt;b&gt;"', false);
        $response->assertSee('Buku tidak ditemukan.');
    }

    public function test_pembaca_dilarang_mengakses_create_dan_post_buku(): void
    {
        $this->actingAs($this->pembaca)->get('/buku/create')->assertStatus(403);

        $this->actingAs($this->pembaca)->post('/buku', [
            'kode' => 'BK003',
            'judul' => 'Buku Ilegal',
            'kategori_id' => $this->pemrograman->id,
        ])->assertStatus(403);

        $this->assertDatabaseCount('bukus', 2);
    }

    public function test_admin_crud_dan_validasi_duplikat_berfungsi(): void
    {
        $this->actingAs($this->admin)->post('/buku', [
            'kode' => 'BK003',
            'judul' => 'Pengantar SQL',
            'kategori_id' => $this->basisData->id,
        ])->assertRedirect('/buku');

        $this->assertDatabaseHas('bukus', [
            'kode' => 'BK003',
            'judul' => 'Pengantar SQL',
            'kategori_id' => $this->basisData->id,
        ]);

        // Uji duplikat kode BK001
        $this->actingAs($this->admin)->from('/buku/create')->post('/buku', [
            'kode' => 'BK001',
            'judul' => 'Duplikat',
            'kategori_id' => $this->pemrograman->id,
        ])->assertSessionHasErrors('kode');

        $buku = Buku::where('kode', 'BK003')->firstOrFail();

        // Uji update
        $this->actingAs($this->admin)->put('/buku/' . $buku->id, [
            'kode' => 'BK003',
            'judul' => 'Dasar SQL',
            'kategori_id' => $this->basisData->id,
        ])->assertRedirect('/buku');

        $this->assertDatabaseHas('bukus', ['id' => $buku->id, 'judul' => 'Dasar SQL']);

        // Uji delete
        $this->actingAs($this->admin)->delete('/buku/' . $buku->id)->assertRedirect('/buku');
        $this->assertDatabaseMissing('bukus', ['id' => $buku->id]);
    }
}
