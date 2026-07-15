<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\BarangMasukController;
use App\Http\Controllers\Api\V1\BarangKeluarController;
use App\Http\Controllers\Api\V1\AdjustmentController;
use App\Http\Controllers\Api\V1\WebhookController;
use App\Http\Controllers\Api\V1\LaporanController;
use App\Http\Controllers\Api\V1\BarangController;
use App\Http\Controllers\Api\V1\SupplierController;
// Optional: import controllers yang lain seperti AuthController dll

Route::prefix('v1')->group(function () {
    
    // Auth Endpoint (Untuk mempermudah Testing Postman)
    Route::post('/login', function (Request $request) {
        $request->validate(['email' => 'required|email', 'password' => 'required']);
        $user = \App\Models\User::where('email', $request->email)->first();
        if (!$user || !\Illuminate\Support\Facades\Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Kredensial salah'], 401);
        }
        return response()->json([
            'status' => 'success',
            'token' => $user->createToken('Postman Testing')->plainTextToken,
            'user' => $user
        ]);
    });

    // Endpoint Webhook untuk Kasir (Dilindungi Shared Secret Header)
    Route::post('/webhook/penjualan', [WebhookController::class, 'handleKasirSync'])
         ->middleware('webhook.secret');

    // Endpoint Inti (Dilindungi Auth Sanctum)
    Route::middleware('auth:sanctum')->group(function () {
        
        // Cek user login session
        Route::get('/user', function (Request $request) {
            return response()->json([
                'status' => 'success',
                'message' => 'Sukses mengambil data user',
                'data' => $request->user()
            ]);
        });

        // Logout
        Route::post('/logout', function (Request $request) {
            $request->user()->currentAccessToken()->delete();
            return response()->json(['status' => 'success', 'message' => 'Berhasil logout']);
        });

        // Endpoint Master Data (Barang dan Supplier) - di Test Postman
        Route::apiResource('barang', BarangController::class);
        Route::apiResource('supplier', SupplierController::class);

        // Endpoint Barang Masuk
        Route::prefix('barang-masuk')->group(function () {
            Route::get('/', [BarangMasukController::class, 'index']);
            Route::post('/', [BarangMasukController::class, 'store']); // Create Draft
            Route::get('/{id}', [BarangMasukController::class, 'show']); // Detail
            Route::post('/{id}/commit', [BarangMasukController::class, 'commit']); // Commit transactions -> call Service + trigger Stock
        });

        Route::prefix('barang-keluar')->group(function () {
            Route::get('/', [BarangKeluarController::class, 'index']);
            Route::post('/', [BarangKeluarController::class, 'store']);
            Route::get('/{id}', [BarangKeluarController::class, 'show']); // Detail
            Route::post('/{id}/commit', [BarangKeluarController::class, 'commit']);
        });

        Route::prefix('penyesuaian-stok')->group(function () {
            Route::get('/', [AdjustmentController::class, 'index']);
            Route::post('/', [AdjustmentController::class, 'store']);
            Route::get('/{id}', [AdjustmentController::class, 'show']); // Detail
            Route::post('/{id}/commit', [AdjustmentController::class, 'commit']);
        });
        
        // Endpoint Log Aktivitas
        Route::get('/logs', function (Request $request) {
            $logs = \App\Models\LogAktivitas::with('user')
                ->when($request->search, fn($q) => $q->where('keterangan', 'like', "%{$request->search}%"))
                ->orderByDesc('created_at')
                ->paginate($request->get('per_page', 20));
            return response()->json(['status' => 'success', 'data' => $logs]);
        });

        // Endpoint Manajemen Pengguna
        Route::get('/users', function (Request $request) {
            $users = \App\Models\User::query()
                ->when($request->search, fn($q) => $q->where(function($q2) use ($request) {
                    $q2->where('nama', 'like', "%{$request->search}%")
                       ->orWhere('email', 'like', "%{$request->search}%");
                }))
                ->paginate($request->get('per_page', 15));
            return response()->json(['status' => 'success', 'data' => $users]);
        });

        Route::post('/users', function (Request $request) {
            $validated = $request->validate([
                'nama' => 'required|string|max:255',
                'email' => 'required|string|email|max:255|unique:users',
                'password' => 'required|string|min:6',
                'peran' => 'required|in:admin,staff',
            ]);
            
            $user = \App\Models\User::create([
                'nama' => $validated['nama'],
                'email' => $validated['email'],
                'password' => \Illuminate\Support\Facades\Hash::make($validated['password']),
                'peran' => $validated['peran'],
                'status_aktif' => true,
            ]);

            return response()->json(['status' => 'success', 'message' => 'Pengguna berhasil ditambahkan', 'data' => $user], 201);
        });

        Route::put('/users/{id}/status', function (Request $request, $id) {
            $user = \App\Models\User::findOrFail($id);
            $request->validate(['status' => 'required|in:aktif,nonaktif']);
            $user->status_aktif = $request->status === 'aktif';
            $user->save();
            return response()->json(['status' => 'success', 'message' => 'Status pengguna diperbarui']);
        });
        
        // Endpoint Konsumsi khusus Kasir (GET /api/v1/produk/untuk-kasir)
        Route::get('/produk/untuk-kasir', function() {
            $produkLokal = \App\Models\Barang::where('stok_saat_ini', '>', 0)
                ->select(['kode', 'nama', 'harga_jual', 'stok_saat_ini'])
                ->get();
            return response()->json([
                'status' => 'success',
                'message' => 'Data produk untuk sinkronisasi kasir',
                'data' => $produkLokal
            ]);
        });
        
        // Endpoint Laporan (Dashboard & Analytics)
        Route::prefix('laporan')->group(function () {
            Route::get('/dashboard', [LaporanController::class, 'dashboard']);
            Route::get('/barang-masuk', [LaporanController::class, 'barangMasuk']);
            Route::get('/barang-keluar', [LaporanController::class, 'barangKeluar']);
            Route::get('/stok-saat-ini', [LaporanController::class, 'stokSaatIni']);
            Route::get('/mutasi-stok/{barangId}', [LaporanController::class, 'mutasiStok']);
            Route::get('/grafik', [LaporanController::class, 'grafik']);
        });
    });
});
