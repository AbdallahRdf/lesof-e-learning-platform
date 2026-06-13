<?php

namespace App\Services\Cmi;

class CmiHashService
{
    /**
     * Generates the hash of the parameters.
     *
     * @param  array<string, mixed>  $parameters
     * @param  string  $storeKey
     * @return string
     */
    public function generate(array $parameters, string $storeKey): string
    {
        $plainText = $this->buildPlainText($parameters, $storeKey);

        return base64_encode(hash('sha256', $plainText, true));
    }

    /**
     * Verifies the hash of the parameters.
     *
     * @param  array<string, mixed>  $parameters
     * @param  string  $storeKey
     * @param  string|null  $incomingHash
     * @return bool
     */
    public function verify(array $parameters, string $storeKey, ?string $incomingHash = null): bool
    {
        $incomingHash = $incomingHash ?? ($parameters['HASH'] ?? $parameters['hash'] ?? null);

        if (!is_string($incomingHash) || $incomingHash === '') {
            return false;
        }

        $calculatedHash = $this->generate($parameters, $storeKey);

        return hash_equals($incomingHash, $calculatedHash);
    }

    /**
     * Builds the plain text for the hash generation.
     *
     * @param  array<string, mixed>  $parameters
     * @param  string  $storeKey
     * @return string
     */
    private function buildPlainText(array $parameters, string $storeKey): string
    {
        $keys = array_keys($parameters);
        natcasesort($keys);

        $plainText = '';

        foreach ($keys as $key) {
            if (in_array(strtolower((string) $key), ['hash', 'encoding'], true)) {
                continue;
            }

            $value = $this->normalizeCallbackValue((string) $parameters[$key]);
            $plainText .= $this->escapeValue($value) . '|';
        }

        return $plainText . $this->escapeValue($storeKey);
    }

    /**
     * Normalizes the callback value by trimming the value and decoding HTML entities.
     *
     * @param  string  $value
     * @return string
     */
    private function normalizeCallbackValue(string $value): string
    {
        return trim(html_entity_decode(
            preg_replace("/\n$/", '', $value) ?? '',
            ENT_QUOTES,
            'UTF-8'
        ));
    }

    /**
     * Escapes the value by replacing | with \| and \ with \\.
     *
     * @param  string  $value
     * @return string
     */
    private function escapeValue(string $value): string
    {
        return str_replace('|', '\\|', str_replace('\\', '\\\\', trim($value)));
    }
}
