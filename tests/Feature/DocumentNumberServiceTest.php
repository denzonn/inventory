<?php

use App\Services\DocumentNumberService;
use Illuminate\Support\Carbon;

it('generates sequential numbers per prefix, branch and month', function () {
    $service = new DocumentNumberService;
    $dec = Carbon::create(2026, 12, 5);

    expect($service->next('po', 'jkt', $dec))->toBe('PO/JKT/2026/12/0001')
        ->and($service->next('PO', 'JKT', $dec))->toBe('PO/JKT/2026/12/0002')
        ->and($service->next('PO', 'BDG', $dec))->toBe('PO/BDG/2026/12/0001')
        ->and($service->next('SO', 'JKT', $dec))->toBe('SO/JKT/2026/12/0001')
        ->and($service->next('PO', 'JKT', Carbon::create(2027, 1, 2)))->toBe('PO/JKT/2027/01/0001');
});
