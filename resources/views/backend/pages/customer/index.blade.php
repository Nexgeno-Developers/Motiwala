@extends('backend.layouts.app')

@section('page.name', 'Customer Overview')

@section('page.content')
<div class="card">
    <div class="card-body">
        {{-- <div class="row mb-2">
           <div class="col-sm-5">
              <h3>List</h3>
           </div>
           <div class="col-sm-7">
              <div class="text-sm-end">
                  <a href="javascript:void(0);" class="btn btn-danger mb-2" onclick="largeModal('{{ url(route('cms.add')) }}', 'Add PAGE')"><i class="mdi mdi-plus-circle me-2"></i> Add PAGE</a>
              </div>
           </div>
           <!-- end col-->
        </div> --}}

        <div class="table-responsive">

            @php
                $onlyLabels = ['registered' => 'New customers (registered)', 'incomplete' => 'Incomplete signups', 'due' => 'Customers with an instalment due', 'overdue' => 'Customers with an overdue instalment', 'maturing_this' => 'Plans maturing in ' . now()->format('F Y'), 'maturing_next' => 'Plans maturing in ' . now()->startOfMonth()->addMonth()->format('F Y')];
                $only = array_key_exists((string) request('only'), $onlyLabels) ? request('only') : null;
            @endphp
            @include('backend.partials.list_filter_note', ['clearUrl' => route('Customer.index'), 'what' => $only ? $onlyLabels[$only] : null])

            <form id="search-form">
                <input type="hidden" id="only" name="only" value="{{ $only }}">
                <div class="row">
                    @if ($canCreateStaffRegistrationLink)
                        <div class="col-12">
                            <div class="border rounded-3 bg-light p-3 mb-4">
                                <div class="row g-2 align-items-end">
                                    <div class="col-12 col-md-5 col-lg-4">
                                        <label for="registration-staff-link" class="form-label mb-1">Staff registration link</label>
                                        <select id="registration-staff-link" class="form-select" @if(auth()->user()->role_id == 3) disabled @endif>
                                            @if(auth()->user()->role_id == 1)
                                                <option value="">--- Select staff member ---</option>
                                            @endif
                                            @foreach ($staffMembers as $staffMember)
                                                <option value="{{ $staffMember['id'] }}" @selected($selectedRegistrationStaffId == $staffMember['id'])>
                                                    {{ $staffMember['fullname'] }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-auto">
                                        <button type="button" id="copy-registration-link" class="btn btn-primary w-100" @if(!$selectedRegistrationStaffId) disabled @endif>
                                            <i class="ri-file-copy-line me-1"></i> Copy Registration URL
                                        </button>
                                    </div>
                                    <div class="col-12 col-lg">
                                        <p class="text-muted small mb-0">This link attributes each new customer registration to the selected staff member.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="col-12 col-md-6 col-lg-2">
                        <div class="form-group mb-3">
                            <label for="name" class="form-label">Name:</label>
                            <input type="text" class="form-control" id="name" name="name">
                        </div>
                    </div>

                    <div class="col-12 col-md-6 col-lg-2">
                        <div class="form-group mb-3">
                            <label for="email" class="form-label">Email:</label>
                            <input type="email" class="form-control" id="email" name="email">
                        </div>
                    </div>

                    <div class="col-12 col-md-6 col-lg-2">
                        <div class="form-group mb-3">
                            <label for="phone" class="form-label">Mobile No:</label>
                            <input type="text" class="form-control" id="phone" name="phone">
                        </div>
                    </div>

                    {{-- <div class="col-md-3">
                        <div class="form-group mb-3">
                            <label for="zone" class="form-label">Zone:</label>
                            <select class="form-select" id="zone" name="zone">
                                <option value="">--- Select ---</option>
                                <option value="0">Main</option>
                                <option value="1">City</option>
                                <option value="2">Country</option>
                            </select>
                        </div>
                    </div> --}}

                    
                    <div class="col-6 col-md-3 col-lg-2">
                        <div class="form-group mb-3">
                            <label for="from" class="form-label">Signed up from:</label>
                            <input type="date" class="form-control" id="from" name="from" value="{{ preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) request('from')) ? request('from') : '' }}">
                        </div>
                    </div>

                    <div class="col-6 col-md-3 col-lg-2">
                        <div class="form-group mb-3">
                            <label for="to" class="form-label">To:</label>
                            <input type="date" class="form-control" id="to" name="to" value="{{ preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) request('to')) ? request('to') : '' }}">
                        </div>
                    </div>

                    <div class="col-12 col-md-6 col-lg-2">
                        <div class="form-group mb-3">
                            <label for="status" class="form-label">Status:</label>
                            <select class="form-select" id="status1" name="status">
                                <option value="">All</option>
                                <option value="1" @selected(request('status') === '1')>In Progress</option>
                                <option value="0" @selected(request('status') === '0')>Completed</option>
                                <option value="null">Incomplete</option>
                            </select>
                        </div>
                    </div>

                    <div class="col-12 col-lg-4 d-flex align-items-end">
                        <div class="form-group mb-3 d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-primary py-1 rounded-3">Search</button>
                            <button type="button" id="export-csv" class="btn btn-success py-1 rounded-3">Export CSV</button>
                        </div>
                    </div>

                </div>
            </form>

            <hr>
            <br>

            <table id="basic-datatable1" class="table dt-responsive nowrap w-100">
                <thead>
                    <tr>
                        <th data-priority="5">#</th>
                        <th data-priority="1">Name</th>
                        <th data-priority="6">Email</th>
                        <th data-priority="4">Mobile No</th>
                        <th data-priority="4">Plan</th>
                        <th>Created By</th>
                        {{-- <th>Plan Status</th> --}}
                        <th data-priority="3">Created Date</th>
                        <th data-priority="2">Action</th> 
                    </tr>
                </thead>
            </table>
        </div>

   </div>
   <!-- end card-body-->
</div>
@endsection

@section("page.scripts")
<script>
    var responseHandler = function(response) {
        location.reload();
    }

    $(document).ready(function() {
        var dataTable;

        function initializeDataTable() {
            dataTable = $('#basic-datatable1').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('Customer.data') }}",
                    data: function (d) {
                        d.name = $('#name').val();
                        d.email = $('#email').val();
                        d.phone = $('#phone').val();
                        d.status = $('#status1').val();
                        d.from = $('#from').val();
                        d.to = $('#to').val();
                        d.only = $('#only').val();
                    }
                },
                columns: [
                    { data: 'id' },
                    { data: 'name', orderable: false},
                    { data: 'email', orderable: false},
                    { data: 'phone', orderable: false},
                    { data: 'plan', orderable: false},
                    { data: 'created_by_staff', orderable: false},
                    /*{ data: 'status', orderable: false},*/
                    { data: 'created_at', orderable: false, render: function (value, type) {
                        // '2026-11-02 15:04:05' shown as '02 Nov 2026' with the time below it.
                        var p = /^(\d{4})-(\d{2})-(\d{2}) (\d{2}):(\d{2})/.exec(value || '');
                        if (type !== 'display' || !p) { return value; }
                        var months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                        return p[3] + ' ' + months[p[2] - 1] + ' ' + p[1] + '<br><small class="text-muted">' + (p[4] % 12 || 12) + ':' + p[5] + (p[4] < 12 ? ' AM' : ' PM') + '</small>';
                    }},
                    { data: 'action', name: 'action', orderable: false, searchable: false },
                ],
                dom: '<"row"<"col-md-6"l><"col-md-6"f>><"row"<"col-md-12"i>>tip',
            });
        }

        $('#search-form').submit(function(e) {
            e.preventDefault();
            if ($.fn.DataTable.isDataTable('#basic-datatable1')) {
                dataTable.destroy();
            }
            initializeDataTable();
        });

        $('#export-csv').on('click', function() {
            var params = {
                name: $('#name').val(),
                email: $('#email').val(),
                phone: $('#phone').val(),
                status: $('#status1').val(),
                from: $('#from').val(),
                to: $('#to').val(),
                only: $('#only').val(),
            };

            if (dataTable) {
                var order = dataTable.order()[0] || [0, 'asc'];
                params['search[value]'] = dataTable.search();
                params.order_column = order[0];
                params.order_direction = order[1];
            }

            window.location.href = "{{ route('Customer.export.csv') }}?" + $.param(params);
        });

        var registrationStaffTokens = @json($registrationStaffTokens);

        $('#registration-staff-link').on('change', function() {
            $('#copy-registration-link').prop('disabled', !this.value);
        });

        $('#copy-registration-link').on('click', function() {
            var staffId = $('#registration-staff-link').val();
            if (!staffId) {
                return;
            }

            var encryptedStaff = registrationStaffTokens[staffId];
            if (!encryptedStaff) {
                return;
            }

            var registrationUrl = "{{ route('account.new.enrollment.page') }}?staff_registration=1&staff=" + encodeURIComponent(encryptedStaff);
            var button = $(this);

            navigator.clipboard.writeText(registrationUrl).then(function() {
                button.text('URL Copied');
                setTimeout(function() { button.text('Copy Registration URL'); }, 2000);
            }).catch(function() {
                window.prompt('Copy this registration URL:', registrationUrl);
            });
        });

        initializeDataTable();
    });

</script>
@endsection
