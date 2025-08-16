<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\UserDrug;
use Illuminate\Support\Facades\Http;

class UserDrugTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->token = $this->user->createToken('test_token')->plainTextToken;
    }

    protected function withAuthHeader()
    {
        return $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ]);
    }

    /** @test */
    public function a_user_can_add_a_drug_to_their_list()
    {
        $rxcui = '1124';
        $mockDrugName = 'Ibuprofen';
        $mockIngredient = 'Ibuprofen';
        $mockDosageForm = 'Tablet';

        Http::fake([
            "https://rxnav.nlm.nih.gov/REST/rxcui/{$rxcui}/status.json*" => Http::response([
                'rxcuiStatus' => [
                    'rxcui' => $rxcui,
                ],
            ], 200),
            "https://rxnav.nlm.nih.gov/REST/rxcui/{$rxcui}/historystatus.json*" => Http::response([
                'rxcuiStatusHistory' => [
                    'definitionalFeatures' => [
                        'ingredientAndStrength' => [
                            ['baseName' => $mockIngredient],
                        ],
                        'doseFormGroupConcept' => [
                            ['doseFormGroupName' => $mockDosageForm],
                        ],
                    ],
                    'conceptStatus' => [
                        'minConcept' => [
                            'name' => $mockDrugName,
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->withAuthHeader()->postJson('/api/drugs', [
            'rxcui' => $rxcui,
        ]);

        $response->assertStatus(201)
                 ->assertJson(['message' => 'Drug added to your list successfully.']);

        $this->assertDatabaseHas('user_drugs', [
            'user_id' => $this->user->id,
            'rxcui' => $rxcui,
            'drug_name' => $mockDrugName,
        ]);
    }

    /** @test */
    public function a_user_cannot_add_an_invalid_rxcui()
    {
        $invalidRxcui = 'invalid_rxcui';

        Http::fake([
            "https://rxnav.nlm.nih.gov/REST/rxcui/{$invalidRxcui}/status.json*" => Http::response([
                'rxcuiStatus' => [
                    'rxcui' => null,
                ],
            ], 200),
        ]);

        $response = $this->withAuthHeader()->postJson('/api/drugs', [
            'rxcui' => $invalidRxcui,
        ]);

        $response->assertStatus(400)
                 ->assertJson(['message' => 'Invalid RxCUI provided.']);
    }

    /** @test */
    public function a_user_cannot_add_a_drug_that_already_exists_in_their_list()
    {
        $rxcui = '1124';
        UserDrug::create([
            'user_id' => $this->user->id,
            'rxcui' => $rxcui,
            'drug_name' => 'Test Drug',
            'ingredient_base_names' => [],
            'dosage_forms' => [],
        ]);

        Http::fake([
            "https://rxnav.nlm.nih.gov/REST/rxcui/{$rxcui}/status.json*" => Http::response([
                'rxcuiStatus' => [
                    'rxcui' => $rxcui,
                ],
            ], 200),
        ]);

        $response = $this->withAuthHeader()->postJson('/api/drugs', [
            'rxcui' => $rxcui,
        ]);

        $response->assertStatus(409)
                 ->assertJson(['message' => 'Drug already in your list.']);
    }

    /** @test */
    public function a_user_can_delete_a_drug_from_their_list()
    {
        $rxcui = '1124';
        UserDrug::create([
            'user_id' => $this->user->id,
            'rxcui' => $rxcui,
            'drug_name' => 'Test Drug',
            'ingredient_base_names' => [],
            'dosage_forms' => [],
        ]);

        $response = $this->withAuthHeader()->deleteJson('/api/drugs', [
            'rxcui' => $rxcui,
        ]);

        $response->assertStatus(200)
                 ->assertJson(['message' => 'Drug removed from your list successfully.']);

        $this->assertDatabaseMissing('user_drugs', [
            'user_id' => $this->user->id,
            'rxcui' => $rxcui,
        ]);
    }

    /** @test */
    public function a_user_cannot_delete_a_drug_not_in_their_list()
    {
        $rxcui = '9999'; // Non-existent RxCUI

        $response = $this->withAuthHeader()->deleteJson('/api/drugs', [
            'rxcui' => $rxcui,
        ]);

        $response->assertStatus(404)
                 ->assertJson(['message' => 'Drug not found in your list.']);
    }

    /** @test */
    public function a_user_can_retrieve_their_list_of_drugs()
    {
        $drug1 = UserDrug::create([
            'user_id' => $this->user->id,
            'rxcui' => '1124',
            'drug_name' => 'Drug A',
            'ingredient_base_names' => ['Ingredient A'],
            'dosage_forms' => ['Form A'],
        ]);

        $drug2 = UserDrug::create([
            'user_id' => $this->user->id,
            'rxcui' => '5678',
            'drug_name' => 'Drug B',
            'ingredient_base_names' => ['Ingredient B'],
            'dosage_forms' => ['Form B'],
        ]);

        // Create a drug for another user to ensure isolation
        $anotherUser = User::factory()->create();
        UserDrug::create([
            'user_id' => $anotherUser->id,
            'rxcui' => '9999',
            'drug_name' => 'Drug C',
            'ingredient_base_names' => ['Ingredient C'],
            'dosage_forms' => ['Form C'],
        ]);

        $response = $this->withAuthHeader()->getJson('/api/drugs');

        $response->assertStatus(200)
                 ->assertJsonCount(2)
                 ->assertJson([[
                     'rxcui' => $drug1->rxcui,
                     'drug_name' => $drug1->drug_name,
                 ],
                 [
                     'rxcui' => $drug2->rxcui,
                     'drug_name' => $drug2->drug_name,
                 ]]);
    }

    /** @test */
    public function unauthenticated_user_cannot_access_private_drug_endpoints()
    {
        $response = $this->postJson('/api/drugs', ['rxcui' => '1234']);
        $response->assertStatus(401);

        $response = $this->deleteJson('/api/drugs', ['rxcui' => '1234']);
        $response->assertStatus(401);

        $response = $this->getJson('/api/drugs');
        $response->assertStatus(401);
    }
}
