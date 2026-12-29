<x-layout title="Connect with Twitch">
    <h1>Connect with Twitch</h1>
    <p class="lead">How do you want to log in?</p>
    <div class="grid even">
        <div class="card">
            <h2>I'm the streamer</h2>
            <p class="muted">Connects your own channel. The best choice, the commands keep working when mods come and go.</p>
            <a class="button" href="{{ route('connect.twitch') }}">Log in as streamer</a>
        </div>
        <div class="card">
            <h2>I'm a mod</h2>
            <p class="muted">Pick one or more channels you moderate. Commands stop working if you are no longer a mod there.</p>
            <a class="button" href="{{ route('connect.twitch', ['mod' => 1]) }}">Log in as mod</a>
        </div>
    </div>
    <p class="muted">We can only read followers and who is in chat, plus the list of channels you moderate if you log in as a mod. You can disconnect at any time.</p>
</x-layout>
