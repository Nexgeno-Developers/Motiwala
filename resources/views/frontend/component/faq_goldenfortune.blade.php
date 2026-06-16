@php
    $accordionId = $accordionId ?? 'goldenFortuneFaqAccordion';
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
                        Bangle, precious stones, and more crafted with precision and elegance to suit every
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
                        Can I invest more than ₹10,000/month?
                    </button>
                </h2>
                <div id="{{ $accordionId }}CollapseThree" class="accordion-collapse collapse"
                    aria-labelledby="{{ $accordionId }}HeadingThree" data-bs-parent="#{{ $accordionId }}">
                    <div class="accordion-body">
                        Yes! You can increase your investment anytime in ₹1,000 multiples.
                    </div>
                </div>
            </div>

            <div class="accordion-item">
                <h2 class="accordion-header" id="{{ $accordionId }}HeadingFour">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                        data-bs-target="#{{ $accordionId }}CollapseFour" aria-expanded="false"
                        aria-controls="{{ $accordionId }}CollapseFour">
                        Is there any hidden charge?
                    </button>
                </h2>
                <div id="{{ $accordionId }}CollapseFour" class="accordion-collapse collapse"
                    aria-labelledby="{{ $accordionId }}HeadingFour" data-bs-parent="#{{ $accordionId }}">
                    <div class="accordion-body">
                        No hidden charges. In fact, you enjoy 0% making charges at the end of the plan.
                    </div>
                </div>
            </div>

            <div class="accordion-item">
                <h2 class="accordion-header" id="{{ $accordionId }}HeadingFive">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                        data-bs-target="#{{ $accordionId }}CollapseFive" aria-expanded="false"
                        aria-controls="{{ $accordionId }}CollapseFive">
                        What happens if I miss a payment?
                    </button>
                </h2>
                <div id="{{ $accordionId }}CollapseFive" class="accordion-collapse collapse"
                    aria-labelledby="{{ $accordionId }}HeadingFive" data-bs-parent="#{{ $accordionId }}">
                    <div class="accordion-body">
                        Missed months reduce the gold accumulation, but you can still complete the plan.
                    </div>
                </div>
            </div>

            <div class="accordion-item">
                <h2 class="accordion-header" id="{{ $accordionId }}HeadingSix">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                        data-bs-target="#{{ $accordionId }}CollapseSix" aria-expanded="false"
                        aria-controls="{{ $accordionId }}CollapseSix">
                        Can I cancel mid-way?
                    </button>
                </h2>
                <div id="{{ $accordionId }}CollapseSix" class="accordion-collapse collapse"
                    aria-labelledby="{{ $accordionId }}HeadingSix" data-bs-parent="#{{ $accordionId }}">
                    <div class="accordion-body">
                        Yes, but you won't be eligible for 0% making charges or full benefits.
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
