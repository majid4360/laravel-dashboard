<div>
    @if (session()->has('message'))
        <div class="mb-4 rounded-md bg-green-50 p-4 text-sm text-green-700">{{ session('message') }}</div>
    @endif

    <div class="mb-6 flex gap-2">
        <button wire:click="setTab('settings')" class="rounded-lg px-4 py-2 text-sm font-medium {{ $activeTab === 'settings' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-600' }}">Settings</button>
        <button wire:click="setTab('token')" class="rounded-lg px-4 py-2 text-sm font-medium {{ $activeTab === 'token' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-600' }}">Test Token</button>
        <button wire:click="setTab('logs')" class="rounded-lg px-4 py-2 text-sm font-medium {{ $activeTab === 'logs' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-600' }}">Sync Logs</button>
    </div>

    @if ($activeTab === 'settings')
        <div class="rounded-xl bg-white p-6 shadow-sm">
            <h2 class="mb-4 text-lg font-semibold text-gray-800">Torob Integration</h2>

            <label class="mt-4 flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" wire:model="integrationEnabled" class="rounded border-gray-300">
                Enable Torob integration
            </label>

            <label class="mt-4 flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" wire:model="ordersSyncEnabled" class="rounded border-gray-300">
                Allow Torob order tracking (turns on GET /torob/v1/orders)
            </label>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Page size</label>
                    <input type="number" wire:model="pageSize" min="1" max="100" class="mt-1 w-full rounded-lg border-gray-300">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Default sort</label>
                    <select wire:model="productSort" class="mt-1 w-full rounded-lg border-gray-300">
                        <option value="date_added_desc">Date added (newest first)</option>
                        <option value="date_updated_desc">Date updated (newest first)</option>
                    </select>
                </div>
            </div>

            <div class="mt-4">
                <label class="block text-sm font-medium text-gray-700">Webhook token (for outbound product updates)</label>
                <input type="text" wire:model="webhookToken" class="mt-1 w-full rounded-lg border-gray-300" placeholder="Torob-issued webhook token">
            </div>

            <div class="mt-6">
                <button wire:click="save" class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-medium text-white hover:bg-indigo-700">Save settings</button>
            </div>
        </div>
    @endif

    @if ($activeTab === 'token')
        <div class="rounded-xl bg-white p-6 shadow-sm">
            <h2 class="mb-2 text-lg font-semibold text-gray-800">Local Test Token</h2>
            <p class="mb-4 text-sm text-gray-600">Generate a development-only JWT signed with your local seed. It is verified by the same public key, so you can test the API end-to-end.</p>
            <button wire:click="generateToken" class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-medium text-white hover:bg-indigo-700">Generate token</button>
            @if ($generatedToken)
                <div class="mt-4 rounded-lg bg-gray-50 p-4">
                    <label class="block text-xs font-medium uppercase tracking-wide text-gray-500">Token (aud: {{ parse_url(config('app.url'), PHP_URL_HOST) }})</label>
                    <textarea readonly rows="3" class="mt-1 w-full rounded-lg border-gray-200 bg-white font-mono text-xs">{{ $generatedToken }}</textarea>
                    <button onclick="navigator.clipboard.writeText(this.previousElementSibling.value)" class="mt-2 rounded bg-gray-200 px-3 py-1 text-xs">Copy</button>
                </div>
            @endif
        </div>
    @endif

    @if ($activeTab === 'logs')
        <div class="rounded-xl bg-white p-6 shadow-sm">
            <h2 class="mb-4 text-lg font-semibold text-gray-800">Recent Sync Logs</h2>
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b text-left text-gray-500">
                        <th class="py-2">Direction</th>
                        <th>Endpoint</th>
                        <th>Status</th>
                        <th>Records</th>
                        <th>Time</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentLogs as $log)
                        <tr class="border-b">
                            <td class="py-2">{{ $log->direction }}</td>
                            <td class="font-mono text-xs">{{ $log->endpoint }}</td>
                            <td><span class="rounded-full px-2 py-0.5 text-xs {{ $log->status === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">{{ $log->status }}</span></td>
                            <td>{{ $log->records }}</td>
                            <td class="text-gray-400">{{ $log->created_at?->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-4 text-center text-gray-400">No sync activity yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
</div>