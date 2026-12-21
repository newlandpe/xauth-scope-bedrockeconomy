<?php

/*
 *
 * __  __    _         _   _       ____
 * \ \/ /   / \  _   _| |_| |__   / ___|  ___ ___  _ __   ___
 *  \  /   / _ \| | | | __| '_ \  \___ \ / __/ _ \| '_ \ / _ \
 *  /  \  / ___ \ |_| | |_| | | |  ___) | (_| (_) | |_) |  __/
 * /_/\_\/_/   \_\__,_|\__|_| |_| |____/ \___\___/| .__/ \___|
 *                                                |_|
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
 *
 */

declare(strict_types=1);

namespace ChernegaSergiy\XAuthScope\BedrockEconomy;

use ChernegaSergiy\XAuth\Presentation\Scope\ScopePlugin;
use ChernegaSergiy\XAuth\Domain\Event\FetchScopesEvent;
use Closure;
use cooldogedev\BedrockEconomy\api\BedrockEconomyAPI;
use cooldogedev\BedrockEconomy\BedrockEconomy;
use cooldogedev\BedrockEconomy\currency\Currency;
use cooldogedev\BedrockEconomy\database\cache\CacheEntry;
use cooldogedev\BedrockEconomy\database\cache\GlobalCache;

use function is_numeric;

final class Main extends ScopePlugin {

    protected function getDefaultScopes(): array {
        return [
            "economy" => "economy",
            "balance" => "economy:balance",
            "position" => "economy:position",
        ];
    }

    protected function resolveScopes(FetchScopesEvent $event): void {
        $bedrockEconomy = BedrockEconomy::getInstance();
        if (!$bedrockEconomy->isReady()) {
            return;
        }

        $currency = $bedrockEconomy->getCurrency();
        $username = $event->getUsername();

        $cached = GlobalCache::ONLINE()->get($username);
        if ($cached instanceof CacheEntry) {
            $this->populate($event, $cached->amount, $cached->decimals, $cached->position, $currency);
            return;
        }

        $player = $event->getPlayer();
        $xuid = ($player !== null && $player->getXuid() !== "") ? $player->getXuid() : "__xauth_no_xuid__";

        $event->defer(function (Closure $finish) use ($event, $xuid, $username, $currency): void {
            BedrockEconomyAPI::CLOSURE()->get(
                xuid: $xuid,
                username: $username,
                onSuccess: function (array $result) use ($event, $currency, $finish): void {
                    $rawAmount = $result["amount"] ?? 0;
                    $rawDecimals = $result["decimals"] ?? 0;
                    $rawPosition = $result["position"] ?? 0;

                    $amount = is_numeric($rawAmount) ? (int) $rawAmount : 0;
                    $decimals = is_numeric($rawDecimals) ? (int) $rawDecimals : 0;
                    $position = is_numeric($rawPosition) ? (int) $rawPosition : 0;

                    $this->populate($event, $amount, $decimals, $position, $currency);
                    $finish();
                },
                onError: static function () use ($finish): void {
                    $finish();
                },
            );
        });
    }

    private function populate(FetchScopesEvent $event, int $amount, int $decimals, int $position, Currency $currency): void {
        $balance = $currency->decimals ? $amount + ($decimals / 100) : (float) $amount;

        if ($this->scopes->isRequested($event, "economy")) {
            $this->scopes->set($event, "economy", [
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
            ]);
        }

        $this->scopes->set($event, "balance", $balance);
        $this->scopes->set($event, "position", $position);
    }
}
