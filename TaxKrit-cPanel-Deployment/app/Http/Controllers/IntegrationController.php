<?php
namespace App\Http\Controllers;

use App\Services\FirebaseProxy;
use Illuminate\Http\Request;

class IntegrationController extends Controller
{
    public function __construct(private FirebaseProxy $proxy) {}

    private function send(Request $request, string $action, array $data)
    {
        return response()->json($this->proxy->call((string) $request->user()->getAuthIdentifier(), $action, $data));
    }

    public function gst(Request $request)
    {
        $data = $request->validate(['gstin' => ['required', 'string', 'size:15']]);
        $data['gstin'] = strtoupper(trim($data['gstin']));
        return $this->send($request, 'gst.lookup', $data);
    }

    public function whatsapp(Request $request)
    {
        $data = $request->validate([
            'to' => ['required','string','regex:/^[1-9][0-9]{7,14}$/'],
            'text' => ['required','string','max:1000'],
            'opt_in' => ['required','accepted'],
            'idempotency_key' => ['required','string','regex:/^[a-zA-Z0-9_-]{16,100}$/'],
        ]);
        $data['opt_in'] = true;
        return $this->send($request, 'whatsapp.send', $data);
    }

    public function upload(Request $request)
    {
        return $this->send($request, 'storage.upload', $request->validate([
            'content_type' => ['required','in:application/pdf,image/jpeg,image/png'],
        ]));
    }

    public function download(Request $request)
    {
        return $this->send($request, 'storage.download', $request->validate([
            'key' => ['required','string','max:200'],
        ]));
    }
}
