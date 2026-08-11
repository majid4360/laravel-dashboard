<div class="space-y-4">
    @php
        $shipEstimate = $storeSettings['shipping_estimate'] ?? '3-5 business days';
        $shipMethods = $storeSettings['shipping_methods'] ?? 'Standard shipping available on all orders.';
        $shipFree = $storeSettings['free_shipping_threshold'] ?? null;
        $shipRestrictions = $storeSettings['shipping_restrictions'] ?? null;
    @endphp

    @foreach ([
        'Estimated Delivery' => $shipEstimate,
        'Shipping Method' => $shipMethods,
        'Free Shipping' => $shipFree ? 'Free shipping on orders over $' . number_format((float) $shipFree, 2) : null,
        'Restrictions' => $shipRestrictions,
    ] as $label => $value)
        @if ($value)
            <div class="flex items-start gap-3 p-3 border border-gray-200 dark:border-gray-800 rounded-lg">
                <svg class="w-5 h-5 text-indigo-500 mt-0.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                <div>
                    <p class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ $label }}</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">{{ $value }}</p>
                </div>
            </div>
        @endif
    @endforeach

    @php
        $shippingSections = $sections->whereIn('type', ['shipping', 'warranty', 'care_instructions', 'compatibility', 'custom']);
    @endphp
    @foreach ($shippingSections as $section)
        <div class="p-3 border border-gray-200 dark:border-gray-800 rounded-lg">
            <p class="text-sm font-medium text-gray-800 dark:text-gray-200 mb-2">{{ $section->title }}</p>
            @foreach ($section->items as $item)
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    @if ($item->key)
                        <span class="font-medium text-gray-700 dark:text-gray-300">{{ $item->key }}:</span>
                    @endif
                    {{ $item->value }}
                </p>
            @endforeach
        </div>
    @endforeach

    @if (!$shipEstimate && !$shipMethods && !$shipFree && !$shipRestrictions && !$shippingSections->count())
        <p class="text-sm text-gray-500">Shipping information will be available soon.</p>
    @endif
</div>
