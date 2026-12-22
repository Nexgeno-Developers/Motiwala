<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\BusinessSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class BusinessSettingController extends Controller
{
    public function index() {
        return view('backend.pages.setting.index');
    }

    // public function privacy_policy() {
    //     return view('backend.pages.privacy.index');
    // }

    // public function terms() {
    //     return view('backend.pages.terms.index');
    // }

    // public function refund_policy() {
    //     return view('backend.pages.refund_policy.index');
    // }

    public function set_receivable_gold_rate_page() {
        return view('backend.pages.reserved_gold.index');
    }
      
    public function update(Request $request) {
        // Assuming the request data is in key-value pairs
    
        // Get all the data from the request
        $requestData = $request->all();
        /*
        foreach ($requestData as $key => $value) {
            if($key != '_token'){
                BusinessSetting::where('type', $key)->update(['value' => $value]);
            }
        } */

        foreach ($requestData as $key => $value) {
            if ($key !== '_token' && $value !== null) {
                if ($key === 'Banner_1' || $key === 'Banner_2' || $key === 'Banner_3' || $key === 'Banner_4') {
                    // Handle image update here
                    $type = $key;
                    
                    $imagePath = $value->store('assets/image/banner', 'public');
                    BusinessSetting::where('type', $type)->update(['value' => $imagePath]);
                } else {
                    BusinessSetting::where('type', $key)->update(['value' => $value]);

                    if ($key === 'gold_rate_in_1gram_per_day') {
                        $this->recordGoldRate($value);
                    }
                }
            }
        }

        $response = [
            'status' => true,
            'notification' => 'Gold Price updated successfully!',
        ];

        return response()->json($response);
    }

    /**
     * Keep today's gold rate in gold_rate_history for the dashboard chart
     * (one row per day; a later save on the same day replaces it).
     * Saving the setting must never fail because of this, e.g. before the
     * table's migration has been run on a server.
     */
    private function recordGoldRate($value): void
    {
        if (!is_numeric($value) || $value <= 0) {
            return;
        }
        try {
            DB::table('gold_rate_history')->updateOrInsert(
                ['rate_date' => now()->toDateString()],
                ['rate' => $value, 'updated_by' => auth()->id(), 'updated_at' => now(), 'created_at' => now()]
            );
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
