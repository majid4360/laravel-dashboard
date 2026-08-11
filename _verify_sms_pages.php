<?php

use App\Livewire\Admin\SmsCampaignManager;
use App\Livewire\Admin\SmsComposer;
use App\Livewire\Admin\SmsLogManager;
use App\Livewire\Admin\SmsProviderManager;
use App\Livewire\Admin\SmsSettingsManager;
use App\Livewire\Admin\SmsTemplateManager;

$classes = [
    SmsLogManager::class,
    SmsComposer::class,
    SmsProviderManager::class,
    SmsTemplateManager::class,
    SmsCampaignManager::class,
    SmsSettingsManager::class,
];

foreach ($classes as $class) {
    app($class)->render();
    echo 'OK ' . $class . PHP_EOL;
}

echo 'ALL PAGES RENDER OK' . PHP_EOL;