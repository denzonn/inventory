<?php

namespace App\Http\Controllers;

use App\Http\Requests\SettingRequest;
use App\Models\Branch;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\PersonalAccessToken;

/** Pengaturan Umum: perusahaan, penomoran dokumen, persediaan, notifikasi, info perangkat mobile. */
class SettingController extends Controller
{
    /** Prefix dokumen => label (DocumentNumberService). */
    public const DOCUMENTS = [
        'PO' => 'Purchase Order', 'GR' => 'Penerimaan Barang', 'SO' => 'Sales Order', 'SJ' => 'Surat Jalan',
        'TRF' => 'Transfer Gudang', 'OPN' => 'Stock Opname', 'SM' => 'Stok Masuk', 'SK' => 'Stok Keluar',
    ];

    public function index(Request $request)
    {
        $values = collect(Setting::defaults())->keys()->mapWithKeys(fn ($key) => [$key => setting($key)]);

        return view('settings.index', [
            'values' => $values,
            'tab' => session('tab', $request->query('tab', 'persediaan')),
            'branchCode' => $request->user()->branches()->value('code') ?? Branch::value('code') ?? 'JKT',
            'tokenCount' => PersonalAccessToken::count(),
        ]);
    }

    public function update(SettingRequest $request)
    {
        $data = $request->safe()->except(['tab', 'company_logo', 'remove_logo']);
        $before = collect($data)->mapWithKeys(fn ($v, $key) => [$key => setting($key)]);

        if ($request->hasFile('company_logo') || $request->boolean('remove_logo')) {
            if ($old = setting('company_logo')) {
                Storage::disk('public')->delete($old);
            }
            $data['company_logo'] = $request->file('company_logo')?->store('settings', 'public');
        }
        Setting::put($data);

        $plain = fn ($v) => (string) (is_bool($v) ? (int) $v : $v);
        $changed = collect($data)->filter(fn ($v, $key) => $plain($before->get($key)) !== $plain($v));
        if ($changed->isNotEmpty()) {
            activity('settings')->causedBy($request->user())
                ->withProperties(['old' => $before->only($changed->keys())->all(), 'attributes' => $changed->all()])
                ->log('memperbarui pengaturan umum.');
        }

        return redirect()->route('settings.index')->with(['status' => 'Pengaturan disimpan.', 'tab' => $request->input('tab', 'persediaan')]);
    }
}
