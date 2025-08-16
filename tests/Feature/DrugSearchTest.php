<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class DrugSearchTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        // Clear cache before each test to ensure fresh state
        Cache::flush();
    }

    /** @test */
    public function it_can_search_for_drugs_and_return_correct_format()
    {
        $drugName = 'ibuprofen';
        $mockRxcui = '1124';
        $mockDrugName = 'Ibuprofen';
        $mockIngredient = 'Ibuprofen';
        $mockDosageForm = 'Tablet';

        // Mock getDrugs API call
        Http::fake([
            'https://rxnav.nlm.nih.gov/REST/drugs.json*' => Http::response([
                'drugGroup' => [
                    'conceptGroup' => [
                        [
                            'tty' => 'SBD',
                            'conceptProperties' => [
                                [
                                    'rxcui' => $mockRxcui,
                                    'name' => $mockDrugName,
                                    'tty' => 'SBD',
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),

            // Mock getRxcuiHistoryStatus API call
            "https://rxnav.nlm.nih.gov/REST/rxcui/{$mockRxcui}/historystatus.json*" => Http::response([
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

        $response = $this->getJson("/api/search?drug_name={$drugName}");

        $response->assertStatus(200)
                 ->assertJsonCount(1)
                 ->assertJson([[
                     'rxcui' => $mockRxcui,
                     'drug_name' => $mockDrugName,
                     'ingredient_base_names' => [$mockIngredient],
                     'dosage_forms' => [$mockDosageForm],
                 ]]);

        // Assert that the cache was used for subsequent calls
        $this->assertTrue(Cache::has('rxnorm_get_drugs_' . md5($drugName)));
        $this->assertTrue(Cache::has('rxnorm_history_status_' . $mockRxcui));
    }

    /** @test */
    public function it_returns_validation_error_if_drug_name_is_missing()
    {
        $response = $this->getJson('/api/search');

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['drug_name']);
    }

    /** @test */
    public function it_rate_limits_public_search_endpoint()
    {
        // Make 10 requests, which is the limit per minute
        for ($i = 0; $i < 10; $i++) {
            $this->getJson('/api/search?drug_name=test');
        }

        // The 11th request should be rate limited
        $response = $this->getJson('/api/search?drug_name=test');

        $response->assertStatus(429);
    }
}
