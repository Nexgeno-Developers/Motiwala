@extends(Session::has('user_id') ? 'frontend.layouts.app2' : 'frontend.layouts.app')

@section('page.content')

    <section class="inner_page_banner">
        <img src="/assets/frontend/images/innwe_imagebanner.png" class="d-block w-100" alt="...">
    </section>


    <main class="main vh100" id="fail_installment_page">

    <section class="mt-10">
    	<div class="success_page padd70 payment-fail-wrap">
    		<div class="container">
                @php
                    $status = $data['status'] ?? 'N/A';
                    $transactionId = $data['txnid'] ?? '';
                @endphp

                <div class="row justify-content-center">
                    <div class="col-12 col-md-10 col-lg-8 col-xl-7">
                        <div class="card border-0 shadow-sm rounded-4">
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
                    </div>
                </div>
    		</div>
    	</div>
    </section>

    </main>

    <style>
        #fail_installment_page { min-height: 100vh; height: auto; }
        .payment-fail-txn { word-break: break-all; }
        @media (max-width: 575.98px) {
            .payment-fail-wrap.padd70 { padding: 40px 15px; }
            .payment-fail-actions .btn { width: 100%; }
            .fail_image { width: 96px; }
        }
    </style>


@endsection

@section('page.scripts')
    <script>
        (function () {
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
    </script>
@endsection
