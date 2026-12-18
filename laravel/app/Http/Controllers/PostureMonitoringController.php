<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Models\PostureSession;

class PostureMonitoringController extends Controller
{
    private string $aiUrl = 'http://127.0.0.1:8001';

    public function index()
    {
        $sessions = PostureSession::latest()->take(20)->get();
        return view('monitoring.index', compact('sessions'));
    }

    public function analyze(Request $request)
    {
        $validated = $request->validate([
            'landmarks' => ['required', 'array', 'min:25'],
            'landmarks.*.x' => ['required', 'numeric'],
            'landmarks.*.y' => ['required', 'numeric'],
            'landmarks.*.z' => ['nullable', 'numeric'],
            'landmarks.*.visibility' => ['nullable', 'numeric'],
        ]);

        try {
            $response = Http::timeout(5)->post($this->aiUrl . '/predict', $validated);
            if (!$response->successful()) {
                return response()->json(['message' => 'Layanan AI mengembalikan error.', 'detail' => $response->json()], 502);
            }
            return response()->json($response->json());
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Tidak dapat menghubungi layanan Python. Pastikan FastAPI aktif pada port 8001.'], 503);
        }
    }

    public function dataset(Request $request)
    {
        $validated = $request->validate([
            'features' => ['required', 'array'],
            'label' => ['required', 'in:netral,kepala_maju,badan_membungkuk,miring_lateral'],
        ]);
        try {
            $response = Http::timeout(5)->post($this->aiUrl . '/dataset', $validated);
            return response()->json($response->json(), $response->status());
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Tidak dapat menghubungi layanan Python.'], 503);
        }
    }

    public function save(Request $request)
    {
        $data = $request->validate([
            'posture_label' => ['required', 'string', 'max:50'],
            'confidence' => ['nullable', 'numeric', 'between:0,1'],
            'duration_seconds' => ['required', 'integer', 'min:0'],
            'features' => ['nullable', 'array'],
            'method' => ['nullable', 'string', 'max:40'],
        ]);
        $session = PostureSession::create($data);
        return response()->json(['saved' => true, 'id' => $session->id]);
    }
}
