[![Stand With Ukraine](https://raw.githubusercontent.com/vshymanskyy/StandWithUkraine/main/banner-direct-single.svg)](https://stand-with-ukraine.pp.ua)

# Battery Monitor Bot

[![Latest Stable Version](https://img.shields.io/packagist/v/chernegasergiy/battery-monitor.svg?label=Packagist&logo=packagist)](https://packagist.org/packages/chernegasergiy/battery-monitor)
[![Total Downloads](https://img.shields.io/packagist/dt/chernegasergiy/battery-monitor.svg?label=Downloads&logo=packagist)](https://packagist.org/packages/chernegasergiy/battery-monitor)
[![License](https://img.shields.io/packagist/l/chernegasergiy/battery-monitor.svg?label=Licence&logo=open-source-initiative)](https://packagist.org/packages/chernegasergiy/battery-monitor)

Battery Monitor Bot sends battery readings and low-charge warnings to Telegram. It reads Linux power supplies through `sysfs` and Android battery data through Termux:API.

## Features

- **Real-time Monitoring**: Detects the battery source automatically and reports charge level, charging state, temperature, health and current. Unavailable readings appear as `Unknown`.
- **Telegram Notifications**: Sends a status message on startup, hourly at a configurable minute and on demand via an inline Refresh Data button, followed by a warning when the charge is at or below `critical_threshold`.
- **Object-Oriented Design**: Separates responsibilities into `BatteryReaderInterface`, `MessageFormatter`, `TelegramClient` and `Configuration`, with the logger injected into `Application` through `LoggerInterface`.
- **PSR-3 Logging**: Writes timestamped entries for all eight PSR-3 log levels to a file through `FileLogger`, with the context serialized as JSON.
- **Robust Error Handling**: Retries failed Telegram API requests with a configurable attempt limit and delay, falls back to placeholder values when a battery parameter cannot be read, and keeps the main loop running after unexpected errors.
- **Strict Typing**: Enables `strict_types` in every file and uses PHP 8.1 features such as `readonly` properties.
- **DTO Implementation**: Passes battery state between `BatteryReaderInterface`, `MessageFormatter` and `Application` as an immutable `BatteryStatus` object.

## Requirements

- PHP 8.1 or higher
- Linux with access to `/sys/class/power_supply/` or Android with Termux and Termux:API
- [Composer](https://getcomposer.org/)
- Telegram Bot Token and Chat ID

## Class Structure

```
src/
+-- Application.php               # Main application logic and event loop
+-- Config/
|   \-- Configuration.php         # Settings management and retrieval
+-- Dto/
|   \-- BatteryStatus.php         # Data Transfer Object for battery state
+-- Exception/
|   \-- BatteryReadException.php  # Custom exception for read failures
+-- Logger/
|   +-- FileLogger.php            # File-based logging implementation
|   \-- LoggerInterface.php       # PSR-3 compatible interface
\-- Service/
    +-- BatteryReaderFactory.php   # Selects the battery source
    +-- BatteryReaderInterface.php # Common reader contract
    +-- LinuxBatteryReader.php     # Reads system batteries from sysfs
    +-- TermuxBatteryReader.php    # Runs termux-battery-status
    +-- MessageFormatter.php      # Formats Telegram messages (HTML)
    \-- TelegramClient.php        # Async cURL client with retry logic
```

## Installation

### Android prerequisites

Install [Termux:API](https://github.com/termux/termux-api) from the same source as Termux. In Termux, install the command-line client and check that it returns battery data.

```bash
pkg install termux-api
termux-battery-status
```

PHP must allow `exec()` to run the client.

### Setup for both platforms

1. Clone the repository:
   ```bash
   git clone https://github.com/ChernegaSergiy/php-battery-monitor.git
   cd php-battery-monitor
   ```

2. Install dependencies:
   ```bash
   composer install
   ```

3. Ensure the logs directory exists and is writable:
   ```bash
   mkdir -p logs
   chmod 755 logs
   ```

### Verify battery readings

Run these checks from the project directory without sending messages to Telegram.

```bash
php test_battery.php  # Show the current device's readings
php tests/readers.php # Test both readers with simulated inputs
```

## Configuration

Configuration is handled in `index.php`. You need to set your Telegram credentials and monitoring preferences:

```php
$config = new Configuration([
    'telegram' => [
        'token' => 'YOUR_BOT_TOKEN',
        'chat_id' => 'YOUR_CHAT_ID',
    ],
    'monitoring' => [
        'send_minute' => 0,         // Minute of the hour to send periodic updates
        'check_interval' => 60,     // Loop interval in seconds
        'critical_threshold' => 15, // Battery percentage to trigger warning
    ],
    'logging' => [
        'path' => __DIR__ . '/logs/battery.log',
    ],
    'retry' => [
        'max_attempts' => 3,
        'delay' => 5,
    ],
]);
```

## Usage

Run the bot from the command line:

```bash
php index.php
```

To keep the bot running in the background, it is recommended to use a process manager like systemd or Supervisor.

## Customization

### Replacing the Logger

The project uses a standard `LoggerInterface`. You can easily swap the default `FileLogger` with any PSR-3 compliant logger (e.g., Monolog):

```php
$logger = new Monolog\Logger('name');
$app = new Application($config, $logger);
```

### Adding New Battery Sources

Implement `BatteryReaderInterface::read()` and register the new reader in `BatteryReaderFactory::create()`.

## Troubleshooting

- **BatteryReadException**: On Linux, check that a system battery is present under `/sys/class/power_supply/`. In Termux, run `termux-battery-status` and verify that the JSON includes a valid `percentage`.
- **Telegram API Errors**: Check your bot token and chat ID. Ensure the server has internet access.
- **Permission Denied**: Check write permissions for the `logs/` directory.

## Contributing

Contributions are welcome and appreciated! Here's how you can contribute:

1. Fork the project
2. Create your feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

Please make sure to update tests as appropriate and adhere to the existing coding style.

## License

This project is licensed under the CSSM Unlimited License v2.0 (CSSM-ULv2). See the [LICENSE](LICENSE) file for details.
