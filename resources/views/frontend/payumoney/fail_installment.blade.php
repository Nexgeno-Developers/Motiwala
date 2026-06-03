@extends(Session::has('user_id') ? 'frontend.layouts.app2' : 'frontend.layouts.app')

@section('page.content')
    <main class="main payment-processing-page" id="fail_installment_page">
    	<div class="payment-processing-shell">
    		<div class="container">
                @php
                    $status = $data['status'] ?? 'N/A';
                    $transactionId = $data['txnid'] ?? '';
                    $pollUrl = route('payumoney.status');
                @endphp

                <div class="row justify-content-center">
                    <div class="col-12 col-md-10 col-lg-8 col-xl-7">
                        <div class="card border-0 shadow-sm rounded-4" id="payment_processing_card">
                            <div class="card-body p-4 p-md-5 text-center">
                                <div class="payment-loader mx-auto mb-4" aria-hidden="true"></div>
                                <h1 class="payment-processing-title mb-2">Checking Your Installment Payment</h1>
                                <p class="text-muted mb-2 d-none" id="payment_processing_message">
                                    We are reconfirming your installment payment with the bank. This usually completes within 20 seconds.
                                </p>
                                <p class="payment-processing-note text-muted mb-4">
                                    Please keep this page open while we securely verify your transaction.
                                </p>

                                <div class="border rounded-3 overflow-hidden mb-0">
                                    <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                                        <div class="fw-semibold">Order Status</div>
                                        <div class="fw-semibold text-uppercase">PROCESSING</div>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center px-3 py-2">
                                        <div class="fw-semibold">Transaction ID</div>
                                        <div>
                                            <code class="mb-0 payment-fail-txn">{{ $transactionId ?: 'N/A' }}</code>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card border-0 shadow-sm rounded-4 d-none" id="payment_failure_card">
                            <div class="card-body p-4 p-md-5">
                                <div class="text-center">
                                    <img class="fail_image mb-3" src="/assets/frontend/images/cancel.png" alt="Installment payment failed">
                                    <h2 class="h4 mb-2">Payment Failed</h2>
                                    <div class="alert alert-danger mb-3" role="alert">
                                        {{ $errorMessage ?? 'Payment could not be completed.' }}
                                    </div>
                                </div>

                                <div class="bg-light border rounded-3 p-3 mb-3">
                                    <p class="mb-2">
                                        
                                        <strong>Note :</strong> If the amount has been debited from your bank account, please do not be concerned. In such cases, our system automatically reconciles the transaction and updates your account within 10–15 minutes. We kindly request you to wait for this duration before taking any further action.

                                    </p>
                                    <p class="mb-0">Please keep your Transaction ID for reference.</p>
                                </div>

                                <div class="border rounded-3 overflow-hidden mb-4">
                                    <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                                        <div class="fw-semibold">Order Status</div>
                                        <div class="fw-semibold text-uppercase">{{ $status }}</div>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center px-3 py-2">
                                        <div class="fw-semibold">Transaction ID</div>
                                        <div class="d-flex align-items-center gap-2">
                                            <code class="mb-0 payment-fail-txn" id="transaction_id_value">{{ $transactionId ?: 'N/A' }}</code>
                                            @if(!empty($transactionId))
                                                <button type="button" class="btn btn-sm btn-outline-secondary" id="copy_transaction_id_btn" aria-label="Copy transaction id">
                                                    Copy
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex flex-column flex-sm-row justify-content-center gap-2 payment-fail-actions">
                                    <a class="btn btn-dark px-4" href="{{ url(route('pay-installments')) }}">
                                        Try Again
                                    </a>
                                    <a class="btn btn-outline-dark px-4" href="{{ url('/') }}">
                                        Go to Home
                                    </a>
                                </div>
                            </div>
                        </div>

                        <noscript>
                            <style>
                                #payment_processing_card { display: none !important; }
                                #payment_failure_card { display: block !important; }
                            </style>
                        </noscript>
                    </div>
                </div>
    		</div>
    	</div>
    </main>

    <style>
        header,
        footer,
        #bg_theme,
        .whatsappdesktop,
        .calltoaction {
            display: none !important;
        }
        body#index {
            background: linear-gradient(180deg, #f6f1e8 0%, #ffffff 100%);
        }
        #fail_installment_page,
        .payment-processing-page { min-height: 100vh; height: auto; }
        .payment-processing-title {
            font-size: 1.15rem;
            font-weight: 700;
            line-height: 1.35;
        }
        .payment-processing-note {
            font-size: 1rem;
            line-height: 1.65;
        }
        .payment-processing-shell {
            min-height: 100vh;
            display: flex;
            align-items: center;
            padding: 24px 0;
        }
        .payment-loader {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            border: 6px solid rgba(0, 0, 0, 0.08);
            border-top-color: #9a7b3f;
            border-right-color: #212529;
            animation: payment-spin 0.85s linear infinite;
        }
        .payment-fail-txn { word-break: break-all; }
        @keyframes payment-spin {
            to { transform: rotate(360deg); }
        }
        @media (max-width: 575.98px) {
            .payment-processing-shell { padding: 20px 0; }
            .payment-processing-title { font-size: 1rem; }
            .payment-processing-note { font-size: 1rem; }
            .card-body.p-4.p-md-5 { padding: 1.25rem !important; }
            .fw-semibold, .payment-fail-txn, .alert, .btn, .bg-light p { font-size: 0.92rem; }
            .payment-fail-actions .btn { width: 100%; }
            .fail_image { width: 96px; }
        }
    </style>


@endsection

@section('page.scripts')
    <script>

        (function () {
            var txnid = @json($transactionId);
            var pollUrl = @json($pollUrl);
            var processingCard = document.getElementById('payment_processing_card');
            var failureCard = document.getElementById('payment_failure_card');
            var maxAttempts = 6;
            var attempt = 0;

            function showFailure() {
                if (processingCard) {
                    processingCard.classList.add('d-none');
                }
                if (failureCard) {
                    failureCard.classList.remove('d-none');
                }
            }

            if (!txnid) {
                showFailure();
            } else {
                var poll = function () {
                    attempt++;

                    fetch(pollUrl + '?txnid=' + encodeURIComponent(txnid) + '&flow=installment', {
                        method: 'GET',
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                        .then(function (response) { return response.json(); })
                        .then(function (result) {
                            if (result && result.status === 'success' && result.redirect_url) {
                                window.location.assign(result.redirect_url);
                                return;
                            }

                            if (attempt >= maxAttempts) {
                                showFailure();
                                return;
                            }

                            window.setTimeout(poll, 2000);
                        })
                        .catch(function () {
                            if (attempt >= maxAttempts) {
                                showFailure();
                                return;
                            }

                            window.setTimeout(poll, 2000);
                        });
                };

                window.setTimeout(poll, 2000);
            }

            var btn = document.getElementById('copy_transaction_id_btn');
            if (!btn) return;

            btn.addEventListener('click', function () {
                var el = document.getElementById('transaction_id_value');
                var text = el ? el.textContent.trim() : '';
                if (!text || text === 'N/A') return;

                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(text).then(function () {
                        btn.textContent = 'Copied';
                        setTimeout(function () { btn.textContent = 'Copy'; }, 1200);
                    });
                    return;
                }

                var temp = document.createElement('textarea');
                temp.value = text;
                temp.setAttribute('readonly', '');
                temp.style.position = 'absolute';
                temp.style.left = '-9999px';
                document.body.appendChild(temp);
                temp.select();
                try { document.execCommand('copy'); } catch (e) {}
                document.body.removeChild(temp);

                btn.textContent = 'Copied';
                setTimeout(function () { btn.textContent = 'Copy'; }, 1200);
            });
        })();

        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.min-vh-100').forEach(function (element) {
                element.classList.remove('width80');
                element.classList.remove('col-md-9');
                element.classList.add('col-md-12');
            });

            setTimeout(function () {
                document.querySelectorAll('.userlogin_box').forEach(function (element) {
                    element.style.display = 'none';
                });
            }, 2000); // 2000ms = 2 seconds delay
        });

    </script>
@endsection
