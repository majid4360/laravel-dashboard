@php
    $notes = \App\Models\StoreSetting::getValue('dashboard_notes', '');
@endphp

<div class="bg-white dark:bg-white/[0.03] rounded-2xl border border-gray-200 dark:border-gray-800 p-5 md:p-6">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90 mb-3">Dashboard Notes</h3>
    <textarea id="dashNotes" rows="4" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200" placeholder="Write notes here...">{{ $notes }}</textarea>
    <button onclick="fetch('{{ url('api/cache/stats') }}')" onclick="saveDashNotes()" class="mt-2 px-3 py-1.5 text-xs bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">Save Notes</button>
    <script>
        function saveDashNotes() {
            fetch('/store/settings', { method: 'POST', headers: {'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Content-Type': 'application/json', 'Accept': 'application/json'}, body: JSON.stringify({key: 'dashboard_notes', value: document.getElementById('dashNotes').value}) }).then(r => r.json()).then(() => { if (typeof window.showToast === 'function') showToast('Notes saved'); });
        }
    </script>
</div>
