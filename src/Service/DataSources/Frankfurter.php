<?php

namespace App\Service\DataSources;

use App\Entity\Asset;
use App\Entity\AssetPrice;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Download historical exchange rates from frankfurter.dev.
 */
class Frankfurter implements DataSourceInterface
{
    private const API_URL = 'https://api.frankfurter.dev/v2/rates';

    public function __construct(
        private HttpClientInterface $client
    ) {
    }

    public function isAvailable(): bool
    {
        return true;
    }

    public function getName(): string
    {
        return 'Frankfurter';
    }

    public static function ParseDatasourceString(?string $datasource): ?array
    {
        if (!$datasource) {
            return null;
        }

        if (preg_match('/^FR\/(?<base>[A-Z]{3})(?<quote>[A-Z]{3})?$/i', $datasource, $matches)) {
            return [
                'provider' => 'frankfurter',
                'base' => strtoupper($matches['base']),
                'quote' => strtoupper($matches['quote'] ?? 'USD'),
            ];
        }

        $config = json_decode($datasource, true);
        if (!is_array($config)
            || !isset($config['provider'], $config['base'])
            || !in_array($config['provider'], ['frankfurter', 'FR'], true)
            || !is_string($config['base'])
            || !preg_match('/^[A-Z]{3}$/i', $config['base'])
        ) {
            return null;
        }

        $quote = $config['quote'] ?? 'USD';
        if (!is_string($quote) || !preg_match('/^[A-Z]{3}$/i', $quote)) {
            return null;
        }

        $parsedConfig = [
            'provider' => 'frankfurter',
            'base' => strtoupper($config['base']),
            'quote' => strtoupper($quote),
        ];
        if (isset($config['scale'])) {
            $scale = $config['scale'];
            if ((!is_string($scale) && !is_int($scale) && !is_float($scale))
                || !is_numeric($scale)
                || (is_float($scale) && !is_finite($scale))
            ) {
                return null;
            }
            $parsedConfig['scale'] = $scale;
        }

        return $parsedConfig;
    }

    public function supports(Asset $asset): bool
    {
        $config = self::ParseDatasourceString($asset->getPriceDataSource());

        return $config !== null && $config['quote'] === $asset->getCurrency();
    }

    public function getPrices(Asset $asset, \DateTimeInterface $startdate, \DateTimeInterface $enddate): array
    {
        $config = self::ParseDatasourceString($asset->getPriceDataSource());
        if ($config === null) {
            throw new \RuntimeException('Datasource not supported');
        }
        if ($config['quote'] !== $asset->getCurrency()) {
            throw new \RuntimeException(
                'Currency mismatch. Expected ' . $asset->getCurrency() . ' and received ' . $config['quote']
            );
        }
        $scale = isset($config['scale']) ? DecimalNormalizer::normalize((string) $config['scale']) : null;

        $response = $this->client->request('GET', self::API_URL, [
            'query' => [
                'from' => $startdate->format('Y-m-d'),
                'to' => $enddate->format('Y-m-d'),
                'base' => $config['base'],
                'quotes' => $config['quote'],
            ],
        ]);
        if ($response->getStatusCode() !== 200) {
            throw new \RuntimeException('Failed to retrieve prices (Error code ' . $response->getStatusCode() . ')');
        }

        $contentType = $response->getHeaders()['content-type'][0] ?? '';
        if (!str_starts_with($contentType, 'application/json')) {
            throw new \RuntimeException('Unexpected content type: ' . $contentType);
        }

        $data = json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($data) || !array_is_list($data)) {
            throw new \RuntimeException('Unexpected Frankfurter response format');
        }

        $prices = [];
        foreach ($data as $row) {
            if (!is_array($row)
                || !isset($row['date'], $row['base'], $row['quote'], $row['rate'])
                || !is_string($row['date'])
                || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $row['date'])
                || $row['base'] !== $config['base']
                || $row['quote'] !== $config['quote']
                || !is_numeric($row['rate'])
                || !is_finite((float) $row['rate'])
                || (float) $row['rate'] <= 0
            ) {
                throw new \RuntimeException('Found line with invalid format: ' . json_encode($row));
            }

            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $row['date'], new \DateTimeZone('UTC'));
            $dateErrors = \DateTimeImmutable::getLastErrors();
            if ($date === false
                || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
            ) {
                throw new \RuntimeException('Found line with invalid date: ' . $row['date']);
            }

            $dateString = $date->format('Y-m-d');
            if ($dateString < $startdate->format('Y-m-d') || $dateString > $enddate->format('Y-m-d')) {
                continue;
            }

            $rate = $scale === null ? (string) $row['rate'] : bcmul((string) $row['rate'], $scale, 4);
            $price = new AssetPrice();
            $price->setAsset($asset);
            $price->setDate($date);
            $price->setOHLC($rate, $rate, $rate, $rate);
            $price->setVolume(0);

            $prices[] = $price;
        }

        return $prices;
    }
}
