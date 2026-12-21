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

use pocketmine\plugin\PluginBase;

final class Main extends PluginBase {

    protected function onEnable(): void {
        $this->saveDefaultConfig();
        $scopeConfig = ScopeConfig::fromConfig($this->getConfig());

        $this->getServer()->getPluginManager()->registerEvents(new ScopeListener($scopeConfig), $this);
    }
}
