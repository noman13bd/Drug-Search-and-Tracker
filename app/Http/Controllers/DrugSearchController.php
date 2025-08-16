<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class DrugSearchController extends Controller
{
    private $rxnormApiBaseUrl = 'https://rxnav.nlm.nih.gov/REST';

    public function search(Request $request)
    {
        $request->validate([
            'drug_name' => 'required|string|min:1',
        ]);

        $drugName = $request->input('drug_name');
        $results = [];

        // Cache key for getDrugs endpoint
        $getDrugsCacheKey = 'rxnorm_get_drugs_' . md5($drugName);
        $drugs = Cache::remember($getDrugsCacheKey, 60 * 60 * 24, function () use ($drugName) {
            $response = Http::get("{$this->rxnormApiBaseUrl}/drugs.json", [
                'name' => $drugName,
                'tty' => 'SBD',
            ]);
            return $response->json();
        });

        if (isset($drugs['drugGroup']['conceptGroup'])) {
            $conceptGroup = collect($drugs['drugGroup']['conceptGroup']);
            $sbdConcepts = $conceptGroup->where('tty', 'SBD')->first();

            if ($sbdConcepts && isset($sbdConcepts['conceptProperties'])) {
                $top5Drugs = collect($sbdConcepts['conceptProperties'])->take(5);

                foreach ($top5Drugs as $drug) {
                    $rxcui = $drug['rxcui'];
                    $drugName = $drug['name'];

                    $ingredientBaseNames = [];
                    $dosageForms = [];

                    // Cache key for getRxcuiHistoryStatus endpoint
                    $historyCacheKey = 'rxnorm_history_status_' . $rxcui;
                    $historyData = Cache::remember($historyCacheKey, 60 * 60 * 24, function () use ($rxcui) {
                        $historyResponse = Http::get("{$this->rxnormApiBaseUrl}/rxcui/{$rxcui}/historystatus.json");
                        return $historyResponse->json();
                    });

                    if (isset($historyData['rxcuiStatusHistory']['definitionalFeatures'])) {
                        $definitionalFeatures = $historyData['rxcuiStatusHistory']['definitionalFeatures'];

                        // Fetch baseName under ingredientAndStrength
                        if (isset($definitionalFeatures['ingredientAndStrength'])) {
                            foreach ($definitionalFeatures['ingredientAndStrength'] as $ingredient) {
                                if (isset($ingredient['baseName'])) {
                                    $ingredientBaseNames[] = $ingredient['baseName'];
                                }
                            }
                        }

                        // Fetch doseFormGroupName from doseFormGroupConcept
                        if (isset($definitionalFeatures['doseFormGroupConcept'])) {
                            foreach ($definitionalFeatures['doseFormGroupConcept'] as $doseForm) {
                                if (isset($doseForm['doseFormGroupName'])) {
                                    $dosageForms[] = $doseForm['doseFormGroupName'];
                                }
                            }
                        }
                    }

                    $results[] = [
                        'rxcui' => $rxcui,
                        'drug_name' => $drugName,
                        'ingredient_base_names' => array_unique($ingredientBaseNames),
                        'dosage_forms' => array_unique($dosageForms),
                    ];
                }
            }
        }

        return response()->json($results);
    }
}