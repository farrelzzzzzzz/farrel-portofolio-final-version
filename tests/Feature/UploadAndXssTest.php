<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Magazine;
use App\Models\Project;
use Illuminate\Support\Facades\Storage;

class UploadAndXssTest extends SecureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->admin);
    }

    private function cert(array $extra = []): array
    {
        return $extra + ['title' => 'T', 'issuer' => 'I'];
    }

    public function test_certificate_rejects_dangerous_or_fake_files(): void
    {
        $bad = [
            ['image' => $this->realFile('a.php', '<?php echo 1;')],
            ['image' => $this->realFile('a.png', '<?php echo 1;')],
            ['image' => $this->png('a.php')],
            ['image' => $this->realFile('a.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>')],
            ['image' => 'javascript:alert(1)'],
            ['pdf_file' => $this->realFile('a.pdf', '<html><script>alert(1)</script></html>')],
            ['pdf_file' => $this->pdf('a.php')],
            ['pdf_file' => \Illuminate\Http\UploadedFile::fake()->create('a.pdf', 122881, 'application/pdf')],
            ['credential_url' => 'javascript:alert(1)'],
        ];
        foreach ($bad as $case) {
            $this->post('/admin/certificates', $this->cert($case))->assertSessionHasErrors(array_key_first($case));
        }
        $this->assertDatabaseCount('certificates', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_certificate_accepts_valid_files_and_url_with_random_names(): void
    {
        $this->post('/admin/certificates', $this->cert(['image' => $this->png('nama asli.png'), 'pdf_file' => $this->pdf('<x>.pdf')]))
            ->assertSessionHasNoErrors();
        $this->post('/admin/certificates', $this->cert(['image' => 'https://images.example.test/a.jpg']))
            ->assertSessionHasNoErrors();
        $files = Storage::disk('public')->allFiles();
        $this->assertCount(2, $files);
        foreach ($files as $file) {
            $this->assertMatchesRegularExpression('#^certificates/[A-Za-z0-9]{40}\.(png|pdf)$#', $file);
        }
    }

    public function test_model_upload_rejects_executables(): void
    {
        foreach (['x.php', 'x.phtml', 'x.PHP', 'x.php.jpg', '.htaccess'] as $name) {
            $this->post('/admin/projects', ['title' => 'x', 'category' => '3D Design', 'status' => 'Draft',
                'model_file' => $this->realFile($name, '<?php echo 1;')])->assertSessionHasErrors('model_file');
        }
        $this->assertDatabaseCount('projects', 0);
    }

    public function test_project_upload_and_replace_with_all_file_types(): void
    {
        $video = fn () => $this->realFile('v.mp4', file_get_contents(base_path('public/videos/mech-drone.mp4')));
        $form = ['title' => 'Lengkap', 'category' => '3D Design', 'status' => 'Published'];

        $this->post('/admin/projects', $form + ['thumbnail' => $this->png(), 'pdf_file' => $this->pdf(),
            'video_file' => $video(), 'model_file' => $this->realFile('Model Saya.obj', 'v 0 0 0')])->assertSessionHasNoErrors();
        $project = Project::first();
        $this->assertCount(4, Storage::disk('public')->allFiles());
        foreach (['thumbnail', 'pdf_file', 'video_file', 'model_file'] as $field) {
            Storage::disk('public')->assertExists(\Illuminate\Support\Str::after($project->$field, 'storage/'));
        }
        $this->assertSame([$project->thumbnail], $project->gallery);

        $this->put("/admin/projects/{$project->id}", $form + ['thumbnail' => $this->png(), 'video_file' => $video()])
            ->assertSessionHasNoErrors();
        $this->assertNotSame($project->thumbnail, $project->fresh()->thumbnail);
        $this->assertSame($project->model_file, $project->fresh()->model_file);

        $this->delete("/admin/projects/{$project->id}");
        $this->assertDatabaseCount('projects', 0);
    }

    public function test_replace_saves_new_file_before_removing_old_one(): void
    {
        $this->post('/admin/magazines', ['title' => 'M', 'pdf' => $this->pdf()]);
        $magazine = Magazine::first();
        $old = $magazine->pdf_path;

        // Simulasikan database gagal saat update
        Magazine::updating(fn () => throw new \RuntimeException('db gagal'));
        $this->put("/admin/magazines/{$magazine->id}", ['title' => 'M2', 'pdf' => $this->pdf()])->assertStatus(500);

        $this->assertSame([$old], Storage::disk('public')->allFiles());
        $this->assertSame($old, $magazine->fresh()->pdf_path);
    }

    public function test_successful_replace_and_delete_clean_up(): void
    {
        $this->post('/admin/certificates', $this->cert(['pdf_file' => $this->pdf()]));
        $certificate = Certificate::first();
        $old = $certificate->pdf_file;
        $this->put("/admin/certificates/{$certificate->id}", $this->cert(['pdf_file' => $this->pdf()]))->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($old);
        $this->assertCount(1, Storage::disk('public')->allFiles());
        $this->delete("/admin/certificates/{$certificate->id}");
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_stored_xss_payloads_are_neutralised(): void
    {
        $payload = '"><img src=x onerror=alert(1)></script><script>alert(2)</script>';
        $project = Project::create([
            'title' => $payload, 'slug' => 'xss', 'category' => '3D Design', 'status' => 'Published',
            'description' => $payload, 'short_description' => $payload,
            'model_file' => 'https://example.test/";alert(3);//</script>.obj',
            'figma_url' => 'javascript:alert(4)', 'canva_url' => 'javascript:alert(5)',
        ]);
        Certificate::create(['title' => $payload, 'issuer' => $payload, 'credential_url' => 'javascript:alert(6)',
            'pdf_file' => "a');alert(7);('.pdf"]);

        foreach (['/', "/project/{$project->slug}", '/certificates', '/admin/dashboard',
            "/admin/projects/{$project->id}/edit"] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringNotContainsString('<img src=x onerror', $html, $url);
            $this->assertStringNotContainsString('<script>alert(2)', $html, $url);
            $this->assertStringNotContainsString('";alert(3)', $html, $url);
            $this->assertStringNotContainsString('javascript:alert', $html, $url);
            $this->assertStringNotContainsString("');alert(7)", $html, $url);
        }
    }
}
