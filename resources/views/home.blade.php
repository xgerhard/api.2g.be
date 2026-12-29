@php($connections = auth()->user()?->connections->sortBy('broadcaster_name', SORT_NATURAL | SORT_FLAG_CASE)->values() ?? collect())
<x-layout title="Twitch data for chat bots">
    <h1>Twitch data for your chat bot</h1>
    <p class="lead">Endpoints for commands in Nightbot, Fossabot and other bots. Every answer is one line of plain text.</p>

    @foreach (config('commands') as $name => $command)
        <section class="card">
            <div class="row">
                <h2>{{ $command['title'] }}</h2>
                <span class="badge">Twitch login required</span>
            </div>
            <p>{{ $command['description'] }}</p>
            @isset($command['note'])
                <x-warning>{{ $command['note'] }}</x-warning>
            @endisset
            <code class="block">GET /{{ strtok($command['other'], '?') }}</code>
            <details class="parameters">
                <summary>Optional parameters <span class="muted">{{ implode(', ', array_keys($command['options'])) }}</span></summary>
                <dl class="options">
                    @foreach ($command['options'] as $option => $details)
                        <dt><code>{{ $option }}</code></dt>
                        <dd>
                            <p>{{ $details['description'] }}</p>
                            @isset($details['values'])
                                <dl class="values">
                                    @foreach ($details['values'] as $value => $result)
                                        <div><dt><code>{{ $value }}</code></dt><dd>{{ $result }}</dd></div>
                                    @endforeach
                                </dl>
                            @endisset
                            <p class="muted">Example: <code>{{ $details['example'] }}</code></p>
                        </dd>
                    @endforeach
                </dl>
            </details>
            @if ($connections->isNotEmpty())
                <button type="button" data-command="{{ $name }}" aria-label="Get command for {{ $command['title'] }}">Get command</button>
            @elseif (auth()->check())
                <a class="button" href="{{ route('channels') }}">Pick a channel first</a>
            @else
                <a class="button" href="{{ route('connect') }}" aria-label="Connect to use {{ $command['title'] }}">Connect</a>
            @endif
        </section>
    @endforeach

    <p class="muted">Add parameters to the end of the url with <code>&amp;</code>, for example <code>&amp;timezone=Europe/Amsterdam</code>.</p>
    <p class="muted">Why log in? Twitch only shares followers and viewers with the streamer and their mods. You log in once and get a token per channel.</p>

    @if ($connections->isNotEmpty())
        <dialog id="dialog" aria-labelledby="dialog-title">
            <h2 id="dialog-title"></h2>
            <p class="muted" id="help"></p>
            <label class="field">Bot
                <select id="bot">
                    <option value="nightbot">Nightbot</option>
                    <option value="fossabot">Fossabot</option>
                    <option value="other">Other</option>
                </select>
            </label>
            <label class="field">Channel
                <select id="channel">
                    @foreach ($connections as $connection)
                        <option value="{{ $connection->token }}">{{ $connection->broadcaster_name }}</option>
                    @endforeach
                </select>
            </label>
            <x-warning id="note" hidden></x-warning>
            <x-warning><strong>Never paste this in chat.</strong> Everyone would see your token.</x-warning>
            <code class="block" id="output" style="cursor: pointer"></code>
            <p class="muted">Click the command or the button to copy it. The token is hidden so you can do this on stream, but it is copied along.</p>
            <div class="actions">
                <button type="button" id="copy">Copy</button>
                <button type="button" class="plain" id="close">Close</button>
            </div>
        </dialog>
        <script>
            const commands = @js(config('commands'));
            const site = @js(url('/'));
            const help = {
                nightbot: 'Add a command in the Nightbot dashboard and paste this as the message.',
                fossabot: 'Add a command in the Fossabot dashboard and paste this as the response.',
                other: 'Replace {channel} and {user}, if they are in the url, with the variables of your bot.',
            };
            const [dialog, title, helpText, bot, channel, output, copy] = ['dialog', 'dialog-title', 'help', 'bot', 'channel', 'output', 'copy'].map((id) => document.getElementById(id));
            const note = document.getElementById('note');
            let name;

            const build = (token) => {
                const path = commands[name][bot.value];
                const url = `${site}/${path}${path.includes('?') ? '&' : '?'}token=${token}`;

                return { nightbot: `$(urlfetch ${url})`, fossabot: `$(customapi ${url})`, other: url }[bot.value];
            };
            const update = () => {
                helpText.textContent = help[bot.value];
                output.textContent = build('••••••••');
                output.style.userSelect = 'none';
                copy.textContent = 'Copy';
            };

            document.querySelectorAll('[data-command]').forEach((button) => button.addEventListener('click', () => {
                name = button.dataset.command;
                title.textContent = commands[name].title;
                note.hidden = ! commands[name].note;
                note.querySelector('span').textContent = commands[name].note ?? '';
                update();
                dialog.showModal();
            }));
            [bot, channel].forEach((select) => select.addEventListener('change', update));
            document.getElementById('close').addEventListener('click', () => dialog.close());
            dialog.addEventListener('click', (e) => {
                // The backdrop belongs to the dialog, and so does its padding, so check the position too.
                const box = dialog.getBoundingClientRect();
                const inside = e.clientX >= box.left && e.clientX <= box.right && e.clientY >= box.top && e.clientY <= box.bottom;

                if (e.target === dialog && ! inside) {
                    dialog.close();
                }
            });
            // People click the command to select it, but that would copy the hidden token.
            output.addEventListener('click', () => copy.click());
            copy.addEventListener('click', async () => {
                try {
                    await navigator.clipboard.writeText(build(channel.value));
                    copy.textContent = 'Copied';
                } catch {
                    // No clipboard access: show the token and select everything, to copy by hand.
                    output.textContent = build(channel.value);
                    output.style.userSelect = 'text';
                    getSelection().selectAllChildren(output);
                }
            });
        </script>
    @endif
</x-layout>
