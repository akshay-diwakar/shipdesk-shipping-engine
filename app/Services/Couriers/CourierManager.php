<?php

namespace App\Services\Couriers;

use App\Services\Couriers\Adapters\CourierAAdapter;
use App\Services\Couriers\Adapters\CourierBAdapter;
use App\Services\Couriers\Adapters\CourierCAdapter;
use App\Services\Couriers\Contracts\CourierInterface;
use InvalidArgumentException;

class CourierManager
{
    /**
     * Cache of resolved adapter instances.
     *
     * @var array<string, CourierInterface>
     */
    protected array $adapters = [];

    /**
     * Map of identifier to adapter class.
     */
    protected array $map = [
        'courier-a' => CourierAAdapter::class,
        'courier-b' => CourierBAdapter::class,
        'courier-c' => CourierCAdapter::class,
    ];

    /**
     * Get adapter by identifier.
     */
    public function getCourier(string $identifier): CourierInterface
    {
        $normalized = strtolower(trim($identifier));

        if (! isset($this->map[$normalized])) {
            throw new InvalidArgumentException("Courier '{$identifier}' is not supported.");
        }

        return $this->adapters[$normalized] ??= app($this->map[$normalized]);
    }

    /**
     * Get all registered courier adapters.
     *
     * @return array<string, CourierInterface>
     */
    public function all(): array
    {
        $all = [];
        foreach (array_keys($this->map) as $id) {
            $all[$id] = $this->getCourier($id);
        }

        return $all;
    }

    /**
     * Get all supported identifiers.
     *
     * @return list<string>
     */
    public function getSupportedIdentifiers(): array
    {
        return array_keys($this->map);
    }
}
