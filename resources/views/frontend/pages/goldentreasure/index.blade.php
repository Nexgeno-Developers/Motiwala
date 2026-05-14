@extends(Session::has('user_id') ? 'frontend.layouts.app2' : 'frontend.layouts.app')

@section('page.title', 'Motiwala')

@section('page.description', 'Motiwala')

@section('page.type', 'website')

@section('page.content')


@php
    $plan_details = DB::table('plans')
        ->where('status', 1)
        ->select(['id', 'minimum_installment_amount','receivable_percentage_on_time', 'plan_start_date', 'plan_end_date'])
        ->get();

    $plan_min_amount_plan_1 = $plan_details->firstWhere('id', 1)?->minimum_installment_amount;
    $plan_min_amount_plan_2 = $plan_details->firstWhere('id', 2)?->minimum_installment_amount;

    $receivable_percentage_on_time_plan_1 = $plan_details->firstWhere('id', 1)?->receivable_percentage_on_time;
    $receivable_percentage_on_time_plan_2 = $plan_details->firstWhere('id', 2)?->receivable_percentage_on_time;

@endphp


<!-- -------------------- career banner start ---------------- -->

<div id="carouselExampleIndicators" class="carousel slide" data-bs-ride="carousel">
        <a href="#pay_installments">
           
            <div class="carousel-inner">
                <div class="carousel-item active">
                    <img src="/assets/frontend/images/golden_new_banner-1.webp" class="d-md-block d-none w-100"
                        alt="golden_new_banner-1">
                    <img src="/assets/frontend/images/golden_new_banner-1-mobile.webp" class="d-md-none d-block w-100"
                        alt="golden_new_banner-1-mobile">
                </div>

              
            </div>
          
        </a>
    </div>


<main class="main">

 <section class="top_step_content">
            <div class="container">
                <h4 class="title_heading text-center black_color pb-3 heading_font">Dreaming of owning that <span
                        class="stunning_necklace"> stunning jewellery? </span></h4>
                <p class="text-center black_color fontsize26">
                   Introducing Motiwala Jewels Golden Treasure Purchase Plan – your smart, secure, and easy way to own the stunning Motiwala Jewels Gold and Diamonds jewellery you love. With this plan, you can get more jewellery for your money! How? Because when your plan matures, Motiwala Jewels Gold and Diamonds will give you an extra discount as a special bonus. It's a fantastic way to get the jewellery you want while saving money!


                </p>
                <div class="text-center">
                    <div class="buttonclass mt-4 ">
                        <a href="{{ url(route('account.new.enrollment.page')) }}">Start Now <i class="las la-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        </section>






<section class="treaser_section_page">
        <div class="container">
            <!-- <nav class="nav nav-tabs ps-md-5 border-0 gap-3" id="nav-sip-calculator-tab" role="tablist">
                <a class="nav-link active text-dark text-decoration-none" id="nav-sip-calculator1-tab"
                    data-bs-toggle="tab" href="#sip-calculator1" role="tab" aria-controls="nav-home"
                    aria-selected="true">{{ env('PLAN_1_NAME') }}</a>
                <a class="nav-link text-dark text-decoration-none" id="nav-sip-calculator2-tab" data-bs-toggle="tab"
                    href="#sip-calculator2" role="tab" aria-controls="nav-profile" aria-selected="false">{{ env('PLAN_2_NAME') }}</a>
            </nav> -->
            <div class="tab-content" id="nav-tabContent">
                <div class="tab-pane fade show active" id="sip-calculator1" role="tabpanel"
                    aria-labelledby="nav-sip-calculator1-tab">
                    <div class="benefits_calculator sip-calculator">
                        <div class="benefits_bgimage">
                            <img src="/assets/frontend/images/calculator_images.JPG" class="d-block" alt="...">
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <h4 class="title_heading text-left black_color pb-lg-4 pb-md-4 pb-3 heading_font">{{ env('PLAN_1_NAME') }} Calculator</h4>
                            </div>
                            <div class="col-lg-6 col-md-6">
                                <form>
                                    <div class="row">
                                        <div class="col-md-12">
                                            <p>Enter monthly installment amount</p>
                                        </div>
                                        <div class="col-md-12 mb-4">
                                            <div class="sip-calculator-amount">
                                                <div class="amount_monthly1">
                                                    <label id="amountLabel"> MONTHLY AMOUNT <span id="amount"></span>
                                                    </label>
                                                    <span class="WebRupee">₹
                                                        <input type="tel" id="calc" name="calc"
                                                            class="text-input form-control min-value_1000 multiple-of_100 slider-value calc"
                                                            value="10000">
                                                    </span>
                                                </div>
                                                <div class="amount_check">
                                                    <div class="row ">
                                                        <div class="col-md-12 d-flex">
                                                            <button id="amount_plus" class="btn btn-block btn-primary">
                                                                <i class="las la-plus"></i>
                                                            </button>
                                                            <button id="amount_minus" class="btn btn-block btn-primary">
                                                                <i class="las la-minus"></i>
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="float-start ps-1 pt-1" id="validationMessage"
                                                    style="color: red; display: none;">Accept only multiples of thousand
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-12">
                                            <div class="sip-calculator-amount">
                                                <div class="amount_monthly2">
                                                    <label id="amountLabel"> YOUR TOTAL AMOUNT for {{ env('PLAN_1') }}th month  <span
                                                            id="amount_10x">₹ 110,000</span>
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-12">
                                            <hr>
                                        </div>
                                        <div class="col-md-6">
                                            <p class="pt-2">You can Buy Jewellery worth: (in 12th month)</p>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="total_number_main">
                                                <p id="amount_13x" class="amount_13x">₹ 1,20,000</p>
                                            </div>
                                        </div>

                                        <div class="col-md-12 text-md-start text-center widths80">
                                <div class="buttonclass mt-md-3 mb-md-0 mb-3">
                                    <a href="{{ url(route('account.new.enrollment.page')) }}">Open a New Account <i
                                            class="las la-arrow-right"></i>
                                    </a>
                                </div>
                            </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
            </section>





  <section class="steps_section" id="pay_installments">
            <div class="container">
                <div class="row">
                    <h4 class="title_heading text-center black_color heading_font">4 Easy Steps </h4>
                    <p class="text-center pb-lg-5 pb-md-3 pb-0 mb-1 black_color ">to purchase the jewellery of your dreams
                    </p>
                    <div class="col-lg-3 col-12">
                        <div class="step_box steps1">

                            <div class="step_box_icon">
                                <div class="step_box_img">
                                    <img src="/assets/frontend/images/user_icon.png" class="d-block" alt="...">
                                </div>
                            </div>
                            <div class="layer_img">
                                <img src="/assets/frontend/images/layer_1.png" class="d-block" alt="...">
                            </div>
                            <div class="step_content1 pt-lg-4 pt-0">
                                <p class="black_color text-center">
                                    You can easily open a Motiwala Jewels Golden Treasure Purchase Plan account either online through our website or app, or by simply visiting our Motiwala Jewels Gold and Diamonds Pvt Ltd showroom.


                                </p>
                            </div>



                        </div>
                    </div>
                    <div class="col-lg-3 col-12">
                        <div class="step_box steps2">
                            <div class="step_content2 pb-lg -3 pb-0">
                                <p class="black_color text-center" >
                                   You've got flexible payment options! Pay your monthly installments with cash, card, or online banking using various methods like Standing Instruction (SI), Net-banking, NEFT, and UPI.


                                </p>
                            </div>

                            <div class="layer_img2">
                                <img src="/assets/frontend/images/layer_2.png" class="d-block" alt="...">
                            </div>
                            <div class="step_box_icon">
                                <div class="step_box_img">
                                    <img src="/assets/frontend/images/wallet_icon.png" class="d-block" alt="...">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-12">
                        <div class="step_box steps3">

                            <div class="step_box_icon">
                                <div class="step_box_img">
                                    <img src="/assets/frontend/images/percent_icon.png" class="d-block" alt="...">
                                </div>
                            </div>
                            <div class="layer_img3">
                                <img src="/assets/frontend/images/layer_1.png" class="d-block" alt="...">
                            </div>
                            <div class="step_content3 pt-lg-4 pt-md-2  pe-lg-3 ps-lg-4">
                                <p class="black_color text-center">
                                    Start with just ₹3,000 a month for 11 months, and here’s the magic – we’ll add your 12th month’s installment absolutely FREE! That means your ₹33,000 savings becomes ₹36,000 to splurge on gorgeous gold jewellery in the 13th month. More than you give. More than you expect. Just +3% tax at the time of purchase. Start today, and watch your small steps turn into shining rewards!


                                </p>
                            </div>

                        </div>
                    </div>
                    <div class="col-lg-3 col-12">
                        <div class="step_box steps4">
                            <div class="step_content4 pb-1">
                                <p class="black_color text-center">
                                   Once you've completed 11 of payments, you'll qualify for a special discount of up to 100% of your first installment's value. That means more savings for you on the jewellery you desire!


                                </p>
                            </div>
                            <div class="step_box_icon">
                                <div class="step_box_img">
                                    <img src="/assets/frontend/images/gold_icons.png" class="d-block" alt="...">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>


        
            <!--why choose us section start-->
            <section class="why_choose_section">
                <div class="container">
                    <h4 class="title_heading text-center black_color pb-md-4 pb-3  heading_font">Why Choose Us ?</h4>
                    <div class="row">
                        <div class="col-lg-4 col-md-6 col-12">
                            <div class="d-flex gap-3">
                                <img class="choose_img" src="/assets/frontend/images/best_icons.png"
                                    class="d-block w-100" alt="...">
                                <div class="choose_content">
                                    <h5 class="black_color">Best Price Guarantee</h5>
                                    <p class="black_color">
                                        We offer the best prices on Diamond Jewellery.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-4 col-md-6 col-12">
                            <div class="d-flex gap-3 pb-md-4 pb-2">
                                <img class="choose_img" src="/assets/frontend/images/motiwala_treasure.png"
                                    class="d-block w-100" alt="...">
                                <div class="choose_content">
                                    <h5 class="black_color">Motiwala Treasure</h5>
                                    <p class="black_color">
                                        A unique easy-pay system that gives you a 100% benefit on the value of your first
                                        installment when you redeem your plan.

                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-4 col-md-6 col-12">
                            <div class="d-flex gap-3 pb-md-4 pb-2">
                                <img class="choose_img" src="/assets/frontend/images/certified_icons.png"
                                    class="d-block w-100" alt="...">
                                <div class="choose_content">
                                    <h5 class="black_color">100% Certified Jewellery</h5>
                                    <p class="black_color">
                                        Our jewellery always comes with a certificate of authentication.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-4 col-md-6 col-12">
                            <div class="d-flex gap-3">
                                <img class="choose_img" src="/assets/frontend/images/exquisite_jewellery_collection.png"
                                    class="d-block w-100" alt="...">
                                <div class="choose_content">
                                    <h5 class="black_color">Exquisite Jewellery Collection</h5>
                                    <p class="black_color">
                                        Delivering top-notch quality jewellery with the latest designs at prices you can
                                        afford, we bring over a century of industry expertise right to you.

                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-4 col-md-6 col-12">
                            <div class="d-flex gap-3">
                                <img class="choose_img" src="/assets/frontend/images/transparent_pricing.png"
                                    class="d-block w-100" alt="...">
                                <div class="choose_content">
                                    <h5 class="black_color">Transparent Pricing
                                    </h5>
                                    <p class="black_color">
                                        We believe in transparency, providing detailed breakdowns of costs and no hidden
                                        fees, so you know exactly what you're paying for.

                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-4 col-md-6 col-12">
                            <div class="d-flex gap-3 pb-md-4 pb-2">
                                <img class="choose_img" src="/assets/frontend/images/exchange_icon.png"
                                    class="d-block w-100" alt="...">
                                <div class="choose_content">
                                    <h5 class="black_color">Expert Craftsmanship</h5>
                                    <p class="black_color">
                                        Our skilled artisans bring over a century of craftsmanship to each piece, ensuring
                                        exceptional quality and attention to detail.
                                    </p>
                                </div>
                            </div>
                        </div>



                    </div>
                </div>
            </section>
            <!--faq start -->


             <section class="faq_section_main">
                <div class="container">
                    <h4 class="title_heading text-center black_color pb-3 pt-2 heading_font">Frequently Asked Questions
                    </h4>
                    <div class="accordion" id="accordionExample">
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="headingOne">
                                <button class="accordion-button" type="button" data-bs-toggle="collapse"
                                    data-bs-target="#collapseOne" aria-expanded="true" aria-controls="collapseOne"> Where can I buy jewellery? </button>
                            </h2>
                            <div id="collapseOne" class="accordion-collapse collapse show" aria-labelledby="headingOne"
                                data-bs-parent="#accordionExample">
                                <div class="accordion-body">
                                Visit our showroom at Shop No. 3, Fortune Tower, 337, Sir J J Road, Byculla, Mumbai – 400 008,
                                Maharashtra. You can also browse and purchase conveniently via WhatsApp and also Website.
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="headingTwo">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                    data-bs-target="#collapseTwo" aria-expanded="false" aria-controls="collapseTwo"> What types of jewellery can I buy? </button>
                            </h2>
                            <div id="collapseTwo" class="accordion-collapse collapse" aria-labelledby="headingTwo"
                                data-bs-parent="#accordionExample">
                                <div class="accordion-body">
                                Discover a stunning collection of Gold and Diamond Jewellery, earing, necklaces, rings,
bracelets, bangles, and precious stones — crafted with elegance for every occasion, from classic to contemporary styles.
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="headingThree">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                    data-bs-target="#collapseThree" aria-expanded="false" aria-controls="collapseThree">
                                    Can I redeem and purchase before {{ env('PLAN_1') }} ?
                                </button>
                            </h2>
                            <div id="collapseThree" class="accordion-collapse collapse" aria-labelledby="headingThree"
                                data-bs-parent="#accordionExample">
                                <div class="accordion-body">
                                You may redeem and purchase once you have completed at least 6 monthly installments AND 180
days have passed from your enrollment date. Please note: early redemption is not eligible for the Special
Discount for Purchase Jewellery.
                                </div>
                            </div>
                        </div>

                    <div class="accordion-item">
                        <h2 class="accordion-header" id="headingFour">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                data-bs-target="#collapseFour" aria-expanded="false" aria-controls="collapseFour"> 
                                If I pay for {{ env('PLAN_1') }}, when will I get special discount ? </button>
                        </h2>
                        <div id="collapseFour" class="accordion-collapse collapse" aria-labelledby="headingFour"
                            data-bs-parent="#accordionExample">
                            <div class="accordion-body">
                               
                                After completing 11 monthly installments (365 days from enrollment), your 12th installment is
absolutely FREE! The special discount — equal to 100% of your first installment value — is applied at
the time of jewellery purchase in the 13th month.
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="headingFive">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                data-bs-target="#collapseFive" aria-expanded="false" aria-controls="collapseFive">
                                What other benefits does the Golden Treasure program offer? </button>
                        </h2>
                        <div id="collapseFive" class="accordion-collapse collapse" aria-labelledby="headingFive"
                            data-bs-parent="#accordionExample">
                            <div class="accordion-body">
                            Beyond the discount, you receive personalized assistance from our dedicated team, top-quality
certified craftsmanship, transparent pricing with no hidden fees, and prompt responses to all your
                            queries for a seamless shopping experience.

                            </div>
                        </div>
                    </div>

                    <div class="accordion-item">
                        <h2 class="accordion-header" id="headingSix">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                data-bs-target="#collapseSix" aria-expanded="false" aria-controls="collapseSix">
                                What gold rate is applicable?
                            </button>
                        </h2>
                        <div id="collapseSix" class="accordion-collapse collapse" aria-labelledby="headingSix"
                            data-bs-parent="#accordionExample">
                            <div class="accordion-body">
                                The prevailing gold rate at the time of your jewellery purchase will be applied to your transaction.
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="headingSeven">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                data-bs-target="#collapseSeven" aria-expanded="false" aria-controls="collapseSeven">
                                Are making charges applicable?
                            </button>
                        </h2>
                        <div id="collapseSeven" class="accordion-collapse collapse" aria-labelledby="headingSeven"
                            data-bs-parent="#accordionExample">
                            <div class="accordion-body">
                                Yes, standard making charges are applicable on all jewellery. However, by completing the full
                                11+1 plan, you receive a special bonus (12th month free) that effectively offsets these costs.
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="headingEight">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                data-bs-target="#collapseEight" aria-expanded="false" aria-controls="collapseEight">
                                GST applicable?
                            </button>
                        </h2>
                        <div id="collapseEight" class="accordion-collapse collapse" aria-labelledby="headingEight"
                            data-bs-parent="#accordionExample">
                            <div class="accordion-body">
                                Yes, 3% GST is applicable.
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="headingNine">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                data-bs-target="#collapseNine" aria-expanded="false" aria-controls="collapseNine">
                                What is the payment period for enrollment?
                            </button>
                        </h2>
                        <div id="collapseNine" class="accordion-collapse collapse" aria-labelledby="headingNine"
                            data-bs-parent="#accordionExample">
                            <div class="accordion-body">
                                The enrollment payment must be completed within 3 to 5 days from the date of enrollment as a
                                grace period.
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="headingTen">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                data-bs-target="#collapseTen" aria-expanded="false" aria-controls="collapseTen">
                                How can I pay my installments?
                            </button>
                        </h2>
                        <div id="collapseTen" class="accordion-collapse collapse" aria-labelledby="headingTen"
                            data-bs-parent="#accordionExample">
                            <div class="accordion-body">
                                Payments are flexible — UPI, Credit card, Debit card, or online banking via Standing Instruction (SI),
                                Net-banking, and NEFT. You can also enroll and manage your account online at
                                <a href="https://treasure.motiwalajewels.in" target="_blank" rel="noopener noreferrer">treasure.motiwalajewels.in</a>.
                            </div>
                        </div>
                    </div>

                    </div>
                </div>
            </section>

	<!-- <section id="golden_treasure" class="py-md-5 py-4 information_section">
		<div class="container">
			<div class="row">
        <div class="col-md-12">
          <p class="py-lg-2 py-0">
              Please ensure to close your account within 400 days from the date you opened 
              your Motiwala Jewels Golden Treasure Purchase Plan account.
          </p>
          <p>For Example ( Only if all installments are paid on due date )</p>
        
		  <div class="information_tb">
        <div class="table-responsive">
          <table class="table table-bordered">
            <thead>
              <tr>
                <th scope="col">Enrolment Date</th>
                <th scope="col">Maturity Date</th>
                <th scope="col">Installments per month (in ₹)</th>
                <th scope="col">Discount on Jewellery purchase (in ₹)</th>
                <th scope="col">% of your first installment value</th>
              </tr>
            </thead>
            <tbody>
             {{--@foreach ($plan_Details as $row)
                <tr>
                  <td>{{ custom_date_change($row->plan_start_date) }}</td>
                  <td>{{ custom_date_change($row->plan_end_date) }}</td>
                  <td>{{ (int) $row->minimum_installment_amount }}</td>
                  <td>{{  $row->minimum_installment_amount * 100 / 100 }}</td>
                <td>100%</td>
                </tr>
              @endforeach--}}
              <tr>
                <td>1st Jan 2025</td>
                <td>1st Jan 2026</td>
                <td>3000</td>
                <td>3000</td>
                <td>100%</td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="col-md-12">
          <div class="buttonclass float_rights mt-md-4 mt-3">
              <a href="/account/onlineenrollment">Start Your Plan Now<i class="las la-arrow-right"></i>
              </a>
          </div>
        </div>
		  </div>
		
		</div>
		  </div>
		</div>
	</section> -->


    

</main>
@endsection

@section('page.scripts')

    <script>

        const inputIds = ['calc'];

        inputIds.forEach(function(id) {
            document.getElementById(id).addEventListener('input', function(event) {
                this.value = this.value.replace(/[^0-9]/g, ''); // Allow only numeric input
            });
        });

        let total_amount = 100000;
        let discount_amount = 10000;

        // Function to generate data dynamically based on discount_amount and total_amount
        function generateData(discount_amount, total_amount) {
            return [{
                    percentage: 0.3,
                    fillColor: "#DEB599",
                    label: `Discount ₹${discount_amount.toLocaleString()}`,
                    textColor: "#000",
                },
                {
                    percentage: 0.7,
                    fillColor: "#FFDEC7",
                    label: `Pay ₹${total_amount.toLocaleString()}`,
                    textColor: "#000",
                },
            ];
        }


        // Update data and redraw when discount_amount or total_amount changes
        function updateDataAndRedraw() {
            data = generateData(discount_amount, total_amount);
            HoverPie.make($("#myCanvas"), data, {});
        }


        function roundToNearestThousand(amount) {
            return Math.ceil(amount / 1000) * 1000;
        }

        document.addEventListener('DOMContentLoaded', function() {
            const amountSpan = document.getElementById('amount');
            const amount10xSpan = document.getElementById('amount_10x');
            const amount13xSpan = document.getElementById('amount_13x');
            const calcInput = document.getElementById('calc');
            const validationMessage = $('#validationMessage');

            const amountPlusBtn = document.getElementById('amount_plus');
            const amountMinusBtn = document.getElementById('amount_minus');

            let currentAmount = parseInt(calcInput.value);



            function updateAmount() {
                if (currentAmount % 1000 !== 0) {
                    validationMessage.html('Accept only multiples of thousand');
                    validationMessage.show();
                    return;
                } else {
                    validationMessage.hide();
                }

                amountSpan.textContent = '₹ ' + Math.ceil(currentAmount).toLocaleString();
                amount10xSpan.textContent = '₹ ' + Math.ceil(currentAmount * {{ $plan1_duration }})
            .toLocaleString();

                var profit_percantage = (currentAmount * {{ $receivable_percentage_on_time_plan_1 }}) / 100;
                var profit = {{ $plan1_duration }} * profit_percantage;

                amount13xSpan.textContent = '₹ ' + ((currentAmount * {{ $plan1_duration }}) + profit)
                    .toLocaleString();
            }

            calcInput.addEventListener('input', function() {
                currentAmount = parseInt(calcInput.value) || 0;

                if (currentAmount < {{ $plan_min_amount_plan_1 }}) {
                    validationMessage.html('Minimum amount should be ' + roundToNearestThousand(
                        {{ $plan_min_amount_plan_1 }}));
                    validationMessage.show();
                    return;
                } else {
                    validationMessage.hide();
                }
                updateAmount();
            });

            amountPlusBtn.addEventListener('click', function(event) {
                event.preventDefault();


                if (currentAmount < {{ $plan_min_amount_plan_1 }}) {
                    validationMessage.html('Minimum amount should be ' + roundToNearestThousand(
                        {{ $plan_min_amount_plan_1 }}));
                    validationMessage.show();
                } else {
                    currentAmount += 1000;
                    calcInput.value = currentAmount;
                    updateAmount();
                }

            });

            amountMinusBtn.addEventListener('click', function(event) {
                event.preventDefault();
                if (currentAmount > {{ $plan_min_amount_plan_1 }}) {
                    currentAmount -= 1000;
                    calcInput.value = currentAmount;
                    updateAmount();
                } else {
                    validationMessage.html('Minimum amount should be ' + roundToNearestThousand(
                        {{ $plan_min_amount_plan_1 }}));
                    validationMessage.show();
                }
            });

            updateAmount(); // Initial update
        });


        /* ----- calculate plan 1 -------- */


        console.log("vvvvvvvvvvvvvvvvvvvv KSF vvvvvvvvvvvvvvvvvvvv");

    </script>

@endsection