<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use ArdaGnsrn\ElevenLabs\ElevenLabs;

class ChatbotController extends Controller
{
    public function chat(Request $request)
    {
        $request->validate([
            'message' => 'required|string|max:1000'
        ]);

        $message = $request->input('message');
        $apiKey = config('gemini.api_key');

        if (!$apiKey) {
            Log::error('Gemini API key not configured');
            return response()->json([
                'success' => false,
                'message' => 'Maaf, layanan chatbot sedang tidak tersedia. Silakan coba lagi nanti.'
            ]);
        }

        $systemPrompt = "Anda adalah customer service di ChatNiaga AI, platform bisnis terdepan dari Indonesia yang mendunia. Bantu pengguna dengan pertanyaan tentang produk, pesanan, pengiriman, dan layanan marketplace ini. Jawab dengan ramah, informatif, dan dalam bahasa Indonesia.";

        try {
            $response = Http::timeout(30)->post("https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key={$apiKey}", [
                'contents' => [
                    [
                        'parts' => [
                            [
                                'text' => $systemPrompt . "\n\nPertanyaan pengguna: " . $message
                            ]
                        ]
                    ]
                ]
            ]);

            if ($response->successful()) {
                $data = $response->json();
                $reply = $data['candidates'][0]['content']['parts'][0]['text'] ?? 'Maaf, saya tidak dapat memproses pesan Anda saat ini.';

                return response()->json([
                    'success' => true,
                    'message' => trim($reply)
                ]);
            } else {
                Log::error('Gemini API error: ' . $response->body());
                return response()->json([
                    'success' => false,
                    'message' => 'Maaf, terjadi kesalahan pada sistem. Silakan coba lagi nanti.'
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Chatbot error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Maaf, layanan chatbot sedang mengalami gangguan. Silakan coba lagi nanti.'
            ]);
        }
    }

    public function clearChat()
    {
        return response()->json([
            'success' => true,
            'message' => 'Chat berhasil dibersihkan.'
        ]);
    }

    public function textToSpeech(Request $request)
    {
        $request->validate([
            'text' => 'required|string|max:5000',
            'voice_id' => 'nullable|string'
        ]);

        $text = $request->input('text');
        $voiceId = $request->input('voice_id', '21m00Tcm4TlvDq8ikWAM'); // Default voice ID

        try {
            $elevenLabs = new ElevenLabs();
            $response = $elevenLabs->textToSpeech($voiceId, $text, 'eleven_multilingual_v2', [
                'stability' => 0.95,
                'similarity_boost' => 0.75,
                'style' => 0.06,
                'use_speaker_boost' => true
            ]);

            // Return the audio stream directly
            return response($response->getResponse()->getBody())
                ->header('Content-Type', 'audio/mpeg')
                ->header('Content-Disposition', 'inline; filename="speech.mp3"');

        } catch (\Exception $e) {
            Log::error('ElevenLabs TTS error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Maaf, layanan text-to-speech sedang tidak tersedia.'
            ], 500);
        }
    }

    public function getVoices()
    {
        try {
            $apiKey = config('elevenlabs.api_key');

            if (!$apiKey) {
                Log::error('ElevenLabs API key not configured');
                return response()->json([
                    'success' => false,
                    'message' => 'ElevenLabs API key tidak dikonfigurasi.'
                ], 500);
            }

            $response = Http::withHeaders([
                'Accept' => 'application/json',
                'xi-api-key' => $apiKey,
                'Content-Type' => 'application/json'
            ])->get('https://api.elevenlabs.io/v1/voices');

            if ($response->successful()) {
                $data = $response->json();
                return response()->json([
                    'success' => true,
                    'voices' => $data['voices'] ?? []
                ]);
            } else {
                Log::error('ElevenLabs API error: ' . $response->body());
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal mengambil daftar suara dari ElevenLabs.'
                ], 500);
            }
        } catch (\Exception $e) {
            Log::error('ElevenLabs get voices error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Tidak dapat mengambil daftar suara.'
            ], 500);
        }
    }
}