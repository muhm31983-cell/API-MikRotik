<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiService
{
    protected $apiKey;
    protected $model = 'gemini-3.5-flash';

    public function __construct()
    {
        $this->apiKey = config('services.gemini.key');
    }

    public function isConfigured(): bool
    {
        return !empty($this->apiKey);
    }

    /**
     * Generate content from Gemini using the Interactions API (or fallback).
     * Returns a decoded JSON array from the model's text response.
     */
    public function generateJson(string $prompt): array
    {
        @set_time_limit(180);

        if (!$this->isConfigured()) {
            throw new Exception(
                "Gemini API Key belum dikonfigurasi di file .env atau config/services.php."
            );
        }

        $url = "https://generativelanguage.googleapis.com/v1beta/interactions";

        try {
            $response = Http::withoutVerifying()
                ->timeout(90)
                ->withHeaders([
                    'Content-Type'   => 'application/json',
                    'x-goog-api-key' => $this->apiKey,
                ])
                ->post($url, [
                    'model' => "models/{$this->model}",
                    'input' => "Respond with valid JSON only, no markdown fences.\n\n" . $prompt,
                ]);

            if ($response->failed()) {
                $errorMsg = $response->json('error.message') ?? $response->body();
                Log::error("Gemini API Request Failed: " . $errorMsg);
                throw new Exception("Gemini API Error: " . $errorMsg);
            }

            $result = $response->json();

            // Extract text from any known response structure
            $text = $this->extractText($result);

            if (empty($text)) {
                Log::error("Gemini empty response body: " . json_encode($result));
                throw new Exception("Gemini API mengembalikan response kosong.");
            }

            // Strip markdown code fences if present
            $cleanText = preg_replace('/^```(?:json)?\s*/i', '', trim($text));
            $cleanText = preg_replace('/```\s*$/', '', $cleanText);
            $cleanText = trim($cleanText);

            // If text still contains extra characters outside JSON, extract between first { and last }
            $firstBrace = strpos($cleanText, '{');
            $lastBrace = strrpos($cleanText, '}');
            if ($firstBrace !== false && $lastBrace !== false && $lastBrace > $firstBrace) {
                $cleanText = substr($cleanText, $firstBrace, $lastBrace - $firstBrace + 1);
            }

            $decoded = json_decode($cleanText, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                Log::error("Failed to decode JSON from Gemini: " . $cleanText);
                throw new Exception("Format JSON dari Gemini tidak valid: " . json_last_error_msg());
            }

            return $decoded;

        } catch (Exception $e) {
            Log::error("GeminiService Exception: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Try all known Gemini response structures to extract text.
     */
    protected function extractText(array $result): string
    {
        // 1. Interactions API: 'steps' array with 'model_output' or 'thought'
        if (!empty($result['steps']) && is_array($result['steps'])) {
            foreach ($result['steps'] as $step) {
                // Model output step
                if (isset($step['content']) && is_array($step['content'])) {
                    foreach ($step['content'] as $item) {
                        if (isset($item['text']) && is_string($item['text']) && trim($item['text']) !== '') {
                            return $item['text'];
                        }
                    }
                }
                if (isset($step['text']) && is_string($step['text']) && trim($step['text']) !== '') {
                    return $step['text'];
                }
                if (isset($step['output']) && is_string($step['output']) && trim($step['output']) !== '') {
                    return $step['output'];
                }
            }
        }

        // 2. Interactions API: 'output' as plain string
        if (isset($result['output']) && is_string($result['output'])) {
            return $result['output'];
        }

        // 3. Interactions API: 'output' as object with 'text'
        if (isset($result['output']['text']) && is_string($result['output']['text'])) {
            return $result['output']['text'];
        }

        // 4. Interactions API: 'outputs' array
        if (isset($result['outputs']) && is_array($result['outputs'])) {
            foreach ($result['outputs'] as $out) {
                if (isset($out['text'])) return $out['text'];
                if (is_string($out))      return $out;
            }
        }

        // 5. GenerateContent API: 'candidates' with 'content.parts'
        if (isset($result['candidates'][0]['content']['parts'][0]['text'])) {
            return $result['candidates'][0]['content']['parts'][0]['text'];
        }

        // 6. Fallback: 'text' at root
        if (isset($result['text']) && is_string($result['text'])) {
            return $result['text'];
        }

        return '';
    }
}
