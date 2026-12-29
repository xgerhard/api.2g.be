# api.2g.be

Data for Twitch chat bot commands, for things the bot can't look up itself. Only call these endpoints when a viewer uses a command, no bulk requests for the whole viewer list.

Twitch only shares followers and viewers with the streamer and their mods. One of them connects the channel at [api.2g.be/connect](https://api.2g.be/connect) and gets commands with a token for that channel.

## Endpoints

Everything answers in plain text. Every request needs `?token=`, and `:channel` has to be the channel of that token. Nightbot and Fossabot send along who used the command, so `:user` can be left out there.

| Endpoint | Options |
|---|---|
| `/twitch/followage/:channel/:user` | `format`, `timezone=Europe/Amsterdam`, `notext` |
| `/twitch/randomviewer/:channel` | `exclude=name,name` (known bots, see `config/bots.php`, are always skipped). Only picks from the first 1000 people in chat |
| `/twitch/recentfollower/:channel` | `count=5` for the last 5 (max 25), `x=50` for a random one of the last 50 (max 100) |

Followage formats: `mwdhms`, `ymwd`, `monthday`, `months`, `monthsint`, `days`, `daysint`, `datewd`, `dmy`, `mdy`, `dfy`, `ljsfy`, `mdygia`, or a [PHP date format](https://www.php.net/manual/en/datetime.format.php).

## Adding a command

1. Create a class in `app/Commands` with an `__invoke()` that returns the reply.
2. Add a line to `routes/commands.php`.
3. Add it to `config/commands.php` to show it on the homepage.

```php
class ViewerCount
{
    public function __construct(private CommandInput $input, private Twitch $twitch) {}

    public function __invoke(): string
    {
        return count($this->twitch->chatters($this->input->channel())).' viewers';
    }
}
```

`CommandInput` checks the token and finds the channel and user, `Twitch` has the cached Twitch data, and `throw new CommandException('Error: ...')` replies with an error. For new Twitch data add a method to `app/Twitch/Twitch.php`. For another bot that sends headers, extend `app/Bots/BotContext.php`.

## Setup

Needs PHP 8.4 and MySQL. Use a new, empty database: the tables of the old version have the same names.

1. Create an app at [dev.twitch.tv](https://dev.twitch.tv/console/apps), type Confidential, redirect url `{APP_URL}/connect/twitch/callback`.
2. Copy `.env.example` to `.env` and fill in the url, database and Twitch keys. In production set `APP_ENV=production` and `APP_DEBUG=false`.
3. Run `composer install --no-dev`, `php artisan key:generate` and `php artisan migrate`.
4. Add a cron job, Twitch requires apps to check stored logins every hour: `* * * * * php /path/to/artisan schedule:run`

Optional: set `SENTRY_LARAVEL_DSN` to get errors in [Sentry](https://sentry.io), test it with `php artisan sentry:test`. Tokens are filtered out, the same error is reported at most 10 times an hour.

Keep `APP_KEY` safe: the stored Twitch logins are encrypted with it, a new key means everyone has to reconnect.

Tests: `composer test`
