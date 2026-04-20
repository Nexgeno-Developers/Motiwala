<?php

namespace App\Http\Controllers\Common;

use App\Http\Controllers\Controller;
use Illuminate\Support\Str;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Dompdf\Dompdf;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Log;

use Illuminate\Http\Request;

class EsignAadharController extends Controller
{
    private const SUREPASS_TIMEOUT_SECONDS = 30;
    private const SUREPASS_CONNECT_TIMEOUT_SECONDS = 10;

    function esign_nsdl($name, $email, $phone, $plan_id){

        Log::info('ESIGN START', compact('name','email','phone','plan_id'));

        $local_url = url('');
        Log::info('Base URL', ['url' => $local_url]);

        if (Str::contains($local_url, 'http://127')) {
            $redirect_url = "https://motiwala-website.webtesting.pw/create-account/esign-verify";
        } else {
            $redirect_url = url(route('account.create', ['param' =>'esign-verify']));
        }

        Log::info('Redirect URL', ['redirect_url' => $redirect_url]);

        // Plan logic
        if($plan_id == 1){
            $total_pages = 3;
        } elseif ($plan_id == 2) {
            $total_pages = 5;
        } else {
            $total_pages = 3;
        }

        Log::info('Total Pages', ['total_pages' => $total_pages]);

        $x = 400;
        $y = 20;

        $positions = [];
        for ($i = 1; $i <= $total_pages; $i++) {
            $positions[$i] = [["x" => $x, "y" => $y]];
        }

        $positions = json_encode($positions);
        Log::info('Positions JSON', ['positions' => $positions]);

        $bearer_token_dummy = env('AADHAR_ESIGN_TOKEN_DUMMY');
        Log::info('Token check', ['token_exists' => !empty($bearer_token_dummy)]);
        if (empty($bearer_token_dummy)) {
            return 'ESIGN_TOKEN_MISSING';
        }

        $DUMMY_URL ="https://kyc-api.surepass.app";

        $curl = curl_init();

        $payload = '{
            "pdf_pre_uploaded": true,
            "callback_url": "'.$redirect_url.'",
            "config": {
                "accept_selfie": true,
                "allow_selfie_upload": true,
                "accept_virtual_sign": true,
                "track_location": true,
                "auth_mode": "1",
                "reason": "Contract",
                "positions": '.$positions.'
            },
            "prefill_options": {
                "full_name": "'.$name.'",
                "mobile_number": "'.$phone.'",
                "user_email": "'.$email.'"
            }
        }';

        Log::info('API Payload', ['payload' => $payload]);

        curl_setopt_array($curl, array(
            CURLOPT_URL => $DUMMY_URL.'/api/v1/esign/initialize',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_CONNECTTIMEOUT => self::SUREPASS_CONNECT_TIMEOUT_SECONDS,
            CURLOPT_TIMEOUT => self::SUREPASS_TIMEOUT_SECONDS,
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json',
                'Authorization: Bearer '.$bearer_token_dummy
            ),
        ));

        $response = curl_exec($curl);

        // 🔴 CRITICAL LOG
        if ($response === false) {
            $errno = curl_errno($curl);
            Log::error('cURL Error', [
                'errno' => $errno,
                'error' => curl_error($curl)
            ]);
            curl_close($curl);
            return $errno === 28 ? 'ESIGN_TIMEOUT' : 'ESIGN_NETWORK_ERROR';
        } else {
            Log::info('Raw API Response', ['response' => $response]);
        }

        curl_close($curl);

        $res_response = json_decode($response);

        // 🔴 THIS IS YOUR PROBLEM AREA
        if ($res_response === null) {
            Log::error('JSON Decode Failed', [
                'response' => $response,
                'json_error' => json_last_error_msg()
            ]);
            return 'ESIGN_INVALID_JSON';
        }

        Log::info('Decoded Response', ['decoded' => $res_response]);

        if(isset($res_response->errors)){
            Log::error('API Error Returned', ['errors' => $res_response->errors]);
            return 'ESIGN_INIT_FAILED';
        } 

        if(!isset($res_response->status_code)){
            Log::error('Missing status_code in response', ['response' => $res_response]);
            return 'ESIGN_INVALID_RESPONSE';
        }

        if($res_response->status_code != 200){
            Log::error('API status not 200', ['status_code' => $res_response->status_code]);
            return 'ESIGN_INIT_FAILED';
        }

        $client_id = $res_response->data->client_id ?? null;

        if(!$client_id){
            Log::error('Client ID missing', ['response' => $res_response]);
            return 'ESIGN_CLIENT_ID_MISSING';
        }

        Log::info('Client ID', ['client_id' => $client_id]);

        // Upload link
        $get_link_upload = $this->get_upload_link($client_id);
        Log::info('Upload Link Raw', ['response' => $get_link_upload]);

        $result_link_upload = json_decode($get_link_upload);

        if ($result_link_upload === null) {
            Log::error('Upload link JSON decode failed', [
                'response' => $get_link_upload
            ]);
            return 'Invalid upload link response';
        }

        if(isset($result_link_upload->errors)){
            Log::error('Upload link error', ['errors' => $result_link_upload->errors]);
            return 'error Generating upload link';
        } 

        if(!isset($result_link_upload->status_code)){
            Log::error('Upload link missing status_code', ['response' => $result_link_upload]);
            return 'Invalid upload link response';
        }

        if($result_link_upload->status_code != 200){
            Log::error('Upload link status not 200', ['status_code' => $result_link_upload->status_code]);
            return 'error Generating upload link';
        }

        Log::info('Upload link success');

        $fields = $result_link_upload->data->fields;

        $url = $result_link_upload->data->url;

        Log::info('Uploading PDF');

        $pdfOk = $this->generate_pdf($client_id);
        if ($pdfOk !== "true") {
            Log::error('PDF generation failed', ['client_id' => $client_id, 'result' => $pdfOk]);
            return 'ESIGN_PDF_GENERATION_FAILED';
        }

        $upload_pdf = $this->upload_pdf(
            $fields->{'x-amz-signature'},
            $fields->{'x-amz-date'},
            $fields->{'x-amz-credential'},
            $fields->{'key'},
            $fields->{'policy'},
            $fields->{'x-amz-algorithm'},
            $client_id,
            $url
        );

        if($upload_pdf === false){
            Log::error('PDF Upload Failed');
            return 'ESIGN_UPLOAD_FAILED';
        }

        Log::info('ESIGN COMPLETED SUCCESSFULLY');

        return $res_response;
    }



    function get_upload_link($client_id){

        $bearer_token_dummy = env('AADHAR_ESIGN_TOKEN_DUMMY');
        if (empty($bearer_token_dummy)) {
            return false;
        }

        // $DUMMY_URL = "https://sandbox.surepass.io";
        $DUMMY_URL ="https://kyc-api.surepass.app";

        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => ''.$DUMMY_URL.'/api/v1/esign/get-upload-link',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_CONNECTTIMEOUT => self::SUREPASS_CONNECT_TIMEOUT_SECONDS,
            CURLOPT_TIMEOUT => self::SUREPASS_TIMEOUT_SECONDS,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS =>'{
                "client_id": "'.$client_id.'"
            }',
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json',
                'Authorization: Bearer '.$bearer_token_dummy.''
            ),
        ));

        $response = curl_exec($curl);
        if ($response === false) {
            Log::error('get_upload_link cURL error', [
                'errno' => curl_errno($curl),
                'error' => curl_error($curl),
            ]);
        }
        curl_close($curl);
        return $response;

    }

    function generate_pdf($client_id){

        try {
            $userId = Session::get('temp_user_id') ?? auth()->user()->id;
            if (empty($userId)) {
                return "false";
            }

            $user = DB::table('users')->where('id', $userId)
                ->get(['id','plan_id','installment_amount','first_name','last_name', 'fullname', 'email','phone'])->first();
            if (!$user) {
                return "false";
            }

            $user_detail = DB::table('userdetails')
                ->where('user_id', $userId)
                ->get(['pan_number','flat_no','street','locality','state','city','pincode','address','nominee_name','nominee_phone','nominee_address','nominee_relation','aadhar_number'])
                ->first();

            $plan = DB::table('plans')->where('id', $user->plan_id)->get(['name','installment_period'])->first();

            $data = [
                'user' => $user,
                'plan' => $plan,
                'user_detail' => $user_detail
            ];

            if($user->plan_id == 2){
                $html = View::make('frontend.component.template_plan2', compact('data'))->render();
            } else {
                $html = View::make('frontend.component.template', compact('data'))->render();
            }

            $dompdf = new Dompdf();
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();

            $filename = 'generated_pdf_' . $client_id . '.pdf';
            $output = $dompdf->output();
            $path = Storage::disk('public')->put('generate_pdf/' . $filename, $output);

            return $path === true ? "true" : "false";
        } catch (\Throwable $e) {
            Log::error('generate_pdf failed', [
                'client_id' => $client_id,
                'error' => $e->getMessage(),
            ]);
            return "false";
        }
    }


    function upload_pdf($signature, $date, $credentials, $upload_key, $policy, $algorithm, $client_id, $url){

        //$file_path = url('storage/generate_pdf/generated_pdf_'.$client_id.'.pdf');
        $file_path = './storage/generate_pdf/generated_pdf_'.$client_id.'.pdf';

        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => ''.$url.'',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_CONNECTTIMEOUT => self::SUREPASS_CONNECT_TIMEOUT_SECONDS,
            CURLOPT_TIMEOUT => self::SUREPASS_TIMEOUT_SECONDS,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => array(
                'x-amz-signature' => ''.$signature.'',
                'x-amz-date' => ''.$date.'',
                'x-amz-credential' => ''.$credentials.'',
                'key' => ''.$upload_key.'',
                'policy' => ''.$policy.'',
                'x-amz-algorithm' => ''.$algorithm.'',
                'file'=> new \CURLFILE($file_path)
            ),
        ));

        $response = curl_exec($curl);
        if ($response === false) {
            Log::error('upload_pdf cURL error', [
                'errno' => curl_errno($curl),
                'error' => curl_error($curl),
            ]);
        }

        curl_close($curl);
        return $response;

    }


    function esign_check_status($client_id){

        $bearer_token_dummy = env('AADHAR_ESIGN_TOKEN_DUMMY');
        if (empty($bearer_token_dummy)) {
            return false;
        }

        // $DUMMY_URL = "https://sandbox.surepass.io";
        $DUMMY_URL ="https://kyc-api.surepass.app";

        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => ''.$DUMMY_URL.'/api/v1/esign/status/'.$client_id.'',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_CONNECTTIMEOUT => self::SUREPASS_CONNECT_TIMEOUT_SECONDS,
            CURLOPT_TIMEOUT => self::SUREPASS_TIMEOUT_SECONDS,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET',
            CURLOPT_HTTPHEADER => array(
                'Authorization: Bearer '.$bearer_token_dummy.''
            ),
        ));

        $response = curl_exec($curl);
        if ($response === false) {
            Log::error('esign_check_status cURL error', [
                'errno' => curl_errno($curl),
                'error' => curl_error($curl),
            ]);
        }

        curl_close($curl);

        return $response;

    }




    function download_esign($client_id){

        $bearer_token_dummy = env('AADHAR_ESIGN_TOKEN_DUMMY');
        if (empty($bearer_token_dummy)) {
            return 'ESIGN_TOKEN_MISSING';
        }

        // $DUMMY_URL = "https://sandbox.surepass.io";
        $DUMMY_URL ="https://kyc-api.surepass.app";

        $curl = curl_init();

        curl_setopt_array($curl, array(
          CURLOPT_URL => ''.$DUMMY_URL.'/api/v1/esign/get-signed-document/'.$client_id.'',
          CURLOPT_RETURNTRANSFER => true,
          CURLOPT_ENCODING => '',
          CURLOPT_MAXREDIRS => 10,
          CURLOPT_CONNECTTIMEOUT => self::SUREPASS_CONNECT_TIMEOUT_SECONDS,
          CURLOPT_TIMEOUT => self::SUREPASS_TIMEOUT_SECONDS,
          CURLOPT_FOLLOWLOCATION => true,
          CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
          CURLOPT_CUSTOMREQUEST => 'GET',
          CURLOPT_HTTPHEADER => array(
            'Authorization: Bearer '.$bearer_token_dummy.''
          ),
        ));
        
        $response = curl_exec($curl);
        if ($response === false) {
            $errno = curl_errno($curl);
            Log::error('download_esign cURL error', [
                'errno' => $errno,
                'error' => curl_error($curl),
            ]);
            curl_close($curl);
            return $errno === 28 ? 'ESIGN_TIMEOUT' : 'ESIGN_NETWORK_ERROR';
        }
        
        curl_close($curl);
        $result = $response;

        $result = json_decode($result);
        if ($result === null) {
            Log::error('download_esign JSON decode failed', [
                'response' => $response,
                'json_error' => json_last_error_msg(),
            ]);
            return 'ESIGN_INVALID_JSON';
        }

        if($result->success == true){

            $pdfUrl = $result->data->url;

            $userId = Session::get('temp_user_id') ?? auth()->user()->id;

            $temp_user_id = $userId;

            $currentDateTime = date('Ymd_His');

            $PDFName = 'ESIGN-' . $temp_user_id . '-' . $currentDateTime . '.pdf';

            $user_detail = DB::table('userdetails')->where('user_id', $temp_user_id)->first(['esign']);


            if ($user_detail && !is_null($user_detail->esign) && !empty($user_detail->esign)) {
                // Delete the file using its filename
                Storage::disk('public')->delete('esign_pdf/' . $user_detail->esign);
            }

            // Download the PDF file and save it to the storage folder
            $context = stream_context_create([
                'http' => [
                    'timeout' => self::SUREPASS_TIMEOUT_SECONDS,
                ],
                'ssl' => [
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                ],
            ]);
            $fileContents = @file_get_contents($pdfUrl, false, $context);
            if ($fileContents === false) {
                Log::error('download_esign failed to download pdf', ['pdfUrl' => $pdfUrl]);
                return 'ESIGN_SIGNED_PDF_DOWNLOAD_FAILED';
            }
            $path = Storage::disk('public')->put('esign_pdf/' . $PDFName, $fileContents);
            Storage::disk('public')->delete('generate_pdf/generated_pdf_' . $client_id . '.pdf');

            DB::table('userdetails')->where('user_id',$temp_user_id)->update([
                'esign' => $PDFName,
            ]);

            if($path === true){
                $res = "true";
            } else {
                $res = "false";
            }

        } else {
            $res = "false";
        }


        return $res;

    }


}
