<img src=".github/logo.png" align="right" width="128" alt="XAuth logo">

# XAuthBedrockEconomy

[![Build](https://github.com/newlandpe/xauth-scope-bedrockeconomy/actions/workflows/build.yml/badge.svg)](https://github.com/newlandpe/xauth-scope-bedrockeconomy/actions/workflows/build.yml)

A PocketMine-MP 5 bridge plugin that exposes [BedrockEconomy](https://github.com/cooldogepm/BedrockEconomy) player balances and leaderboard positions to [xauthd](https://github.com/newlandpe/xauthd) OAuth2 `GET /user` responses through the [XAuth](https://github.com/newlandpe/xauth-pmmp) Plugin Scope Provider API (`FetchScopesEvent`).

Supports both online players (served synchronously from `GlobalCache::ONLINE()`) and offline players (fetched asynchronously via a single shared `BedrockEconomyAPI::CLOSURE()->get()` query per event).

## Requirements

- PocketMine-MP API `5.0.0` (including Axolotl-PM)
- [XAuth](https://github.com/newlandpe/xauth-pmmp) (`FetchScopesEvent`)
- [BedrockEconomy](https://github.com/cooldogepm/BedrockEconomy) (PM5 branch)

## Supported Scopes

| Config Key | Default Scope | Type | Description |
| --- | --- | --- | --- |
| `economy` | `economy` | `object` | Full snapshot: `balance`, `amount`, `decimals`, `formatted`, `position`, and `currency` (`name`, `code`, `symbol`). |
| `balance` | `economy:balance` | `float` | Player balance including decimals when enabled in BedrockEconomy currency settings. |
| `position` | `economy:position` | `int` | Player leaderboard rank position. |

If BedrockEconomy is not ready or the player has no account record, the requested scopes are omitted.

## Configuration

`plugin_data/XAuthBedrockEconomy/config.yml`:

```yaml
# Configure which OAuth2 scopes are exposed by XAuthBedrockEconomy.
scopes:
  economy:
    enabled: true
    name: "economy"
  balance:
    enabled: true
    name: "economy:balance"
  position:
    enabled: true
    name: "economy:position"
```

## Installation

Install the BedrockEconomy scope extension on your server by following these steps:

1. Ensure `XAuth` and `BedrockEconomy` are installed on your server.
2. Place `XAuthBedrockEconomy.phar` into your `plugins/` directory.
3. Restart the server and adjust `plugin_data/XAuthBedrockEconomy/config.yml` if needed.
4. Register the matching scope names in your `xauthd` OAuth2 client configuration.

## Contributing

Contributions are welcome and appreciated! Here's how you can contribute:

1. Fork the project
2. Create your feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

Please make sure to update tests as appropriate and adhere to the existing coding style.

## License

This project is licensed under the CSSM Unlimited License v2.0 (CSSM-ULv2). Please note that this is a custom license. See the [LICENSE](LICENSE) file for details.
