<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Cache;

class ContainerController extends Controller
{
    /**
     * Mengambil data dummy dari Cache. Jika Cache kosong, 
     * inisialisasi dengan 2 data default sesuai contoh soal.
     */
    private function getContainers()
    {
        return Cache::rememberForever('wowo_containers', function () {
            return [
                [
                    'container_id' => 'AB12345',
                    'waste_type' => 'Chemical',
                    'weight_kg' => 450,
                    'status' => 'Active',
                    'tracking_logs' => [
                        ['location' => 'Gudang Utama', 'timestamp' => '2026-04-16 08:00', 'description' => 'Penerimaan limbah dari pabrik A'],
                        ['location' => 'Area Isolasi B', 'timestamp' => '2026-04-16 10:30', 'description' => 'Proses pelabelan Chemical aman']
                    ]
                ],
                [
                    'container_id' => 'XY98765',
                    'waste_type' => 'Electronic',
                    'weight_kg' => 1200,
                    'status' => 'Archived',
                    'tracking_logs' => [
                        ['location' => 'Fasilitas Daur Ulang', 'timestamp' => '2026-04-15 09:00', 'description' => 'Limbah elektronik selesai diproses']
                    ]
                ]
            ];
        });
    }

    /**
     * Menyimpan pembaruan data ke dalam Cache.
     */
    private function saveContainers($data)
    {
        Cache::put('wowo_containers', $data);
    }

    // 1. GET /api/containers (Melihat semua data)
    public function index()
    {
        return response()->json($this->getContainers(), 200);
    }

    // 2. GET /api/containers/search (Fitur Filter Data)
    public function search(Request $request)
    {
        $type = $request->query('type');
        $minWeight = $request->query('min_weight');

        $results = collect($this->getContainers());

        if ($type) {
            $results = $results->where('waste_type', $type);
        }

        if ($minWeight) {
            $results = $results->where('weight_kg', '>=', (float)$minWeight);
        }

        return response()->json($results->values()->all(), 200);
    }

    // 3. GET /api/containers/{id}/logs (Nested Resource - Riwayat Log)
    public function showLogs($id)
    {
        $container = collect($this->getContainers())->firstWhere('container_id', $id);

        if (!$container) {
            return response()->json(['message' => 'Kontainer tidak ditemukan'], 404);
        }

        return response()->json($container['tracking_logs'], 200);
    }

    public function store(Request $request)
    {
        // Validasi Dasar
        $validator = Validator::make($request->all(), [
            'container_id' => ['required', 'string', 'regex:/^[A-Z]{2}[0-9]{5}$/'],
            'waste_type' => 'required|string',
            'weight_kg' => 'required|numeric|min:10|max:5000',
        ], [
            'container_id.regex' => 'Format ID harus 2 Huruf Kapital diikuti 5 Angka (contoh: JX12345).',
            'weight_kg.min' => 'Berat minimal adalah 10 kg.',
            'weight_kg.max' => 'Berat maksimal adalah :max kg.', 
        ]);

        // Conditional Validation: Jika limbah Chemical, max hanya 1000 kg
        $validator->sometimes('weight_kg', 'max:1000', function ($input) {
            return $input->waste_type === 'Chemical';
        });

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        $containers = $this->getContainers();

        // Validasi Unique ID Manual
        if (collect($containers)->contains('container_id', $request->container_id)) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors' => ['container_id' => ['Container ID sudah terdaftar di sistem.']]
            ], 422);
        }

        // Siapkan struktur array untuk data baru
        $newContainer = [
            'container_id' => $request->container_id,
            'waste_type' => $request->waste_type,
            'weight_kg' => (float) $request->weight_kg, 
            'status' => 'Active',
            'tracking_logs' => [
                [
                    'location' => 'Entry Point',
                    'timestamp' => now()->format('Y-m-d H:i'),
                    'description' => 'Kontainer baru didaftarkan ke sistem'
                ]
            ]
        ];

        // Masukkan data baru ke array dan Simpan ke Cache
        $containers[] = $newContainer;
        $this->saveContainers($containers);

        return response()->json([
            'message' => 'Kontainer berhasil ditambahkan',
            'data' => $newContainer
        ], 201);
    }

    // 5. PATCH /api/containers/{id}/archive (Mengubah status menjadi Archived)
    public function archive($id)
    {
        $containers = $this->getContainers();
        $isFound = false;

        foreach ($containers as &$container) {
            if ($container['container_id'] === $id) {
                $container['status'] = 'Archived';
                $isFound = true;
                break;
            }
        }
        
        // Simpan perubahan status ke Cache
        $this->saveContainers($containers);
        
        if (!$isFound) {
            return response()->json(['message' => 'Kontainer tidak ditemukan'], 404);
        }
        return response()->json(['message' => 'Status kontainer berhasil diubah menjadi Archived'], 200);
    }

    // 6. DELETE /api/containers/{id} (Menghapus data)
    public function destroy($id)
    {
        $containers = $this->getContainers();
        $initialCount = count($containers);
        
        // Membuang data yang ID-nya cocok
        $filteredContainers = array_filter($containers, function($container) use ($id) {
            return $container['container_id'] !== $id;
        });

        if (count($filteredContainers) === $initialCount) {
            return response()->json(['message' => 'Kontainer tidak ditemukan'], 404);
        }

        // Mereset indeks array agar tidak bolong saat dikirim sebagai JSON
        $reindexedContainers = array_values($filteredContainers);
        
        // Simpan ke Cache
        $this->saveContainers($reindexedContainers);

        return response()->json(['message' => 'Kontainer berhasil dihapus'], 200);
    }
}