@extends(Session::has('user_id') ? 'frontend.layouts.app2' : 'frontend.layouts.app')

@section('page.title', 'Motiwala')

@section('page.description', 'Motiwala')

@section('page.type', 'website')

@section('page.content')

<style>
    .main {
        min-height: 55vh;
        display: flex;
        flex-direction: column;
    }
</style>



    <!-- -------------------- career banner start ---------------- -->

    <section class="inner_page_banner">
        <img src="/assets/frontend/images/innwe_imagebanner.png" class="d-block w-100" alt="...">
    </section>


    <main class="main">
        <section class="openaccount pt-md-5 pt-3 pb-md-5 pb-5 ">
            <div class="container">
                <div class="row">



                <div class="col-md-12">


            {{-- @php
                
                if (Session::has('step') && Session::get('step') == 1) {
                    $value = 0;
                } elseif (Session::has('step') && Session::get('step') == 3) {
                    $value = 20;
                } elseif (Session::has('step') && Session::get('step') == 4) {
                    $value = 20;
                } elseif (Session::has('step') && Session::get('step') == 6) {
                    $value = 35;
                } elseif (Session::has('step') && Session::get('step') == 7) {
                    $value = 55;
                } elseif (Session::has('step') && Session::get('step') == 8) {
                    $value = 70;
                } elseif (Session::has('step') && Session::get('step') == 12) {
                    $value = 85;
                } elseif (Session::has('payment') && Session::get('payment') == 1) {
                    $value = 100;
                } else {
                    $value = 0;
                }

            @endphp --}}

            {{-- <div class="accordion" id="accordionExample">
                <div class="steps">
                    <progress id="progress" value={{ $value }} max=100 ></progress>
                    <div class="step-item">
                        <button class="step-button text-center" type="button" data-toggle="collapse"
                            data-target="#collapseOne" @if(Session::get('step') >= 1) aria-expanded="true" @else aria-expanded="false" @endif aria-controls="collapseOne">
                            1
                        </button>
                    </div>
                    <div class="step-item">
                        <button class="step-button text-center collapsed" type="button" data-toggle="collapse"
                            data-target="#collapseTwo" @if(Session::get('step') > 2) aria-expanded="true" @else faria-expanded="alse "@endif aria-controls="collapseTwo">
                            2
                        </button>
                    </div>
                    <div class="step-item">
                        <button class="step-button text-center collapsed" type="button" data-toggle="collapse"
                            data-target="#collapseThree" @if(Session::get('step') > 5) aria-expanded="true" @else faria-expanded="alse "@endif aria-controls="collapseThree">
                            3
                        </button>
                    </div>

                    <div class="step-item">
                        <button class="step-button text-center collapsed" type="button" data-toggle="collapse"
                            data-target="#collapseThree" @if(Session::get('step') > 6) aria-expanded="true" @else faria-expanded="alse "@endif aria-controls="collapseThree">
                            4
                        </button>
                    </div>

                    <div class="step-item">
                        <button class="step-button text-center collapsed" type="button" data-toggle="collapse"
                            data-target="#collapseThree" @if(Session::get('step') > 7) aria-expanded="true" @else faria-expanded="alse "@endif aria-controls="collapseThree">
                            5
                        </button>
                    </div>

                    <div class="step-item">
                        <button class="step-button text-center collapsed" type="button" data-toggle="collapse"
                            data-target="#collapseThree" @if(Session::get('step') > 8) aria-expanded="true" @else faria-expanded="alse "@endif aria-controls="collapseThree">
                            6
                        </button>
                    </div>

                    <div class="step-item">
                        <button class="step-button text-center collapsed" type="button" data-toggle="collapse"
                            data-target="#collapseThree" @if(Session::get('step') > 12) aria-expanded="true" @else faria-expanded="alse "@endif aria-controls="collapseThree">
                            7
                        </button>
                    </div>

                    {{-- <div class="step-item">
                        <button class="step-button text-center collapsed" type="button" data-toggle="collapse"
                            data-target="#collapseThree" @if(Session::get('step') > 9) aria-expanded="true" @else faria-expanded="alse "@endif aria-controls="collapseThree">
                            8
                        </button>
                    </div>

                    <div class="step-item">
                        <button class="step-button text-center collapsed" type="button" data-toggle="collapse"
                            data-target="#collapseThree" @if(Session::get('step') > 11) aria-expanded="true" @else faria-expanded="alse "@endif aria-controls="collapseThree">
                            9
                        </button>
                    </div>

                    <div class="step-item">
                        <button class="step-button text-center collapsed" type="button" data-toggle="collapse"
                            data-target="#collapseThree" @if(Session::get('step') > 13) aria-expanded="true" @else faria-expanded="alse "@endif aria-controls="collapseThree">
                            10
                        </button>
                    </div>


                </div>

            </div> --}}

                </div>
                    <!-- <div class="col-md-12" id="page-heading">
                        <h4 class="title_heading text-center black_color pb-3 heading_font">Open New Account</h4>
                    </div> -->
                    <div class="col-md-12">

                        @include('frontend.pages.online_enrollment.reg_form')


                    </div>
                </div>
            </div>
        </section>
    </main>

@endsection

@section('component.scripts')
    <script>
        /*
        window.addEventListener('beforeunload', function() {

            // Create an XMLHttpRequest object
            var xhr = new XMLHttpRequest();

            // Specify the URL to hit using the route name
            var url = '{{ route("clear-data") }}';

            // Send a GET request to the URL asynchronously
            xhr.open('GET', url, true);
            xhr.send();

        });
        */

        function back_to_privious(){
            // Create an XMLHttpRequest object
            var xhr = new XMLHttpRequest();

            // Specify the URL to hit using the route name
            var url = '{{ route("get-privious-page") }}';

            // Send a GET request to the URL asynchronously
            xhr.open('GET', url, true);
            xhr.send();

            setTimeout(function () {
                location.reload();
            }, 1000);

        }

        function normalizeMessage(message) {
            if (Array.isArray(message)) {
                return message.filter(Boolean).join('<br>') || 'Please try again.';
            }
            if (typeof message === 'string' && message.trim() !== '') return message;
            return 'Please try again.';
        }

        function extractAjaxErrorMessage(xhr) {
            try {
                const json = xhr?.responseJSON;
                if (json?.response_message?.message) return normalizeMessage(json.response_message.message);
                if (json?.message) return normalizeMessage(json.message);
            } catch (e) {}
            return 'Something went wrong. Please try again after some time.';
        }

        function getCsrfToken() {
            return $('meta[name="csrf-token"]').attr('content') || '{{ csrf_token() }}';
        }

        function applyCsrfToken(token) {
            if (!token) return;
            $('meta[name="csrf-token"]').attr('content', token);
            $('input[name="_token"]').val(token);
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': token
                }
            });
        }

        let __csrfRefreshPromise = null;
        function refreshCsrfToken() {
            if (__csrfRefreshPromise) return __csrfRefreshPromise;

            __csrfRefreshPromise = $.ajax({
                url: '{{ route("csrf.refresh") }}',
                type: 'GET',
                dataType: 'json',
                cache: false,
                timeout: 15000
            }).done(function (resp) {
                if (resp && resp.token) applyCsrfToken(resp.token);
            }).always(function () {
                __csrfRefreshPromise = null;
            });

            return __csrfRefreshPromise;
        }

        // Centralized CSRF-safe AJAX:
        // - always uses latest meta CSRF token
        // - on 419 (TokenMismatch / session expired), refresh token and retry once
        function csrfAjax(options) {
            let willRetryCurrent = false;
            let hasRetried = false;
            const userError = options.error;
            const userComplete = options.complete;

            function isSameOrigin(url) {
                try {
                    const u = new URL(url, window.location.href);
                    return u.origin === window.location.origin;
                } catch (e) {
                    return true;
                }
            }

            function request() {
                const token = getCsrfToken();
                const headers = Object.assign({}, options.headers || {});
                let data = options.data;
                if (token && isSameOrigin(options.url || '')) {
                    if (!headers['X-CSRF-TOKEN'] && !headers['x-csrf-token']) {
                        headers['X-CSRF-TOKEN'] = token;
                    }

                    // Keep request body token in sync (Laravel prefers `_token` from body over header).
                    if (typeof data === 'string') {
                        if (data.indexOf('_token=') !== -1) {
                            data = data.replace(/(^|&)_token=[^&]*/g, `$1_token=${encodeURIComponent(token)}`);
                        } else {
                            data = data + (data.length ? '&' : '') + `_token=${encodeURIComponent(token)}`;
                        }
                    } else if (data && typeof data === 'object') {
                        if (typeof FormData !== 'undefined' && data instanceof FormData) {
                            try { data.set('_token', token); } catch (e) {}
                        } else {
                            data = Object.assign({}, data, { _token: token });
                        }
                    }
                }

                return $.ajax(Object.assign({}, options, {
                    headers,
                    data,
                    error: function (xhr, status, error) {
                        if (!hasRetried && xhr && xhr.status === 419 && isSameOrigin(options.url || '')) {
                            willRetryCurrent = true;
                            hasRetried = true;

                            toastr.info('Session expired. Refreshing security token…', 'Please wait');

                            refreshCsrfToken().done(function () {
                                willRetryCurrent = false;
                                request();
                            }).fail(function () {
                                willRetryCurrent = false;
                                toastr.error('Your session expired. Please refresh the page and try again.', 'Error');
                                if (typeof userError === 'function') userError(xhr, status, error);
                                if (typeof userComplete === 'function') userComplete(xhr, status);
                            });
                            return;
                        }

                        if (typeof userError === 'function') userError(xhr, status, error);
                    },
                    complete: function (xhr, status) {
                        // Skip the first attempt's complete when we are going to retry (keep loaders intact).
                        if (willRetryCurrent) return;
                        if (typeof userComplete === 'function') userComplete(xhr, status);
                    }
                }));
            }

            return request();
        }

        function formatCountdownMMSS(totalSeconds) {
            const minutes = Math.floor(totalSeconds / 60);
            const seconds = totalSeconds % 60;
            return String(minutes).padStart(2, '0') + ':' + String(seconds).padStart(2, '0');
        }

        function otpCooldownKey(phone) {
            const safePhone = (phone || '').toString().replace(/\D/g, '') || 'unknown';
            return `otp_resend_available_at_${safePhone}`;
        }

        function initOtpResendCooldown() {
            const $resendBtn = $('#resendOTPButton');
            const $timerWrap = $('#resendOtpTimerWrap');
            const $countdown = $('#resendOtpCountdown');

            if (!$resendBtn.length || !$timerWrap.length || !$countdown.length) return;

            const phone = $resendBtn.data('phone') || ($('#otp input[disabled]').val() || '');
            const key = otpCooldownKey(phone);

            if (window.__otpResendIntervalId) {
                clearInterval(window.__otpResendIntervalId);
                window.__otpResendIntervalId = null;
            }

             const now = Date.now();
             let availableAt = parseInt(localStorage.getItem(key) || '', 10);
             // Always enforce a 60s wait when Step-2 (Verify OTP) is shown.
             // If the stored time is missing/invalid/expired, restart the cooldown from "now".
             if (!Number.isFinite(availableAt) || availableAt <= now) {
                 availableAt = now + 60 * 1000;
                 localStorage.setItem(key, String(availableAt));
             }

             function render() {
                 const remainingMs = availableAt - Date.now();
                 // Use floor for display so it doesn't stick at 00:01 near the end.
                 // Use remainingMs <= 0 for the actual expiry check.
                 const remainingSeconds = Math.max(0, Math.floor(remainingMs / 1000));
 
                 if (remainingMs <= 0) {
                     $timerWrap.addClass('d-none');
                     $resendBtn.removeClass('d-none').addClass('d-inline');
                     $resendBtn.css('pointer-events', 'auto').removeClass('opacity-50');
                     return false;
                 }
 
                 // Show only timer while counting down
                 $resendBtn.addClass('d-none').removeClass('d-inline');
                 $timerWrap.removeClass('d-none');
                 $countdown.text(formatCountdownMMSS(remainingSeconds));
                 return true;
             }

            render();
            window.__otpResendIntervalId = setInterval(function () {
                const keep = render();
                if (!keep) {
                    clearInterval(window.__otpResendIntervalId);
                    window.__otpResendIntervalId = null;
                }
            }, 250);

            $resendBtn.off('click.otpCooldown').on('click.otpCooldown', function (e) {
                e.preventDefault();

                // Guard against double click
                $resendBtn.css('pointer-events', 'none').addClass('opacity-50');
                const originalBtnHtml = $resendBtn.data('original-html') || $resendBtn.html();
                $resendBtn.data('original-html', originalBtnHtml);
                $resendBtn.html('Sending OTP... <i class="las la-spinner la-spin"></i>');

                csrfAjax({
                    url: "{{ route('account.create', ['param' =>'resend-otp']) }}",
                    type: "POST",
                    timeout: 45000,
                    success: function(response) {
                        toastr.success(normalizeMessage(response?.response_message?.message), 'Success');
                    },
                    error: function(xhr, status) {
                        const message = status === 'timeout'
                            ? 'Request is taking longer than usual. Please try again after some time.'
                            : extractAjaxErrorMessage(xhr);
                        toastr.error(message, 'Error');
                    },
                    complete: function() {
                        // Restore label; actual visibility will be controlled by render()/cooldown.
                        $resendBtn.html(originalBtnHtml);

                        // Restart 60s cooldown (even if API failed, avoid rapid retries)
                        availableAt = Date.now() + 60 * 1000;
                        localStorage.setItem(key, String(availableAt));
                        render();
                        if (!window.__otpResendIntervalId) {
                            window.__otpResendIntervalId = setInterval(function () {
                                const keep = render();
                                if (!keep) {
                                    clearInterval(window.__otpResendIntervalId);
                                    window.__otpResendIntervalId = null;
                                }
                            }, 250);
                        }
                    }
                });
            });
        }

        function reset_enrollment(){
            if(!confirm('This will reset your registration and delete the incomplete account data. Do you want to continue?')){
                return;
            }

            csrfAjax({
                url: '{{ route("online-enrollment.reset") }}',
                type: 'POST',
                dataType: 'json',
                data: {
                    _token: getCsrfToken()
                },
                timeout: 45000,
                success: function (response) {
                    if (response.status === 'success') {
                        toastr.success(response.message, 'Success');
                        setTimeout(function () {
                            window.location.href = response.url || '{{ route("account.new.enrollment.page") }}';
                        }, 1000);
                    } else {
                        toastr.error(response.message || 'Unable to reset. Please try again.', 'Error');
                    }
                },
                error: function (xhr, status) {
                    const message = status === 'timeout'
                        ? 'Request is taking longer than usual. Please try again after some time.'
                        : extractAjaxErrorMessage(xhr);
                    toastr.error(message, 'Error');
                }
            });
        }

        /*------------------- form submit ajax --------------------*/

        function setSubmitLoading($form, isLoading, loadingHtml){
            const $btn = $form.find('button[type="submit"]').first();
            if (!$btn.length) return;

            const originalHtml = $btn.data('original-html') || $btn.html();
            $btn.data('original-html', originalHtml);

            if (isLoading) {
                $btn.html(loadingHtml || 'Please wait... <i class="las la-spinner la-spin"></i>');
                $btn.prop('disabled', true);
                $btn.css('pointer-events', 'none');
            } else {
                $btn.html(originalHtml);
                $btn.prop('disabled', false);
                $btn.css('pointer-events', 'inherit');
            }
        }

        function resetAllSubmitButtons(){
            $('form').each(function(){
                setSubmitLoading($(this), false);
            });

            // Reset any non-form loading buttons that may be preserved by bfcache.
            const $purchaseBtn = $('#purchaseNewPlanBtn');
            if ($purchaseBtn.length) {
                const original = $purchaseBtn.data('original-html');
                if (original) {
                    $purchaseBtn.html(original).prop('disabled', false);
                }
            }
        }

        // Fix stuck loaders when navigating back/forward (bfcache)
        window.addEventListener('pageshow', function(){
            applyCsrfToken(getCsrfToken());
            resetAllSubmitButtons();
            initOtpResendCooldown();
        });

        function ajax_form_submit(event, form){

            if (form.valid()) {
                event.preventDefault();
                setSubmitLoading(form, true, 'Please wait... <i class="las la-spinner la-spin"></i>');
                
                csrfAjax({
                    url: $(form).attr('action'),
                    type: "POST",
                    data: $(form).serialize(),
                    timeout: 45000,
                    success: function (response) {
                        var rm = response.response_message || response;
                        if(response.response_message.response == 'success') {
                            
                            toastr.success(normalizeMessage(response.response_message.message), response.response_message.response);
                            if (rm.url) {
                                // Redirect if URL is provided
                                setTimeout(function () {
                                    window.location.href = rm.url;
                                }, 800);
                            }else{
                                setTimeout(function() {
                                    location.reload();
                                }, 1500);
                            }
                        } else if(response.response_message.response == 'existing_active_plan') {
                            // User has active plan - show error and open login modal
                            setSubmitLoading(form, false);
                            
                            toastr.error(normalizeMessage(response.response_message.message), 'Error');
                            
                            // Open login modal after a short delay
                            setTimeout(function() {
                                var loginModal = document.getElementById('loginmodal');
                                if (loginModal) {
                                    var modal = new bootstrap.Modal(loginModal);
                                    modal.show();
                                }
                            }, 1000);
                        } else {
                            setSubmitLoading(form, false);

                            toastr.error(normalizeMessage(response.response_message.message), response.response_message.response);


                        }
                        
                    },
                    error: function(xhr, status) {
                        setSubmitLoading(form, false);
                        const message = status === 'timeout'
                            ? 'Request is taking longer than usual. Please try again after some time.'
                            : extractAjaxErrorMessage(xhr);
                        toastr.error(message, 'Error');
                    },
                    complete: function() {
                        setSubmitLoading(form, false);
                    }
                });
            } else {
                // Get all validation errors and display them in Toastr
                var errors = form.validate().errorMap;
                var errorMessage = '';
                $.each(errors, function(key, value) {
                    errorMessage += value + '<br>';
                });
                toastr.error('Please fill the Mandatory fields ' + errorMessage, 'Error');
                setSubmitLoading(form, false);
            }

        }


    /*------------------- form submit ajax --------------------*/


    
    /*--------------------- add Phone ------------------*/

        initValidate('#phone-verification');

        $('#add-phone form').on('submit', function(event){

            var form = $(this);
            ajax_form_submit(event, form);
        
        });

    /*--------------------- add Phone ------------------*/ 
    
    /*--------------------- verify-otp------------------*/ 

        initValidate('#verify-otp');

        $('#otp form').on('submit', function(event){

            var form = $(this);
            
            if (form.valid()) {
                event.preventDefault();

                setSubmitLoading(form, true, 'Please wait... <i class="las la-spinner la-spin"></i>');
                
                csrfAjax({
                    url: $(form).attr('action'),
                    type: "POST",
                    data: $(form).serialize(),
                    timeout: 45000,
                    success: function (response) {
                        var rm = response.response_message || response;
                        
                        // Check if user has existing plan
                        if(rm.response == 'existing_plan') {
                            setSubmitLoading(form, false);
                            
                            // Show popup with plan details
                            showExistingPlanPopup(rm.plans, rm.user_id, rm.redirect_url);
                        } else if(rm.response == 'success') {
                            toastr.success(normalizeMessage(rm.message), rm.response);
                            if (rm.url) {
                                setTimeout(function () {
                                    window.location.href = rm.url;
                                }, 800);
                            } else {
                                setTimeout(function() {
                                    location.reload();
                                }, 1500);
                            }
                        } else {
                            setSubmitLoading(form, false);
                            toastr.error(normalizeMessage(rm.message), rm.response);
                        }
                    },
                    error: function(xhr, status) {
                        setSubmitLoading(form, false);
                        const message = status === 'timeout'
                            ? 'Request is taking longer than usual. Please try again after some time.'
                            : extractAjaxErrorMessage(xhr);
                        toastr.error(message, 'Error');
                    },
                    complete: function() {
                        setSubmitLoading(form, false);
                    }
                });
            } else {
                var errors = form.validate().errorMap;
                var errorMessage = '';
                $.each(errors, function(key, value) {
                    errorMessage += value + '<br>';
                });
                toastr.error('Please fill the Mandatory fields ' + errorMessage, 'Error');
            }

        });
    /*--------------------- verify-otp------------------*/    

    /*--------------------- Resend-otp (Step 2) ------------------*/    
        $(document).ready(function(){
            applyCsrfToken(getCsrfToken());
            initOtpResendCooldown();
        });
    /*--------------------- Resend-otp (Step 2) ------------------*/  
    
    /*--------------------- customer info ------------------*/ 

    initValidate('#customer-info');

    $('#customer-detail form').on('submit', function(event){

        var form = $(this);
        ajax_form_submit(event, form);

    });

    /*--------------------- customer info ------------------*/ 

    /*--------------------- plan info ------------------*/ 

    initValidate('#plan-info');

    $('#plan-detail form').on('submit', function(event){

        var form = $(this);
        ajax_form_submit(event, form);

    });

    /*--------------------- Plan info ------------------*/ 

    /*--------------------- minimum amount ---------------*/

    document.addEventListener('DOMContentLoaded', function() {
        function toggleInstallmentAmount() {
            var selectedOption = document.getElementById('plan_id').querySelector('option:checked');
            var minimumInstallmentAmount = selectedOption.getAttribute('data-minium');
            var installmentAmountElement = document.getElementById('installmentAmount');

            if (selectedOption.value === '') {
                installmentAmountElement.style.display = 'none';
            } else {
                installmentAmountElement.innerHTML = 'Minimum Installment Amount: ' + minimumInstallmentAmount;
                installmentAmountElement.style.display = 'block';
            }
        }

        // Call the function when the select element changes
        document.getElementById('plan_id').addEventListener('change', toggleInstallmentAmount);

        // Call the function on page load
        toggleInstallmentAmount();
    });

    /*--------------------- minimum amount ---------------*/

    /*--------------------- ekyc verify ------------------*/ 

    // initValidate('#ekyc-verify');

    // $('#preview-info form').on('submit', function(event){

    //     var form = $(this);
    //     ajax_form_submit(event, form);

    // });

    /*--------------------- ekyc verify ------------------*/

    /*--------------------- aadhar verify ------------------*/ 

    initValidate('#aadhar-verify-request-otp');

    $('#ekyc form').on('submit', function(event){

        var form = $(this);
        ajax_form_submit(event, form);
        
    });

    /*--------------------- aadhar verify ------------------*/

        /*--------------------- aadhar Resend-otp------------------*/    

        $(document).ready(function(){
            $('#resendAadharOTPButton').click(function(e){
                e.preventDefault();

                csrfAjax({
                    url: "{{ route('account.create', ['param' =>'resend-aadhar-otp']) }}",
                    type: "Post",
                    timeout: 45000,
                    success: function(response) {
                        toastr.success(normalizeMessage(response?.response_message?.message), 'Success');
                    },
                    error: function(xhr, status) {
                        const message = status === 'timeout'
                            ? 'Request is taking longer than usual. Please try again after some time.'
                            : extractAjaxErrorMessage(xhr);
                        toastr.error(message, 'Error');
                    }
                });
            });
        });

    /*--------------------- aadhar Resend-otp------------------*/  

    /*--------------------- aadhar otp verify ------------------*/ 

    initValidate('#aadhar-otp-verify');

    $('#ekyc-aadhar-otp-verify form').on('submit', function(event){

        var form = $(this);
        ajax_form_submit(event, form);
        
    });

    /*--------------------- aadhar otp verify ------------------*/


    /*--------------------- esign aadhar verify ------------------*/ 

     initValidate('#esign-aadhar-verify-request-otp');
 
     $('#preview-info form').on('submit', function(event){
 
         var form = $(this);
         
         if (form.valid()) {
             event.preventDefault();

             let shouldResetLoader = true;
             setSubmitLoading(form, true, 'Please wait... <i class="las la-spinner la-spin"></i>');
             
             csrfAjax({
                 url: $(form).attr('action'),
                 type: "POST",
                 data: $(form).serialize(),
                 timeout: 45000,
                 success: function (response) {
                     if(response.response_message.response == 'success') {
                         
                         toastr.success(response.response_message.message, response.response_message.response);
                         shouldResetLoader = false;
 
                         setTimeout(function() {
                             //location.reload();
                             window.location.href = response.response_message.url;
                         }, 1500);
 
                     }else{
                         setSubmitLoading(form, false);
 
                         toastr.error(response.response_message.message, response.response_message.response);
 
 
                     }
                     
                 },
                 error: function(xhr, status) {
                     const message = status === 'timeout'
                         ? 'Request is taking longer than usual. Please try again after some time.'
                         : extractAjaxErrorMessage(xhr);
                     toastr.error(message, 'Error');
                 },
                 complete: function() {
                     if (shouldResetLoader) setSubmitLoading(form, false);
                 }
             });
         } else {
             // Get all validation errors and display them in Toastr
             var errors = form.validate().errorMap;
             var errorMessage = '';
             $.each(errors, function(key, value) {
                 errorMessage += value + '<br>';
             });
             toastr.error('Please fill the Mandatory fields' + errorMessage, 'Error');
             setSubmitLoading(form, false);
         }
 
 
     });

    /*--------------------- esign aadhar verify ------------------*/








    /*--------------------- Payment Gateway ------------------*/ 

        initValidate('#payment-gateway');

         $('#last-preview-info form').on('submit', function(event){
 
             var form = $(this);
             if (form.valid()) {
                 event.preventDefault();
 
                 let shouldResetLoader = true;
                 setSubmitLoading(form, true, 'Please wait... <i class="las la-spinner la-spin"></i>');
                 
                 csrfAjax({
                     url: $(form).attr('action'),
                     type: "POST",
                     data: $(form).serialize(),
                     timeout: 45000,
                     success: function (response) {
                         if(response.response_message.response == 'success') {
                             
                             toastr.success(response.response_message.message, response.response_message.response);
                             shouldResetLoader = false;
 
                             var orderId = response.response_message.orderId;
                             var redirectUrl = "{{ url('/create_payumoney') }}/" + orderId;
 
                             setTimeout(function() {
                                 //location.reload();
                                 window.location.href = redirectUrl;
                             }, 1500);
 
                         }else{
                             setSubmitLoading(form, false);
 
                             toastr.error(response.response_message.message, response.response_message.response);
 
 
                         }
                         
                     },
                     error: function(xhr, status) {
                         const message = status === 'timeout'
                             ? 'Request is taking longer than usual. Please try again after some time.'
                             : extractAjaxErrorMessage(xhr);
                         toastr.error(message, 'Error');
                     },
                     complete: function() {
                         if (shouldResetLoader) setSubmitLoading(form, false);
                     }
                 });
             } else {
                 // Get all validation errors and display them in Toastr
                 var errors = form.validate().errorMap;
                 var errorMessage = '';
                 $.each(errors, function(key, value) {
                     errorMessage += value + '<br>';
                 });
                 toastr.error('Please fill the Mandatory fields' + errorMessage, 'Error');
                 setSubmitLoading(form, false);
             }
 
         });

    /*--------------------- Payment Gateway ------------------*/ 


    /*--------------------- API forms ------------------*/
     
    $(document).ready(function () {
        var typingTimer;
        var typingDelay = 1000; // 1.2 seconds delay

        $('#pincode').on('keyup', function () {
            clearTimeout(typingTimer);
            var postalCode = $(this).val();

            if (postalCode.length > 0) {
                typingTimer = setTimeout(function () {
                    $.ajax({
                        url: 'https://secure.geonames.org/postalCodeSearchJSON',
                        dataType: 'json',
                        data: {
                            postalcode: postalCode,
                            country: 'IN',
                            username: 'umair.makent'
                        },
                        success: function (data) {
                            if (data.postalCodes.length > 0) {
                                // $('#country_name').val(data.postalCodes[0].countryCode).focus();
                                $('#city').val(data.postalCodes[0].adminName2).focus();
                                $('#state').val(data.postalCodes[0].adminName1).focus();
                                // $('#address').focus();

                                // $('#placeName').val(data.postalCodes[0].placeName);

                                // Display response in a pretty format
                                var responseHtml = '<pre>' + JSON.stringify(data, null, 2) + '</pre>';
                                $('#response').html(responseHtml);
                            } else {
                                alert('Postal code not found');
                            }
                        },
                        error: function () {
                            alert('Error fetching data');
                        }
                    });
                }, typingDelay);
            }
        });

        // Reset form on click of reset button
        // $('#resetButton').click(function () {
        //     $('#postalCodeForm')[0].reset();
        //     $('#response').empty();
        // });
    });

    

    </script>
    

    @if (session('toastr'))
        <script>
            $(document).ready(function() {
                var type = "{{ session('toastr.type') }}";
                var message = "{{ session('toastr.message') }}";
                var title = "{{ session('toastr.title') }}";

                toastr[type](message, title);
            });
        </script>
    @endif

    <!-- Existing Plan Popup Modal -->
    <div class="modal fade" id="existingPlanModal" tabindex="-1" aria-labelledby="existingPlanModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content" style="border-radius: 15px; overflow: hidden; border: none;">
                <div class="modal-header" style="background: linear-gradient(135deg, #b8860b, #f2c94c); border: none; padding: 25px 30px;">
                    <h5 class="modal-title" id="existingPlanModalLabel" style="color: #fff; font-size: 24px; font-weight: 600;">
                        <i class="las la-info-circle"></i> You Already Have a Plan
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" style="padding: 30px;">
                    <div class="alert alert-info" style="background: #e7f3ff; border-left: 4px solid #b8860b; border-radius: 8px; padding: 15px; margin-bottom: 25px;">
                        <strong style="color: #b8860b;">Notice:</strong> You already have a plan registered with Motiwala Jewels. Below are your plan details.
                    </div>

                    <div id="planDetailsContainer">
                        <!-- Plan details will be inserted here dynamically -->
                    </div>

                    <div class="text-center mt-4" style="padding-top: 20px; border-top: 2px solid #f0f0f0;">
                        <p style="color: #666; font-size: 16px; margin-bottom: 20px;">
                            <strong>Want to purchase a new plan?</strong><br>
                            Click the button below to continue with a new plan purchase.
                        </p>
                        <button type="button" class="btn btn-primary btn-lg" id="purchaseNewPlanBtn" style="background: linear-gradient(135deg, #b8860b, #d4a017); border: none; padding: 12px 40px; border-radius: 30px; font-weight: 600; font-size: 16px; box-shadow: 0 4px 15px rgba(184,134,11,0.3);">
                            <i class="las la-shopping-cart"></i> Purchase New Plan
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function showExistingPlanPopup(plans, userId, redirectUrl) {
            var planHtml = '<div class="row">';
            
            plans.forEach(function(plan, index) {
                var statusBadge = plan.status_code == 1 
                    ? '<span class="badge bg-success" style="padding: 6px 12px; font-size: 13px;">Active</span>'
                    : '<span class="badge bg-secondary" style="padding: 6px 12px; font-size: 13px;">Successfully Closed</span>';
                
                planHtml += '<div class="col-md-12 mb-3">';
                planHtml += '<div class="card" style="border: 1px solid #e0e0e0; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.08);">';
                planHtml += '<div class="card-body" style="padding: 20px;">';
                planHtml += '<div class="d-flex justify-content-between align-items-start mb-2">';
                planHtml += '<h6 class="card-title mb-0" style="color: #b8860b; font-size: 18px; font-weight: 600;">' + plan.plan_name + '</h6>';
                planHtml += statusBadge;
                planHtml += '</div>';
                planHtml += '<div class="plan-details mt-3">';
                planHtml += '<p class="mb-2" style="color: #555; font-size: 14px;"><strong>Start Date:</strong> ' + plan.start_date + '</p>';
                
                if(plan.status_code == 0 && plan.closing_date) {
                    planHtml += '<p class="mb-2" style="color: #555; font-size: 14px;"><strong>Closing Date:</strong> ' + plan.closing_date + '</p>';
                    if(plan.closing_amount) {
                        planHtml += '<p class="mb-0" style="color: #555; font-size: 14px;"><strong>Closing Amount:</strong> ' + plan.closing_amount + '</p>';
                    }
                } else {
                    planHtml += '<p class="mb-0" style="color: #555; font-size: 14px;"><strong>Installment Period:</strong> ' + plan.installment_period + ' months</p>';
                }
                
                planHtml += '</div>';
                planHtml += '</div>';
                planHtml += '</div>';
                planHtml += '</div>';
            });
            
            planHtml += '</div>';
            
            $('#planDetailsContainer').html(planHtml);
            
            // Store user_id and redirect_url in button data attributes
            $('#purchaseNewPlanBtn').data('user-id', userId).data('redirect-url', redirectUrl);
            
            // Show modal
            var modal = new bootstrap.Modal(document.getElementById('existingPlanModal'));
            modal.show();
        }

        // Handle purchase new plan button click
        $(document).on('click', '#purchaseNewPlanBtn', function() {
            var userId = $(this).data('user-id');
            var redirectUrl = $(this).data('redirect-url');
            var button = $(this);
            
            const originalHtml = button.data('original-html') || button.html();
            button.data('original-html', originalHtml);
            button.html('<i class="las la-spinner la-spin"></i> Logging in...').prop('disabled', true);
            
             csrfAjax({
                 url: '{{ route("account.auto.login.redirect") }}',
                 type: 'POST',
                 data: {
                     _token: getCsrfToken(),
                     user_id: userId
                 },
                 success: function(response) {
                    if(response.status == 'success') {
                        toastr.success(response.message, 'Success');
                        setTimeout(function() {
                            window.location.href = redirectUrl;
                        }, 800);
                    } else {
                        button.html(originalHtml).prop('disabled', false);
                        toastr.error(response.message, 'Error');
                    }
                },
                error: function(xhr, status, error) {
                    button.html(originalHtml).prop('disabled', false);
                    toastr.error('Something went wrong. Please try again.', 'Error');
                }
            });
        });
    </script>

@endsection
