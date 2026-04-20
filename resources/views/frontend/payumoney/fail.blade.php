@extends('frontend.layouts.app')

@section('page.content')

    <section class="inner_page_banner">
        <img src="/assets/frontend/images/innwe_imagebanner.png" class="d-block w-100" alt="...">
    </section>


    <main class="main">

    <section class="mt-10">
    	<div class="success_page padd70">
    		<div class="container text-center">
                <img class="fail_image pb-md-4" src="/assets/frontend/images/cancel.png" alt="fail-image">
    			<div class="success_box">
                    <h3>{{ $errorMessage ?? 'Payment could not be completed.' }}</h3>
                    <p class="mb-2">
                        If the amount is <strong>debited</strong> from your bank account, don’t worry — our system will automatically <strong>sync and update</strong> your account within <strong>10–15 minutes</strong>.
                    </p>
                    <p class="mb-2">Please keep your Transaction ID for reference.</p>
    				<h5>Your order status is <b>{{ $data['status'] ?? 'N/A' }}</b></h5>
    				<h5>Your transaction id for this transaction is <b>{{ $data['txnid'] ?? '' }}</b></h5>
                    <div class="buttonclass py-2 pb-3 mt-4">
    				    <a class="" href="{{ url(route('account.new.enrollment.page')) }}">Back to Payment Page</a>
                    </div>
                   </div>
    		</div>
    	</div>
    </section>

    </main>


@endsection
