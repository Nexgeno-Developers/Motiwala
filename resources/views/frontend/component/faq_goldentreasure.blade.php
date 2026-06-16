@php
    $accordionId = $accordionId ?? 'goldenTreasureFaqAccordion';
    $showHeading = $showHeading ?? true;
@endphp

<section class="faq_section_main">
    <div class="container">
        @if ($showHeading)
            <h4 class="title_heading text-center black_color pb-3 pt-2 heading_font">Frequently Asked Questions</h4>
        @endif

        <div class="accordion" id="{{ $accordionId }}">
            <div class="accordion-item">
                <h2 class="accordion-header" id="{{ $accordionId }}HeadingOne">
                    <button class="accordion-button" type="button" data-bs-toggle="collapse"
                        data-bs-target="#{{ $accordionId }}CollapseOne" aria-expanded="true"
                        aria-controls="{{ $accordionId }}CollapseOne">
                        Where can I buy ?
                    </button>
                </h2>
                <div id="{{ $accordionId }}CollapseOne" class="accordion-collapse collapse show"
                    aria-labelledby="{{ $accordionId }}HeadingOne" data-bs-parent="#{{ $accordionId }}">
                    <div class="accordion-body">
                        You can find our exquisite collection of jewellery at our Store In Byculla Mumbai
                        Maharashtra. Additionally, you can explore our wide range of designs and make purchases
                        conveniently through our whatsapp from the comfort of your own home.
                    </div>
                </div>
            </div>

            <div class="accordion-item">
                <h2 class="accordion-header" id="{{ $accordionId }}HeadingTwo">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                        data-bs-target="#{{ $accordionId }}CollapseTwo" aria-expanded="false"
                        aria-controls="{{ $accordionId }}CollapseTwo">
                        What can I buy ?
                    </button>
                </h2>
                <div id="{{ $accordionId }}CollapseTwo" class="accordion-collapse collapse"
                    aria-labelledby="{{ $accordionId }}HeadingTwo" data-bs-parent="#{{ $accordionId }}">
                    <div class="accordion-body">
                        Discover a stunning array of options including Earrings, Necklaces, Ring, Bracelets,
                        Bangle,precious stones, and more crafted with precision and elegance to suit every
                        occasion. Explore our diverse collections, from classic designs to contemporary styles,
                        ensuring there's something special for everyone's taste and preferences.
                    </div>
                </div>
            </div>

            <div class="accordion-item">
                <h2 class="accordion-header" id="{{ $accordionId }}HeadingThree">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                        data-bs-target="#{{ $accordionId }}CollapseThree" aria-expanded="false"
                        aria-controls="{{ $accordionId }}CollapseThree">
                        Can I redeem and purchase before {{ env('PLAN_1') }} ?
                    </button>
                </h2>
                <div id="{{ $accordionId }}CollapseThree" class="accordion-collapse collapse"
                    aria-labelledby="{{ $accordionId }}HeadingThree" data-bs-parent="#{{ $accordionId }}">
                    <div class="accordion-body">
                        Enjoy ultimate flexibility with our plan—redeem and purchase before the 11-month period
                        ends. Find your perfect piece early? Redeem your plan for a convenient purchase anytime.
                        Experience satisfaction with the freedom to acquire your favorite jewelry whenever
                        you're ready.
                    </div>
                </div>
            </div>

            <div class="accordion-item">
                <h2 class="accordion-header" id="{{ $accordionId }}HeadingFour">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                        data-bs-target="#{{ $accordionId }}CollapseFour" aria-expanded="false"
                        aria-controls="{{ $accordionId }}CollapseFour">
                        If I pay for {{ env('PLAN_1') }}, when will I get special discount ?
                    </button>
                </h2>
                <div id="{{ $accordionId }}CollapseFour" class="accordion-collapse collapse"
                    aria-labelledby="{{ $accordionId }}HeadingFour" data-bs-parent="#{{ $accordionId }}">
                    <div class="accordion-body">
                        Complete 11 monthly payments to qualify for our exclusive discount offer.
                        Your dedication to our Golden Treasurer program will be rewarded with special savings on your purchase.
                        Enjoy the benefits of your commitment with this fantastic discount opportunity!
                    </div>
                </div>
            </div>

            <div class="accordion-item">
                <h2 class="accordion-header" id="{{ $accordionId }}HeadingFive">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                        data-bs-target="#{{ $accordionId }}CollapseFive" aria-expanded="false"
                        aria-controls="{{ $accordionId }}CollapseFive">
                        What other benefits you get?
                    </button>
                </h2>
                <div id="{{ $accordionId }}CollapseFive" class="accordion-collapse collapse"
                    aria-labelledby="{{ $accordionId }}HeadingFive" data-bs-parent="#{{ $accordionId }}">
                    <div class="accordion-body">
                        Our Golden Treasurer program offers more than just a discount.
                        Experience personalized assistance from our dedicated team throughout your journey.
                        Enjoy top-quality craftsmanship and excellent service standards with every piece.
                        Our prompt responses to your queries ensure a seamless and satisfying shopping
                        experience.
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
