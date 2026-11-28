<?php

namespace Tests\Feature;

use App\Models\GreenCoffeeLot;
use App\Models\MainCompany;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GreenCoffeeAttachmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_lot_accepts_multiple_files_and_serves_each_in_the_expected_format(): void
    {
        Storage::fake('local');
        $company = $this->company('99999999999999');
        $user = $this->stockUser($company, 'green_coffee_full');
        $lot = $this->lot($user);
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO5Wn1sAAAAASUVORK5CYII=');

        $this->actingAs($user)
            ->post(route('estoque.attach', $lot), [
                'files' => [
                    UploadedFile::fake()->createWithContent('foto.png', $png),
                    UploadedFile::fake()->createWithContent('laudo.txt', 'Laudo de teste'),
                ],
            ], ['Accept' => 'application/json'])
            ->assertNoContent();

        [$report, $photo] = $lot->attachments()->get();
        Storage::disk('local')->assertExists([$report->file_path, $photo->file_path]);

        $this->get(route('estoque.attachments', $lot))
            ->assertOk()
            ->assertSeeInOrder(['laudo.txt', 'foto.png'])
            ->assertSee($photo->created_at->toIso8601String());

        $this->get(route('estoque.attachment.show', $photo))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('Content-Disposition', 'inline; filename=foto.png');

        $this->get(route('estoque.attachment.show', $report))
            ->assertDownload('laudo.txt');

        $this->get(route('estoque.attachment.show', ['id' => $photo->id, 'download' => 1]))
            ->assertDownload('foto.png');
    }

    public function test_old_files_are_available_to_viewers_of_the_owning_company(): void
    {
        Storage::fake('public');
        $company = $this->company('99999999999999');
        $owner = $this->stockUser($company, 'green_coffee_full');
        $viewer = $this->stockUser($company, 'green_coffee_view');
        $lot = $this->lot($owner);
        $path = 'attachments/legacy.txt';
        Storage::disk('public')->put($path, 'Arquivo antigo');
        $file = $lot->attachments()->create([
            'main_company_id' => $company->id,
            'file_name' => 'antigo.txt',
            'file_path' => $path,
        ]);

        $this->actingAs($viewer)->get(route('estoque.attachment.show', $file))->assertDownload('antigo.txt');
        $this->deleteJson(route('estoque.attachment.destroy', $file))->assertForbidden();
        $this->get(route('estoque.attachments', $lot))->assertOk()->assertDontSee('lotAttachmentFiles');

        $otherCompany = $this->company('88888888888888');
        $unrelatedUser = $this->stockUser($otherCompany, 'green_coffee_full');
        $this->actingAs($unrelatedUser)->get(route('estoque.attachment.show', $file))->assertNotFound();
        $this->get(route('estoque.attachments', $lot))->assertNotFound();

        $this->actingAs($owner)->deleteJson(route('estoque.attachment.destroy', $file))->assertNoContent();
        Storage::disk('public')->assertMissing($path);
    }

    private function company(string $cnpj): MainCompany
    {
        return MainCompany::create(['name' => 'Empresa de teste', 'cnpj' => $cnpj, 'mod_stock' => true]);
    }

    private function stockUser(MainCompany $company, string $permission): User
    {
        $profile = $company->profiles()->create(['name' => $permission, 'permissions' => [$permission => true]]);

        return $company->users()->create([
            'name' => 'Usuário de estoque',
            'username' => $permission,
            'profile_id' => $profile->id,
            'password' => bcrypt('test'),
            'is_active' => true,
        ]);
    }

    private function lot(User $user): GreenCoffeeLot
    {
        return $user->greenCoffeeLots()->create([
            'main_company_id' => $user->main_company_id,
            'reference' => 'LOTE-DE-TESTE',
            'origin' => 'Fazenda de teste',
            'quantity_bags' => 1,
            'unit_weight' => 60,
            'total_weight' => 60,
        ]);
    }
}
