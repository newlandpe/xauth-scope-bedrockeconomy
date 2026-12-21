<?php

/*
 *
 * This program is free software: you can redistribute and/or modify
 * it under the terms of the CSSM Unlimited License v2.0.
 *
 * This license permits unlimited use, modification, and distribution
 * for any purpose while maintaining authorship attribution.
 *
 * The software is provided "as is" without warranty of any kind.
 *
 * @author Serhii Cherneha
 * @link https://chernega.eu.org/
 *
 */

declare(strict_types=1);

namespace ChernegaSergiy\XAuthScope\BedrockEconomy;

use ChernegaSergiy\XAuth\Domain\Event\FetchScopesEvent;
use Closure;
use cooldogedev\BedrockEconomy\api\BedrockEconomyAPI;
use cooldogedev\BedrockEconomy\BedrockEconomy;
use cooldogedev\BedrockEconomy\currency\Currency;
use cooldogedev\BedrockEconomy\database\cache\CacheEntry;
use cooldogedev\BedrockEconomy\database\cache\GlobalCache;
use pocketmine\event\Listener;

use function count;
use function is_numeric;

final class ScopeListener implements Listener {

    public function __construct(
        private readonly ScopeConfig $config,
    ) {}

    public function onFetchScopes(FetchScopesEvent $event): void {
        $bedrockEconomy = BedrockEconomy::getInstance();
        if (!$bedrockEconomy->isReady()) {
            return;
        }

        /** @var array<string, "economy"|"balance"|"position"> $requestedScopes */
        $requestedScopes = [];
        if ($this->config->economyEnabled && $event->hasRequestedScope($this->config->economyScope)) {
            $requestedScopes[$this->config->economyScope] = "economy";
        }
        if ($this->config->balanceEnabled && $event->hasRequestedScope($this->config->balanceScope)) {
            $requestedScopes[$this->config->balanceScope] = "balance";
        }
        if ($this->config->positionEnabled && $event->hasRequestedScope($this->config->positionScope)) {
            $requestedScopes[$this->config->positionScope] = "position";
        }

        if ($requestedScopes === []) {
            return;
        }

        $currency = $bedrockEconomy->getCurrency();
        $username = $event->getUsername();

        $cached = GlobalCache::ONLINE()->get($username);
        if ($cached instanceof CacheEntry) {
            $values = $this->buildValues($cached->amount, $cached->decimals, $cached->position, $currency);
            foreach ($requestedScopes as $scopeName => $kind) {
                $event->setScopeValue($scopeName, $values[$kind]);
            }
            return;
        }

        $player = $event->getPlayer();
        $xuid = ($player !== null && $player->getXuid() !== "") ? $player->getXuid() : "__xauth_no_xuid__";

        $expected = count($requestedScopes);
        /** @var array<string, Closure(mixed): void> $callbacks */
        $callbacks = [];
        $started = false;

        $dispatch = function () use ($xuid, $username, $currency, &$callbacks, &$started): void {
            if ($started) {
                return;
            }
            $started = true;

            BedrockEconomyAPI::CLOSURE()->get(
                xuid: $xuid,
                username: $username,
                onSuccess: function (array $result) use ($currency, &$callbacks): void {
                    $rawAmount = $result["amount"] ?? 0;
                    $rawDecimals = $result["decimals"] ?? 0;
                    $rawPosition = $result["position"] ?? 0;

                    $amount = is_numeric($rawAmount) ? (int) $rawAmount : 0;
                    $decimals = is_numeric($rawDecimals) ? (int) $rawDecimals : 0;
                    $position = is_numeric($rawPosition) ? (int) $rawPosition : 0;

                    $values = $this->buildValues($amount, $decimals, $position, $currency);
                    foreach ($callbacks as $kind => $resolve) {
                        $resolve($values[$kind]);
                    }
                },
                onError: static function () use (&$callbacks): void {
                    foreach ($callbacks as $resolve) {
                        $resolve(null);
                    }
                },
            );
        };

        foreach ($requestedScopes as $scopeName => $kind) {
            $event->resolveScopeAsync($scopeName, static function (Closure $resolve) use ($kind, $expected, &$callbacks, $dispatch): void {
                $callbacks[$kind] = $resolve;
                if (count($callbacks) === $expected) {
                    $dispatch();
                }
            });
        }
    }

    /**
     * @return array{economy: array<string, mixed>, balance: float, position: int}
     */
    private function buildValues(int $amount, int $decimals, int $position, Currency $currency): array {
        $balance = $currency->decimals ? $amount + ($decimals / 100) : (float) $amount;

        return [
            "economy" => [
                "balance" => $balance,
                "amount" => $amount,
                "decimals" => $decimals,
                "formatted" => $currency->formatter->format($amount, $decimals),
                "position" => $position,
                "currency" => [
                    "name" => $currency->name,
                    "code" => $currency->code,
                    "symbol" => $currency->symbol,
                ],
            ],
            "balance" => $balance,
            "position" => $position,
        ];
    }
}
