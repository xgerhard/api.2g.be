<x-layout title="My channels">
    <h1>My channels</h1>

    <div class="grid">
    <div>
    @if ($connections->isNotEmpty())
        <p>Old commands without a token won't work until you replace them in your bot.</p>
        <p><a class="button" href="{{ route('home') }}">Get your new commands</a></p>
        <div class="card">
            @foreach ($connections as $connection)
                <div class="row">
                    <strong>{{ $connection->broadcaster_name }}</strong>
                    <div class="actions">
                        <form method="post" action="{{ route('channels.token', $connection->id) }}" data-confirm="Get a new token for {{ $connection->broadcaster_name }}? Commands with the old token stop working right away.">
                            @csrf
                            <button class="plain" aria-label="New token for {{ $connection->broadcaster_name }}">New token</button>
                        </form>
                        <form method="post" action="{{ route('channels.destroy', $connection->id) }}" data-confirm="Remove {{ $connection->broadcaster_name }}? Commands with this token stop working right away.">
                            @csrf
                            @method('delete')
                            <button class="plain" aria-label="Remove {{ $connection->broadcaster_name }}">Remove</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
        <p class="muted">Get a new token if yours leaked. After "New token" or "Remove", commands with the old token stop working right away.</p>
    @else
        <p>No channels connected yet.</p>
    @endif
    </div>

    <section class="card">
        <h2>Add channels</h2>
        @if ($available)
            <form method="post" action="{{ route('channels.store') }}">
                @csrf
                <p class="muted">Channels you moderate. Each one gets its own token.</p>
                @if (count($available) > 8)
                    <input type="search" id="filter" placeholder="Search channels" aria-label="Search channels">
                @endif
                <label id="all" hidden><input type="checkbox"> Select all</label>
                <div class="channels" role="group" aria-label="Channels you moderate">
                    @foreach ($available as $id => $name)
                        <label><input type="checkbox" name="channels[]" value="{{ $id }}"> <span>{{ $name }}</span></label>
                    @endforeach
                </div>
                <button>Add selected channels</button>
            </form>
            <script>
                const all = document.getElementById('all');
                const allBox = all.querySelector('input');
                const labels = [...document.querySelectorAll('.channels label')];
                // Only the channels that match the search.
                const boxes = () => labels.filter((label) => ! label.hidden).map((label) => label.querySelector('input'));
                const sync = () => {
                    const checked = boxes().filter((box) => box.checked).length;
                    allBox.checked = checked > 0 && checked === boxes().length;
                    allBox.indeterminate = checked > 0 && ! allBox.checked;
                };

                all.hidden = false;
                allBox.addEventListener('change', () => boxes().forEach((box) => box.checked = allBox.checked));
                document.querySelector('.channels').addEventListener('change', sync);
                document.getElementById('filter')?.addEventListener('input', (e) => {
                    labels.forEach((label) => {
                        label.hidden = ! label.textContent.toLowerCase().includes(e.target.value.trim().toLowerCase());
                    });
                    sync();
                });
                sync();
            </script>
        @else
            <p class="muted">Twitch asks you to log in again, that way we get the current list.</p>
            <div class="actions">
                <a class="button plain" href="{{ route('connect.twitch', ['mod' => 1]) }}">Channels I moderate</a>
            </div>
        @endif
        @unless ($hasOwnChannel)
            <p style="margin: .75rem 0 0"><a href="{{ route('connect.twitch') }}">Connect my own channel</a></p>
        @endunless
    </section>
    </div>

    <details class="card">
        <summary>Disconnect everything</summary>
        <form method="post" action="{{ route('channels.disconnect') }}">
            @csrf
            @method('delete')
            <p class="muted">Removes your Twitch login and all your tokens. Every command that uses them stops working.</p>
            <button class="plain">Disconnect</button>
        </form>
    </details>

    <script>
        document.querySelectorAll('[data-confirm]').forEach((form) => form.addEventListener('submit', (e) => {
            if (! confirm(form.dataset.confirm)) {
                e.preventDefault();
            }
        }));
    </script>
</x-layout>
