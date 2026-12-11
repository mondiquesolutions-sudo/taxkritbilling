<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Services\VoiceAccountingAiService;
use Illuminate\Http\Request;

class VoiceAiAgentController extends Controller
{
    public function __construct(
        protected VoiceAccountingAiService $voiceService
    ) {}

    /**
     * Process Voice Query from Web or Mobile App
     * POST /api/v1/voice-agent
     */
    public function handleVoiceCommand(Request $request)
    {
        $user = $request->user('sanctum') ?: $request->user();
        $business = $user?->getOrResolveBusiness() ?? ($user?->business_id ? Business::find($user->business_id) : null);

        if (!$business) {
            return response()->json([
                'success'         => false,
                'speech_response' => "Please setup your business profile to use the AI Voice Assistant.",
            ], 404);
        }

        $prompt = trim((string) $request->input('prompt', ''));
        if (empty($prompt)) {
            return response()->json([
                'success'         => false,
                'speech_response' => "I did not hear any voice input. Please tap the microphone and speak.",
            ], 422);
        }

        $result = $this->voiceService->processVoiceCommand($business, $prompt);

        return response()->json(array_merge([
            'success' => true,
        ], $result));
    }
}
