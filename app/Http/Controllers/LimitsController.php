<?php

namespace App\Http\Controllers;

use App\Models\App;
use Illuminate\Http\Request;

class LimitsController extends Controller
{
    public function save(Request $request, App $app)
    {
        $app->update($request->validate([
            'max_connections' => 'sometimes|required|integer|min:-1',
            'max_backend_events_per_sec' => 'sometimes|required|integer|min:-1',
            'max_client_events_per_sec' => 'sometimes|required|integer|min:-1',
            'max_read_req_per_sec' => 'sometimes|required|integer|min:-1',
            'max_presence_members_per_channel' => 'nullable|integer|min:0',
            'max_presence_member_size_in_kb' => 'nullable|integer|min:0',
            'max_channel_name_length' => 'nullable|integer|min:0',
            'max_event_channels_at_once' => 'nullable|integer|min:0',
            'max_event_name_length' => 'nullable|integer|min:0',
            'max_event_payload_in_kb' => 'nullable|integer|min:0',
            'max_event_batch_size' => 'nullable|integer|min:0',
        ]));
    }
}
