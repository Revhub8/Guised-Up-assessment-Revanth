<?php

namespace App\Services;

use App\Exceptions\EmbeddingServiceException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Throwable;

class EmbeddingClient
{
    /**
     * @throws EmbeddingServiceException
     */
    public function embed(string $text): EmbeddingResult
    {
        try {
            $response = Http::acceptJson()
                ->asJson()
                ->timeout((float) config('embedding.timeout_seconds'))
                ->post(rtrim((string) config('embedding.url'), '/').'/embed', [
                    'text' => $text,
                ]);

            if (! $response->successful()) {
                throw new EmbeddingServiceException(
                    "Embedding service returned HTTP {$response->status()}."
                );
            }

            $payload = $response->json();

            if (! is_array($payload)) {
                throw new EmbeddingServiceException('Embedding service returned invalid JSON.');
            }

            return $this->validatedResult($payload);
        } catch (EmbeddingServiceException $exception) {
            throw $exception;
        } catch (ConnectionException $exception) {
            throw new EmbeddingServiceException(
                'Unable to connect to the embedding service.',
                previous: $exception,
            );
        } catch (Throwable $exception) {
            throw new EmbeddingServiceException(
                'Unexpected embedding service failure.',
                previous: $exception,
            );
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     *
     * @throws EmbeddingServiceException
     */
    private function validatedResult(array $payload): EmbeddingResult
    {
        $expectedDimensions = (int) config('embedding.expected_dimensions');
        $expectedModel = (string) config('embedding.expected_model');
        $expectedDriver = (string) config('embedding.expected_driver');
        $embedding = $payload['embedding'] ?? null;

        if (! is_array($embedding) || count($embedding) !== $expectedDimensions) {
            throw new EmbeddingServiceException(
                "Embedding must contain exactly {$expectedDimensions} values."
            );
        }

        if (($payload['dimensions'] ?? null) !== $expectedDimensions) {
            throw new EmbeddingServiceException('Embedding dimension metadata does not match.');
        }

        if (($payload['model'] ?? null) !== $expectedModel) {
            throw new EmbeddingServiceException('Embedding model metadata does not match.');
        }

        if (($payload['driver'] ?? null) !== $expectedDriver) {
            throw new EmbeddingServiceException('Embedding driver metadata does not match.');
        }

        $values = [];

        foreach ($embedding as $value) {
            if ((! is_int($value) && ! is_float($value)) || ! is_finite((float) $value)) {
                throw new EmbeddingServiceException('Embedding contains an invalid numeric value.');
            }

            $values[] = (float) $value;
        }

        return new EmbeddingResult($values, $expectedModel, $expectedDriver);
    }
}
