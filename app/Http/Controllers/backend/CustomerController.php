<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\Transaction;

use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use App\Http\Controllers\Common\SmsController;
use Carbon\Carbon;
use Illuminate\Support\Facades\Crypt;

class CustomerController extends Controller
{
    public function index() {
        $currentUser = auth()->user();
        $staffMembers = collect();
        $selectedRegistrationStaffId = null;

        if ($currentUser->role_id == 1) {
            // Superadmins can issue an attributed registration URL for any active staff member.
            $staffMembers = User::query()
                ->where('role_id', 3)
                ->where('status', 1)
                ->orderBy('fullname')
                ->get(['id', 'fullname']);
        } elseif ($currentUser->role_id == 3 && $currentUser->status == 1) {
            // Staff can only create a URL attributed to themselves.
            $staffMembers = collect([$currentUser->only(['id', 'fullname'])]);
            $selectedRegistrationStaffId = $currentUser->id;
        }

        $registrationStaffTokens = $staffMembers
            ->mapWithKeys(fn ($staffMember) => [$staffMember['id'] => Crypt::encryptString((string) $staffMember['id'])])
            ->all();

        $canCreateStaffRegistrationLink = $staffMembers->isNotEmpty();

        return view('backend.pages.customer.index', compact(
            'staffMembers',
            'selectedRegistrationStaffId',
            'registrationStaffTokens',
            'canCreateStaffRegistrationLink'
        ));
    }

    public function getData(Request $request)
    {
        // $draw = $request->get('draw');
        // $start = $request->get('start');
        // $rowperpage = $request->get('length');
        // $order = $request->get('order')[0]['column'];
        // $dir = $request->get('order')[0]['dir'];
    
        // // Columns
        // $columns = array(
        //     0 => 'id',
        //     1 => 'name',
        //     2 => 'email',
        //     3 => 'mobile no',
        //     // 4 => 'status',
        //     4 => 'created_at'
        // );
    
        // // Total records
        // $totalRecords = User::whereNotIn('users.role_id', ['1', '2', '3'])->count();
    
        // // Filtered records

        // // $query = User::select('users.*','r.status as plan_Status')
        // //     ->leftJoin(DB::raw('(SELECT * FROM redemptions WHERE id IN (SELECT MAX(id) FROM redemptions GROUP BY user_id)) as r'), 'r.user_id', '=', 'users.id')
        // //     ->whereNotIn('users.role_id', ['1', '2', '3']);

        // // $query = User::select('users.*','r.status as plan_Status')
        // //     ->leftJoin(DB::raw('(SELECT * FROM redemptions WHERE id IN (SELECT MAX(id) FROM redemptions GROUP BY user_id)) as r'), 'r.user_id', '=', 'users.id')
        // //     ->whereNotIn('users.role_id', ['1', '2', '3']);

        // $query = User::whereNotIn('users.role_id', ['1', '2', '3'])
        // ->leftJoin('redemptions', 'users.id', '=', 'redemptions.user_id')
        // ->leftJoin('plans', 'redemptions.plan_id', '=', 'plans.id')
        // ->select('users.id', 'users.fullname', 'users.email', 'users.phone', 'users.status', 'users.created_at',
        //     DB::raw("GROUP_CONCAT(plans.name ORDER BY redemptions.plan_id SEPARATOR ', ') as plan_names"),
        //     DB::raw("GROUP_CONCAT(redemptions.status SEPARATOR ', ') as plan_status")
        // )
        // ->groupBy('users.id', 'users.fullname', 'users.email', 'users.phone', 'users.status', 'users.created_at');


        // // Filtered records
        // $searchValue = $request->input('search.value');
        // if (!empty($searchValue)) {
        //     $query->where(function($q) use ($searchValue) {
        //         $q->where('users.fullname', 'like', "%$searchValue%")
        //             // ->orWhere('users.last_name', 'like', "%$searchValue%")
        //             ->orWhere('users.email', 'like', "%$searchValue%")
        //             ->orWhere('users.phone', 'like', "%$searchValue%");
        //     });
        // }
    
        // // Filter by additional form parameters
        // // $name = $request->input('name');
        // // if (!empty($name)) {
        // //     $query->where(function($q) use ($name) {
        // //         $q->where('users.first_name', 'like', "%$name%")
        // //             ->orWhere('users.last_name', 'like', "%$name%");
        // //     });
        // // }

        // $name = $request->input('name');
        // if (!empty($name)) {
        //     $query->where('users.fullname', 'like', "%$name%");
        // }

        // $email = $request->input('email');
        // if (!empty($email)) {
        //     $query->where('users.email', 'like', "%$email%");
        // }

        // $phone = $request->input('phone');
        // if (!empty($phone)) {
        //     $query->where('users.phone', 'like', "%$phone%");
        // }

        // $status = $request->input('status');
        // if ($status != '') {
        //     if ($status !== 'null') { // Check if $status is not the string 'null'
        //         $query->where('r.status', $status);
        //     } else {
        //         $query->whereNull('users.status'); // Use whereNull to check for NULL in the 'users.status' column
        //     }
        // }
    
        // // Get filtered count
        // $totalFiltered = $query->count();
    
        // // Order
        // $query->orderBy($columns[$order], $dir);
    
        // // Get records with pagination
        // $records = $query->offset($start)
        //                 ->limit($rowperpage)
        //                 ->get();
    

        // // Prepare data
        // $data = [];
        // $i = 1;
        // foreach ($records as $row) {

        //     // if($row->status == 1){
        //     //     $tran = '<a href="javascript:void(0);" class="action-icon" onclick="largeModal(\''.route('Customer.transaction', ['id' => $row->id]).'\', \'Customer Installment\')"> <i class="ri-wallet-line" title="Installment"></i></a>';
        //     // } else {
        //     //     $tran = null;
        //     // }


        //     if($row->status == 1){
        //         $tran = '<a href="javascript:void(0);" class="action-icon" onclick="largeModal(\''.route('Customer.transaction', ['id' => $row->id]).'\', \'Customer Installment\')"> <i class="ri-wallet-line" title="Installment"></i></a>';
        //     } else {
        //         $tran = null;
        //     }

        //     // if(!is_null($row->plan_id) && !empty($row->plan_id)){
        //     //     $plan_name = DB::table('plans')->where('id',$row->plan_id)->value('name');
        //     // } else {
        //     //     $plan_name = null;
        //     // }

        //     // if($row->plan_Status === 1){
        //     //     $plan_status = '<span class="badge bg-primary">In Progress</span>';
        //     // } elseif ($row->plan_Status === 0) {
        //     //     $plan_status = '<span class="badge bg-success">Completed</span>';
        //     // } else {
        //     //     $plan_status = '<span class="badge bg-danger">Inactive</span>';
        //     // }
            

        //     $planNames = explode(', ', $row->plan_names);
        //     $planStatuses = explode(', ', $row->plan_status);
            
        //     // Combine plan names and statuses
        //     $combinedPlans = [];

        //     if(!empty($row->plan_names)){
        //         foreach ($planNames as $index => $planName) {
        //             $status = isset($planStatuses[$index]) ? $planStatuses[$index] : 'null'; // Default to 'null' if no status is available
                
        //             // Conditional HTML based on status
        //             $statusHtml = $status == '1' ? '<span class="badge bg-primary">In Progress</span>' : '<span class="badge bg-success">Completed</span>';
                
        //             $combinedPlans[] = "$planName: $statusHtml";
        //         }
        //     }

        //     // Check if $combinedPlans is empty
        //     if (!empty($combinedPlans)) {
        //         $plan_details = implode(', ', $combinedPlans);
        //     } else {
        //         $plan_details = '<span class="badge bg-danger">Inactive</span>';
        //     }
            
        //     $nestedData = [
        //         'id' => $i++,
        //         // 'name' => $row->first_name.' '.$row->last_name,
        //         'name' => $row->fullname,
        //         'email' => $row->email,
        //         'phone' => $row->phone,
        //         'plan'  => $plan_details,
        //         // 'status' => $row->plan_status,
        //         'created_at' => $row->created_at->format('Y-m-d H:i:s'),
        //         'action' => //'<a href="'.route('Customer.status', ['id' => $row->id, 'status' => $row->status ? 0 : 1]).'" class="action-icon">'.
        //         //                 '<i class="'.($row->status ? 'ri-eye-off-fill' : 'ri-eye-fill').'" title="'.($row->status ? 'Inactive' : 'Active').'"></i>'.
        //         //             '</a>'.
        //                     '<a href="javascript:void(0);" class="action-icon" onclick="largeModal(\''.route('Customer.edit', ['id' => $row->id]).'\', \'Privew Customer\')"> <i class="ri-eye-fill" title="Privew"></i></a>'.
        //                     $tran
        //                     // '<!--<a href="javascript:void(0);" class="action-icon" onclick="confirmModal(\''.route('Customer.delete', $row->id).'\', responseHandler)"><i class="mdi mdi-delete" title="Delete"></i></a>-->'
        //     ];
    
        //     $data[] = $nestedData;
        // }
    
        // // JSON response
        // $response = array(
        //     "draw" => intval($draw),
        //     "recordsTotal" => intval($totalRecords),
        //     "recordsFiltered" => intval($totalFiltered),
        //     "data" => $data
        // );
    
        // return response()->json($response);
    
        // //return response()->json($json_data);


        $draw = $request->get('draw');
        $start = $request->get('start');
        $rowperpage = $request->get('length');
        $order = $request->get('order')[0]['column'];
        $dir = $request->get('order')[0]['dir'];
        
        // Columns
        $columns = array(
            0 => 'users.id',
            1 => 'name',
            2 => 'email',
            3 => 'phone',
            6 => 'users.created_at'
        );
    
        // Total records
        $totalRecords = User::whereNotIn('users.role_id', ['1', '2', '3'])->count();
    
        $query = $this->customerQuery($request);
    
        // Order
        $query->orderBy($columns[$order], $dir);
    
        // Paginate results
        $records = $query->paginate($rowperpage, ['*'], 'page', $start / $rowperpage + 1);
        
        // Prepare data
        $data = [];
        // Calculate the starting serial number for the current page
        $startSerial = $records->firstItem();

        $reasons = $this->incompleteReasons($records->whereNull('status')->pluck('id')->all());

        foreach ($records as $index => $row) {

            $serialNumber = $startSerial + $index;

            $tran = $row->status == 1
                ? '<a href="javascript:void(0);" class="action-icon" onclick="largeModal(\''.route('Customer.list_account', ['id' => $row->id, 'view' => 0]).'\', \'Customer Installment\')"> <i class="ri-wallet-line" title="Installment"></i></a>'
                : null;
    
            $planNames = explode(', ', $row->plan_names);
            $planStatuses = explode(', ', $row->plan_status);
            
            // Combine plan names and statuses
            $combinedPlans = [];
            if (!empty($row->plan_names)) {
                foreach ($planNames as $index => $planName) {
                    $status = isset($planStatuses[$index]) ? $planStatuses[$index] : 'null'; // Default to 'null' if no status is available
                
                    // Conditional HTML based on status
                    $statusHtml = $status == '1' ? '<span class="badge bg-primary">In Progress</span>' : '<span class="badge bg-success">Completed</span>';
                
                    $combinedPlans[] = "$planName: $statusHtml";
                }
            }


            if (!empty($row->plan_names)) {
                $list = '<a href="javascript:void(0);" class="action-icon" onclick="largeModal(\''.route('Customer.list_account', ['id' => $row->id, 'view' => 1]).'\', \'List Account\')"> <i class="ri-eye-fill" title="Preview"></i></a>';
            } else {
                $list = '<a href="javascript:void(0);" class="action-icon" onclick="largeModal(\''.route('Customer.edit', ['id' => $row->id]).'\', \'Preview Customer\')"> <i class="ri-eye-fill" title="Preview"></i></a>';
            }
    
            $plan_details = !empty($combinedPlans)
                ? implode(', ', $combinedPlans)
                : '<span class="badge bg-danger">Incomplete</span>'
                    . (isset($reasons[$row->id]) ? '<br><small class="text-muted mw-reason" title="' . e($reasons[$row->id]) . '">' . e($reasons[$row->id]) . '</small>' : '');


            if (empty($combinedPlans)) {
                if (strtotime($row->created_at) + 86400 < strtotime(date('Y-m-d H:i:s'))) {
                    $delete_btn = '<a href="javascript:void(0);" class="action-icon" onclick="confirmModal(\'' . route('Customer.delete', ['id' => $row->id]) . '\', responseHandler)"> <i class="ri-delete-bin-line" title="Delete"></i></a>';
                } else {
                    $delete_btn = null;
                }
            } else {
                $delete_btn = null;
            }
            
            $nestedData = [
                'id' => $serialNumber,
                'name' => $row->fullname,
                'email' => $row->email,
                'phone' => e($row->phone) . ($row->referer_name ? '<br><small class="text-muted mw-referer" title="' . e($row->referer_name) . '">Ref: ' . e($row->referer_name) . '</small>' : ''),
                'plan' => $plan_details,
                'created_by_staff' => $row->created_by_staff ?: 'Self',
                'created_at' => $row->created_at->format('Y-m-d H:i:s'),
                'action' => $list . $tran . $delete_btn
            ];
    
            $data[] = $nestedData;
        }
    
        // JSON response
        $response = [
            "draw" => intval($draw),
            "recordsTotal" => intval($totalRecords),
            "recordsFiltered" => intval($records->total()),
            "data" => $data
        ];
    
        return response()->json($response);

    }

    /**
     * Export every customer matching the same filters and table search as the listing.
     */
    public function exportCsv(Request $request)
    {
        $orderableColumns = [
            0 => 'users.id',
            6 => 'users.created_at',
        ];
        $orderColumn = $orderableColumns[(int) $request->input('order_column', 0)] ?? 'users.id';
        $orderDirection = strtolower($request->input('order_direction', 'asc')) === 'desc' ? 'desc' : 'asc';

        $customers = $this->customerQuery($request)
            ->orderBy($orderColumn, $orderDirection)
            ->get();

        $reasons = $this->incompleteReasons($customers->whereNull('status')->pluck('id')->all());

        $fileName = 'customers-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($customers, $reasons) {
            $output = fopen('php://output', 'w');
            // Excel recognizes UTF-8 text correctly when this byte-order mark is present.
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['#', 'Name', 'Email', 'Mobile No', 'Referer Name', 'Plan', 'Incomplete Reason', 'Created By', 'Date']);

            foreach ($customers as $index => $customer) {
                fputcsv($output, [
                    $index + 1,
                    $customer->fullname,
                    $customer->email,
                    $customer->phone,
                    $customer->referer_name,
                    $this->customerPlanText($customer),
                    $reasons[$customer->id] ?? '',
                    $customer->created_by_staff ?: 'Self',
                    optional($customer->created_at)->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($output);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * One query source keeps DataTables and CSV results identical.
     */
    private function customerQuery(Request $request)
    {
        $query = User::whereNotIn('users.role_id', ['1', '2', '3'])
            ->leftJoin('redemptions', 'users.id', '=', 'redemptions.user_id')
            ->leftJoin('plans', 'redemptions.plan_id', '=', 'plans.id')
            ->leftJoin('users as creator', 'users.created_by_staff_id', '=', 'creator.id')
            ->select('users.id', 'users.fullname', 'users.email', 'users.phone', 'users.referer_name', 'users.status', 'users.created_at', 'creator.fullname as created_by_staff',
                DB::raw("GROUP_CONCAT(plans.name ORDER BY redemptions.plan_id SEPARATOR ', ') as plan_names"),
                DB::raw("GROUP_CONCAT(redemptions.status SEPARATOR ', ') as plan_status")
            )
            ->groupBy('users.id', 'users.fullname', 'users.email', 'users.phone', 'users.referer_name', 'users.status', 'users.created_at', 'creator.fullname');

        $searchValue = $request->input('search.value');
        if (!empty($searchValue)) {
            $query->where(function ($query) use ($searchValue) {
                $query->where('users.fullname', 'like', "%{$searchValue}%")
                    ->orWhere('users.email', 'like', "%{$searchValue}%")
                    ->orWhere('users.phone', 'like', "%{$searchValue}%")
                    ->orWhere('users.referer_name', 'like', "%{$searchValue}%");
            });
        }

        foreach (['name' => 'users.fullname', 'email' => 'users.email', 'phone' => 'users.phone'] as $filter => $column) {
            if ($request->filled($filter)) {
                $query->where($column, 'like', '%' . $request->input($filter) . '%');
            }
        }

        if ($request->input('status') !== null && $request->input('status') !== '') {
            if ($request->input('status') === 'null') {
                $query->whereNull('users.status');
            } else {
                $query->where('redemptions.status', $request->input('status'));
            }
        }

        // Signup date range (From / To, or a link from a dashboard box).
        foreach (['from' => '>=', 'to' => '<='] as $filter => $operator) {
            $date = $request->input($filter);
            if (is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                $query->whereDate('users.created_at', $operator, $date);
            }
        }

        // Dashboard box filters.
        $today = now()->toDateString();
        $hasInstalment = function ($query, callable $condition) {
            $query->whereExists(function ($sub) use ($condition) {
                $sub->selectRaw(1)->from('redemptions as r2')
                    ->join('redemption_items as ri2', 'ri2.redemption_id', '=', 'r2.id')
                    ->whereColumn('r2.user_id', 'users.id')
                    ->where('r2.status', 1)
                    ->where('ri2.status', 'pending');
                $condition($sub);
            });
        };
        $maturesIn = function ($query, int $monthsAhead) {
            $month = now()->startOfMonth()->addMonths($monthsAhead);
            $query->whereExists(fn ($sub) => $sub->selectRaw(1)->from('redemptions as r3')
                ->whereColumn('r3.user_id', 'users.id')
                ->where('r3.status', 1)
                ->whereDate('r3.maturity_date_start', '>=', $month->toDateString())
                ->whereDate('r3.maturity_date_start', '<=', $month->copy()->endOfMonth()->toDateString()));
        };
        match ($request->input('only')) {
            'registered' => $query->where('users.status', 1),
            'incomplete' => $query->whereNull('users.status'),
            'due' => $hasInstalment($query, fn ($q) => $q->whereDate('ri2.due_date_start', '<=', $today)),
            'overdue' => $hasInstalment($query, fn ($q) => $q->whereDate('ri2.due_date_end', '<', $today)),
            'maturing_this' => $maturesIn($query, 0),
            'maturing_next' => $maturesIn($query, 1),
            default => null,
        };

        return $query;
    }

    /**
     * Where each unfinished signup stopped, as [user id => text].
     * users.step: null until the details page is saved, 6 = details saved, 7+ = plan chosen.
     */
    private function incompleteReasons(array $userIds): array
    {
        if (!$userIds) {
            return [];
        }

        $users = DB::table('users as u')
            ->leftJoin('userdetails as d', 'd.user_id', '=', 'u.id')
            ->whereIn('u.id', $userIds)
            ->get(['u.id', 'u.step', DB::raw('d.ekyc IS NOT NULL as ekyc_done'), DB::raw('d.esign IS NOT NULL as esign_done')]);

        // An attempt left before the PayU page has no temp_user_id, so it is matched by phone, from this signup on.
        $payments = DB::table('users as u')
            ->join('temp_transactions as tt', function ($join) {
                $join->on('tt.temp_user_id', '=', 'u.id')
                    ->orOn(fn ($or) => $or->whereNull('tt.temp_user_id')
                        ->on('tt.phone', '=', 'u.phone')->on('tt.created_at', '>=', 'u.created_at'));
            })
            ->whereIn('u.id', $userIds)
            ->orderBy('tt.id')
            ->get(['u.id as user_id', 'tt.payment_status', 'tt.payment_response'])
            ->groupBy('user_id');

        return $users->mapWithKeys(function ($user) use ($payments) {
            $step = (int) $user->step;
            $reason = match (true) {
                $step >= 7 && $user->esign_done => $this->unpaidReason($payments->get($user->id)),
                $step >= 7 => 'Plan selected, e-sign not completed',
                $step === 6 => 'Details filled, plan not selected',
                (bool) $user->ekyc_done => 'Aadhaar verified, details not filled',
                default => 'Mobile verified, Aadhaar not verified',
            };
            return [$user->id => $reason];
        })->all();
    }

    /** Reason text for a signup that reached payment, from its PayU attempts (oldest first). */
    private function unpaidReason($attempts): string
    {
        if (!$attempts) {
            return 'E-sign done, payment not started';
        }

        $failed = $attempts->where('payment_status', 'unpaid')->last();
        $failure = '';
        if ($failed) {
            $response = json_decode((string) $failed->payment_response, true) ?: [];
            $message = trim((string) ($response['error_Message'] ?? ''));
            $failure = match (true) {
                ($response['unmappedstatus'] ?? '') === 'userCancelled' => 'Payment cancelled by customer',
                $message !== '' && $message !== 'null' => 'Payment failed: ' . ucfirst(strtolower(rtrim($message, '.'))),
                default => 'Payment failed',
            };
        }

        if ($attempts->last()->payment_status === 'unpaid') {
            return $failure;
        }
        return 'Payment started but not completed' . ($failure ? ' (earlier: ' . $failure . ')' : '');
    }

    private function customerPlanText($customer): string
    {
        if (empty($customer->plan_names)) {
            return 'Incomplete';
        }

        $planNames = explode(', ', $customer->plan_names);
        $planStatuses = explode(', ', $customer->plan_status);

        return collect($planNames)->map(function ($planName, $index) use ($planStatuses) {
            $status = ($planStatuses[$index] ?? null) == '1' ? 'In Progress' : 'Completed';
            return "{$planName}: {$status}";
        })->implode(', ');
    }

    public function list_account($id, Request $request) {

        $view = $request->query('view');
        
        $info = DB::table('redemptions')
        ->select('redemptions.*', 'plans.name as plan_name')
        ->leftJoin('plans', 'redemptions.plan_id', '=', 'plans.id')
        ->where('redemptions.user_id', $id)
        ->orderBy('redemptions.id', 'desc')
        ->get();
        
        return view('backend.pages.customer.list_account', compact('info','view'));
    }

  
    public function edit($id, Request $request) {
        // Fetch user based on the given ID
        $user = User::find($id);
        $plan_id = $user->plan_id;

        $installment_amount = null;
        $esign = null;
    
        // Check if a transaction ID is passed in the request
        $transactionId = $request->query('transaction_id');
    
        if ($transactionId !== null) {
            // Fetch the plan_id associated with the given transaction ID
            $redemption = DB::table('redemptions')
                ->where('id', $transactionId)
                ->select('plan_id','esign')
                ->first();

            $redemption_items = DB::table('redemption_items')
                ->where('redemption_id', $transactionId)
                ->select('installment_amount')
                ->first();
    
            if ($redemption) {
                $plan_id = $redemption->plan_id;
                $installment_amount = $redemption_items->installment_amount;
                $esign = $redemption->esign;
            }
        }
    
        // Fetch user details and plan name
        $user_detail = DB::table('userdetails')->where('user_id', $id)->first();
        $plan_name = DB::table('plans')->where('id', $plan_id)->value('name');
    
        // Return the view with the fetched data
        return view('backend.pages.customer.edit', compact('user', 'user_detail', 'plan_name','installment_amount','esign'));
    }

    public function edit_details_prev($id, Request $request){
        $user = User::find($id);
        $plan_id = $user->plan_id;

        $user_detail = DB::table('userdetails')->where('user_id', $id)->first();
        $plan_name = DB::table('plans')->where('id', $plan_id)->value('name');
    
        return view('backend.pages.customer.details_edit', compact('user', 'user_detail', 'plan_name'));
    }
    
    public  function edit_details_admin(Request $request){

        $validator = Validator::make($request->all(), [

            'fullname' => 'required|string|regex:/^[A-Za-z\s,.\'\/&]+$/|min:3',
            // 'email' => 'required|email',

            'address' => ['required', 'string', 'regex:/^[A-Za-z0-9\s,.\/\'&]+$/i', 'min:3', 'max:350'],

            'pan_number' => 'nullable|string|regex:/^[A-Za-z0-9\s,.\'\/&]+$/|min:10|max:10',

            'nominee_name' => ['nullable', 'string', 'regex:/^[A-Za-z\s,.\'\/&]+$/', 'min:3', 'max:250'],
            'nominee_phone' => 'nullable|regex:/^\d{10}$/',
            'nominee_address' => ['nullable', 'string', 'regex:/^[A-Za-z0-9\s,.\/\'&]+$/i', 'min:3', 'max:250'],
            'nominee_relation' => ['nullable', 'string', 'regex:/^[A-Za-z\s,.\'\/&]+$/', 'min:3', 'max:350'],

            'dob' => ['required', 'date', function ($attribute, $value, $fail) {
                $dob = Carbon::parse($value);
                $age = $dob->diffInYears(Carbon::now());

                if ($age < 18) {
                    $fail('You must be at least 18 years old.');
                }
            }],

            'nominee_dob' => ['required', 'date', function ($attribute, $value, $fail) {
                $dob = Carbon::parse($value);
                $age = $dob->diffInYears(Carbon::now());

                if ($age < 18) {
                    $fail('You must be at least 18 years old.');
                }
            }],

            'spouse_name' => ['nullable', 'string', 'regex:/^[A-Za-z\s,.\/\'&]+$/i', 'min:3'],
            'marital_status' => 'required',
            'spouse_dob' => ['nullable', 'date'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'notification' => $validator->errors()->all()
            ], 200);
        }


        DB::table('users')->where('id', $request->input('user_id'))->update([
            'fullname' => $request->input('fullname'),
        ]);

        DB::table('userdetails')->where('user_id', $request->input('user_id'))->update([

            'address' => $request->input('address'),
            'dob' => $request->input('dob'),

            'pan_number' => strtoupper($request->input('pan_number')),

            'nominee_name' => $request->input('nominee_name'),
            'nominee_phone' => $request->input('nominee_phone'),
            'nominee_dob' => $request->input('nominee_dob'),
            'nominee_address' => $request->input('nominee_address'),
            'nominee_relation' => $request->input('nominee_relation'),

            'marital_status' => $request->input('marital_status'),

            'spouse_name' => $request->input('spouse_name'),
            'spouse_dob' => $request->input('spouse_dob'),
            'marriage_date' => $request->input('marriage_date'),
        ]);

        $response = [
            'status' => true,
            'notification' => 'User Profile Detail Update successfully!',
        ];

        return response()->json($response);
    }

    public function transaction($id, Request $request) {

        $transactionId = $request->query('transaction_id');
    
        if ($transactionId !== null) {
            // Fetch the plan_id associated with the given transaction ID
            $redemption = DB::table('redemptions')
                ->where('id', $transactionId)
                ->select(['id', 'plan_id'])
                ->first();
    
            if ($redemption) {
                $plan_id = $redemption->plan_id;
            }

        }


        
        $info = DB::table('users')
        ->select([
            'redemptions.id',
            'users.created_at',
            'redemptions.user_id',
            'users.plan_id',
            'plans.name',
            'plans.installment_period',
            'redemptions.maturity_date_start',
            'redemptions.maturity_date_end',
            'redemptions.plan_id as close_planid',
            'redemptions.status',
            'redemptions.closing_remark',
            'redemptions.closing_amount',
            'redemptions.closing_date',
            'redemptions.created_at as redemptions_created_at',
            'redemptions.id as redemptions_id',
        ])
        ->join('redemptions', 'users.id', '=', 'redemptions.user_id')
        ->join('plans', 'redemptions.plan_id', '=', 'plans.id')
        ->where('users.id',$id)
        ->where('redemptions.id', $transactionId)
        ->where('redemptions.plan_id', $plan_id)
        // ->orderBy('redemptions.id', 'desc')
        ->get()->first();
        
        $transactions = DB::table('transactions')->where('user_id',$id)->where('payment_status','paid')->get();

        $redemption_items = DB::table('redemption_items')->where('redemption_id',$info->id)->get();

        //--closing amout
        $currentDate = Carbon::now()->format('Y-m-d');
        
        if (Carbon::parse($currentDate)->between(Carbon::parse($info->maturity_date_start), Carbon::parse($info->maturity_date_end))) {
            $total_amount_at_closing = $redemption_items->where('status', 'paid')->sum('receivable_amount');
        } else {
            $total_amount_at_closing = $redemption_items->where('status', 'paid')->sum('installment_amount');
        }
        //--closing amout

        return view('backend.pages.customer.transaction', compact('info','transactions','redemption_items','total_amount_at_closing'));
    }

    
    public function delete($id) {
        
        $User = User::find($id);

        if (!$User) {
            $response = [
                'status' => true,
                'notification' => 'User not found!',
            ];
        }
    
        DB::table('userdetails')->where('user_id', $id)->delete();

        $User->delete();


        $response = [
            'status' => true,
            'notification' => 'User deleted successfully!',
        ];

        return response()->json($response);
    }  
    
    public function status($id, $status) { 
        $User = User::find($id);
        $User->status = $status;
        $User->save();

        return redirect(route('Customer.index'))->with('success', 'Status changed successfully!');
    } 
    
    public function close_plan_form($id, Request $request) {

        $redemptionsId = $request->query('redemptions_id');
    

        $info = DB::table('users')
        ->select([
            'redemptions.id',
            'redemptions.user_id',
            'redemptions.plan_id',
            'redemptions.maturity_date_start',
            'redemptions.maturity_date_end',
            'redemptions.status',
            'redemptions.closing_remark',
            'redemptions.closing_date',
        ])
        ->join('plans', 'users.plan_id', '=', 'plans.id')
        ->join('redemptions', 'users.id', '=', 'redemptions.user_id')
        ->where('users.id',$id)
        ->where('redemptions.id', $redemptionsId)
        ->where('redemptions.status', 1)
        ->get()->first();
        

        $redemption_items = DB::table('redemption_items')->where('redemption_id',$info->id)->get();

        //--closing amout
        $currentDate = Carbon::now()->format('Y-m-d');
        
        if (Carbon::parse($currentDate)->between(Carbon::parse($info->maturity_date_start), Carbon::parse($info->maturity_date_end))) {
            $total_amount_at_closing = $redemption_items->where('status', 'paid')->sum('receivable_amount');
        } else {
            $total_amount_at_closing = $redemption_items->where('status', 'paid')->sum('installment_amount');
        }

        //--closing amout
        return view('backend.pages.customer.closing_form', compact('info','redemption_items','total_amount_at_closing'));
    }

    public function close_plan(Request $request){
        $validator = Validator::make($request->all(), [
            'remark' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'notification' => $validator->errors()->all()
            ], 200);
        } 

        $id = $request->input('user_id');
        $redemptionsid = $request->input('redemptionsid');

        DB::table('redemptions')->where('user_id',$id)->where('id',$redemptionsid)->update([
            'closing_date' => date('Y-m-d'),
            'closing_remark' => $request->input('remark'),
            'closing_amount' => $request->input('closing_amount'),
            'status' => 0,
        ]);

        $this->sendClosePlanEmail((int) $id, (int) $redemptionsid, $request->input('closing_amount'));

        $response = [
            'status' => true,
            'notification' => 'Plan Close successfully!',
        ];

        return response()->json($response);
    }

    /**
     * Build and send closing plan notifications: email, SMS, and WATI (WhatsApp).
     */
    protected function sendClosePlanEmail(int $userId, int $redemptionId, string $closingAmountStored): void
    {
        $user = DB::table('users')->where('id', $userId)->first(['email', 'fullname', 'phone']);
        if (!$user) {
            return;
        }

        $redemption = DB::table('redemptions')
            ->where('id', $redemptionId)
            ->where('user_id', $userId)
            ->first(['plan_id', 'closing_date', 'closing_remark', 'closing_amount']);
        if (!$redemption) {
            return;
        }

        $plan = DB::table('plans')->where('id', $redemption->plan_id)->first(['name']);
        $planName = $plan ? $plan->name : 'N/A';
        $closingDateFormatted = date('d M Y', strtotime($redemption->closing_date));
        $receivedAtClosing = $closingAmountStored ?: $redemption->closing_amount;

        $smsController = new SmsController();

        if (!empty($user->email)) {
            $redemptionItems = DB::table('redemption_items')
                ->where('redemption_id', $redemptionId)
                ->whereIn('status', ['paid', 'request_approval'])
                ->orderBy('installment_no')
                ->get();

            $isProfitPlan = (int) $redemption->plan_id === 1;
            $installmentRows = [];
            $sr = 1;
            foreach ($redemptionItems as $item) {
                $tx = $item->transaction_id
                    ? DB::table('transactions')->where('id', $item->transaction_id)->value('payment_type')
                    : null;
                $paymentLabel = $this->paymentTypeLabel($tx);
                $goldOrProfit = $isProfitPlan
                    ? ($item->receivable_amount ?? '-')
                    : (gold_prifix($item->receivable_gold ?? null));
                $installmentRows[] = [
                    'sr_no' => $sr++,
                    'receipt_date' => $item->receipt_date ? date('d M Y', strtotime($item->receipt_date)) : '-',
                    'due_date' => date('d M Y', strtotime($item->due_date_start)),
                    'installment_no' => $item->installment_no,
                    'installment_amount' => $item->installment_amount,
                    'gold_or_profit' => $goldOrProfit,
                    'payment_type' => $paymentLabel,
                ];
            }
            $goldOrProfitColumnLabel = (int) $redemption->plan_id === 1 ? 'Profit Amount' : 'Reserved Gold (22K)';

            $smsController->email_close_plan_successful(
                $user->email,
                $user->fullname ?? 'Customer',
                $planName,
                $closingDateFormatted,
                $redemption->closing_remark ?? '-',
                $receivedAtClosing,
                $goldOrProfitColumnLabel,
                $installmentRows
            );
        }

        if (!empty($user->phone)) {
            // $smsController->smsgatewayhub_plan_closed($user->phone, $planName, $receivedAtClosing);
            // $smsController->wati_plan_closed(
            //     $user->phone,
            //     $user->fullname ?? 'Customer',
            //     $planName,
            //     $receivedAtClosing,
            //     $closingDateFormatted
            // );
        }
    }

    /**
     * Map transaction payment_type to display label.
     */
    protected function paymentTypeLabel(?string $paymentType): string
    {
        $map = [
            'payu' => 'PayU',
            'cashpay' => 'Cash Pay',
            'upipay' => 'UPI',
            'checkpay' => 'Check Pay',
        ];
        return $paymentType ? ($map[$paymentType] ?? $paymentType) : 'N/A';
    }


    public function manual_pay_form($id) {

        $redemption_items = DB::table('redemption_items')->where('id',$id)->get()->first();

        $user_id = DB::table('redemptions')->where('id',$redemption_items->redemption_id)->where('status',1)->value('user_id');

        //--closing amout
        $currentDate = Carbon::now()->format('Y-m-d');

        $dueDateStart = Carbon::parse($redemption_items->due_date_start);
        

        if ($currentDate < $dueDateStart->format('Y-m-d') || Carbon::parse($currentDate)->between(Carbon::parse($redemption_items->due_date_start), Carbon::parse($redemption_items->due_date_end))) {
            $pay_date = custom_date_change($redemption_items->due_date_start)." to ".custom_date_change($redemption_items->due_date_end);
        } else {
            $pay_date = custom_date_change($redemption_items->due_date_start)." to ".custom_date_change($redemption_items->due_date_end)." -- Penalty will be charged";
        }

        return view('backend.pages.customer.manual_pay_form', compact('redemption_items','pay_date','user_id'));
        
    }


    public function manual_payment(Request $request){
        $validator = Validator::make($request->all(), [
            'payment_method' => 'required',
            'transaction_id' => [
                'nullable',
                Rule::unique('transactions', 'payment_id')
            ],
            'transaction_slip' => 'nullable|mimes:png,jpg,jpeg|max:2048', // 2048 KB = 2 MB
        ], [
            'payment_method.required' => 'The Payment Method is required.',
            'transaction_id.unique' => 'The Transaction ID has already been used.',
            'transaction_slip.mimes' => 'The Transaction Slip must be a file of type: png, jpg, jpeg.',
            'transaction_slip.max' => 'The Transaction Slip may not be greater than 2 MB.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'notification' => $validator->errors()->all()
            ], 200);
        }
        

        $amount = $request->amount;

        if($request->hasFile('transaction_slip')) {
            $file = $request->file('transaction_slip');
            // Remove spaces from the filename
            $filename = str_replace(' ', '_', $file->getClientOriginalName());
            // Store the file and get the path
            $path = $file->storeAs('transaction_Slip', $filename, 'public');
        } else {
            $path = null;
        }
        
        $data = [
            'user_id' => $request->user_id,
            'payment_id' => $request->transaction_id,
            'payment_amount' => $amount,
            'payment_type' => $request->payment_method,
            'transaction_Slip' => $path,
            'created_at' => date('Y-m-d H:i:s'),
        ];

        $ip = ip_info();
        $ip_data = json_decode($ip, true); 

        //update order
        $transactions_id = DB::table('transactions')->insertGetId([
            'user_id' => $request->user_id,
            'payment_id' => $request->transaction_id,
            'payment_amount' => $amount,
            'payment_response' => json_encode($data),
            'payment_type' => $request->payment_method,
            'payment_status' => 'paid',
            'ip_data'        => $ip,
            'location'       => $ip_data['city'] ?? '-',
            'user_behalf'    => auth()->user()->id,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ]);

        $redemption = DB::table('redemptions')
            ->where('user_id', $request->user_id)
            ->where('status', 1)
            ->first(['id','plan_id']);
    
        if ($redemption) {
            // Fetch the redemption item
            // $redemption_items = DB::table('redemption_items')
            //     ->where('redemption_id', $redemption->id)
            //     ->where('status', 'pending')
            //     ->first(['id', 'due_date_start', 'due_date_end', 'installment_no']);

            $redemption_items = DB::table('redemption_items')
                ->where('id', $request->redemption_items_id)
                ->where('status', 'pending')
                ->first(['id', 'due_date_start', 'due_date_end', 'installment_no']);
        
            if ($redemption_items) {
                // $currentDate = Carbon::now()->format('Y-m-d');

                // $dueDateStart = Carbon::parse($redemption_items->due_date_start);
        
                // // Check if the current date lies between due_date_start and due_date_end
                // // if (Carbon::parse($currentDate)->between(Carbon::parse($redemption_items->due_date_start), Carbon::parse($redemption_items->due_date_end))) {

                // if ( $currentDate < $dueDateStart->format('Y-m-d') || Carbon::parse($currentDate)->between(Carbon::parse($redemption_items->due_date_start), Carbon::parse($redemption_items->due_date_end))) {

                //     $plan_receivable_percentage = DB::table('plans')->where('id', $redemption->plan_id)->value('receivable_percentage_on_time');

                //     $percentage = $plan_receivable_percentage;
                //     $additionalAmount = ($amount * $percentage) / 100;
                //     $totalAmount = $amount + $additionalAmount;

                //     DB::table('redemption_items')->where('id', $redemption_items->id)->update([
                //         'transaction_id' => $transactions_id,
                //         'receivable_amount' => $totalAmount,
                //         'status' => 'paid',
                //         'receipt_date' => Carbon::now()->format('Y-m-d H:i:s'),
                //     ]);

                // } else {

                //     DB::table('redemption_items')->where('id', $redemption_items->id)->update([
                //         'transaction_id' => $transactions_id,
                //         'receivable_amount' => $amount,
                //         'status' => 'paid',
                //         'remarks' => 'penalty for late payment of installment',
                //         'receipt_date' => Carbon::now()->format('Y-m-d H:i:s'),
                //     ]);

                // }


                // Get the current date
                $currentDate = Carbon::now()->format('Y-m-d');

                // Parse the due date start and end
                $dueDateStart = Carbon::parse($redemption_items->due_date_start);
                $dueDateEnd = Carbon::parse($redemption_items->due_date_end);

                // Check if the current date is less than the due date start or between the due date start and end
                if ($currentDate < $dueDateStart->format('Y-m-d') || Carbon::parse($currentDate)->between($dueDateStart, $dueDateEnd)) {
                    // Get the receivable percentage on time from the plans table
                    $planReceivablePercentage = DB::table('plans')->where('id', $redemption->plan_id)->value('receivable_percentage_on_time');
                    
                    // Calculate the additional amount
                    $additionalAmount = ($amount * $planReceivablePercentage) / 100;
                    $totalAmount = $amount + $additionalAmount;

                    // Update the redemption items table
                    DB::table('redemption_items')->where('id', $redemption_items->id)->update([
                        'transaction_id' => $transactions_id,
                        'receivable_amount' => $totalAmount,
                        'receivable_gold' => gold_amount($totalAmount),
                        'status' => auth()->user()->id == 1 ? 'paid' : 'request_approval', // Use a ternary operator for condition
                        'receipt_date' => Carbon::now()->format('Y-m-d H:i:s'),
                    ]);
                } else {
                    // Update the redemption items table with penalty remarks
                    DB::table('redemption_items')->where('id', $redemption_items->id)->update([
                        'transaction_id' => $transactions_id,
                        'receivable_amount' => $amount,
                        'receivable_gold' => gold_amount($amount),
                        'status' => auth()->user()->id == 1 ? 'paid' : 'request_approval', // Use a ternary operator for condition
                        'remarks' => 'penalty for late payment of installment',
                        'receipt_date' => Carbon::now()->format('Y-m-d H:i:s'),
                    ]);
                }

                $installment = $redemption_items->installment_no;

                $plan_period = DB::table('plans')->where('id', $redemption->plan_id)->value('installment_period');

                $plan_period = (int) $plan_period;

                if($installment != $plan_period){
                    // Update the next installment to pending
                    $next = $redemption_items->installment_no + 1;
                    DB::table('redemption_items')
                        ->where('redemption_id', $redemption->id)
                        ->where('installment_no', $next)
                        ->update(['status' => 'pending']);
                }
        



            } else {
                session()->flash('toastr', [
                    'type' => 'error',
                    'message' => 'Somthing went wrong',
                    'title' => 'error'
                ]);
            }

        } else{
            session()->flash('toastr', [
                'type' => 'error',
                'message' => 'Plan has been Expire',
                'title' => 'error'
            ]);
        }

        /*------------ success stuff --------------*/

        session()->flash('toastr', [
            'type' => 'success',
            'message' => 'Manual Installment Paid Successfully',
            'title' => 'Success'
        ]);

        if ($installment == 1) {
            $installment .= 'st';
        } elseif ($installment == 2) {
            $installment .= 'nd';
        } elseif ($installment == 3) {
            $installment .= 'rd';
        } else {
            $installment .= 'th';
        }

        $plan_name = DB::table('plans')->where('id', $redemption->plan_id)->value('name');

        $phone_email = DB::table('users')->where('id', $request->user_id)->select('phone', 'email', 'fullname')->first();
    
        $sms = (new SmsController)->smsgatewayhub_installment_payment_successful($phone_email->phone, $installment, $amount);

        $email_templet = (new SmsController)->email_installment_payment_successful($phone_email->email, $installment, $amount, $plan_name ?? '');

        $wati_payment_success = (new SmsController)->wati_payment_success($phone_email->phone, $phone_email->fullname, $installment, $plan_name ?? '', $amount);

        $response = [
            'status' => true,
            'notification' => 'Manual Payment Installment successfully!',
        ];

        return response()->json($response);

    }
    

}
