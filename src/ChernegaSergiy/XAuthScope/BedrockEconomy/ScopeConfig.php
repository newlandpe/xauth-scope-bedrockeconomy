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

use pocketmine\utils\Config;

use function is_bool;
use function is_string;

final class ScopeConfig {

    public function __construct(
        public readonly bool $economyEnabled,
        public readonly string $economyScope,
        public readonly bool $balanceEnabled,
        public readonly string $balanceScope,
        public readonly bool $positionEnabled,
        public readonly string $positionScope,
    ) {}

    public static function fromConfig(Config $config): self {
        return new self(
            economyEnabled: self::readBool($config, "scopes.economy.enabled", true),
            economyScope: self::readString($config, "scopes.economy.name", "economy"),
            balanceEnabled: self::readBool($config, "scopes.balance.enabled", true),
            balanceScope: self::readString($config, "scopes.balance.name", "economy:balance"),
            positionEnabled: self::readBool($config, "scopes.position.enabled", true),
            positionScope: self::readString($config, "scopes.position.name", "economy:position"),
        );
    }

    private static function readBool(Config $config, string $path, bool $default): bool {
        $value = $config->getNested($path, $default);
        return is_bool($value) ? $value : $default;
    }

    private static function readString(Config $config, string $path, string $default): string {
        $value = $config->getNested($path, $default);
        return is_string($value) && $value !== "" ? $value : $default;
    }
}
