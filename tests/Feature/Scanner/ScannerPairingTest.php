<?php

use App\Models\ScannerDevice;

it('shows the pairing screen to an unpaired tablet', function () {
    $this->get('/scanner')
        ->assertOk()
        ->assertSee('Pair this tablet')
        ->assertSee('Device code');
});

it('pairs a tablet with a valid device code and PIN', function () {
    $device = ScannerDevice::factory()->create([
        'code' => 'TAB-TEST1',
        'pairing_code_hash' => bcrypt('246810'),
    ]);

    $this->post('/scanner/pair', ['code' => 'TAB-TEST1', 'pin' => '246810'])
        ->assertRedirect('/scanner')
        ->assertSessionHas('scanner_device_id', $device->getKey());
});

it('rejects an invalid pairing PIN', function () {
    ScannerDevice::factory()->create([
        'code' => 'TAB-TEST2',
        'pairing_code_hash' => bcrypt('246810'),
    ]);

    $this->post('/scanner/pair', ['code' => 'TAB-TEST2', 'pin' => '000000'])
        ->assertSessionHasErrors('code')
        ->assertSessionMissing('scanner_device_id');
});

it('rejects an unknown device code', function () {
    $this->post('/scanner/pair', ['code' => 'TAB-NOPE', 'pin' => '246810'])
        ->assertSessionHasErrors('code')
        ->assertSessionMissing('scanner_device_id');
});

it('refuses to pair an inactive device', function () {
    ScannerDevice::factory()->create([
        'code' => 'TAB-OFF1',
        'pairing_code_hash' => bcrypt('246810'),
        'is_active' => false,
    ]);

    $this->post('/scanner/pair', ['code' => 'TAB-OFF1', 'pin' => '246810'])
        ->assertSessionHasErrors('code');
});

it('throttles repeated pairing attempts', function () {
    ScannerDevice::factory()->create([
        'code' => 'TAB-TEST3',
        'pairing_code_hash' => bcrypt('246810'),
    ]);

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post('/scanner/pair', ['code' => 'TAB-TEST3', 'pin' => '111111'])
            ->assertSessionHasErrors('code');
    }

    $this->post('/scanner/pair', ['code' => 'TAB-TEST3', 'pin' => '111111'])
        ->assertStatus(429);
});

it('unpairs an authorized tablet', function () {
    $device = ScannerDevice::factory()->create();

    $this->withSession(['scanner_device_id' => $device->getKey()])
        ->post('/scanner/unpair')
        ->assertRedirect('/scanner')
        ->assertSessionMissing('scanner_device_id');
});
