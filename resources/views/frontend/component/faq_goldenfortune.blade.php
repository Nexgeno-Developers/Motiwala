@php
    $accordionId = $accordionId ?? 'goldenFortuneFaqAccordion';
    $showHeading = $showHeading ?? true;

    $siteLink = '<a href="https://treasure.motiwalajewels.in/golden-fortune" target="_blank" rel="noopener">https://treasure.motiwalajewels.in/golden-fortune</a>';

    // Golden Fortune FAQs. Answers are trusted HTML written here, not user input.
    $goldenFortuneFaqs = [
        [
            'q' => 'Where can I buy jewellery?',
            'a' => 'Visit our showroom at Shop No. 3, 6, 7, 8 Fortune Tower, 337, Sir J J Road, Byculla, Mumbai – 400 008, Maharashtra. You can also explore designs and purchase via WhatsApp and on our website ' . $siteLink . '.',
        ],
        [
            'q' => 'What types of jewellery can I buy?',
            'a' => 'Valid only for 22KT gold jewellery. Discover our wide range of earrings, gold sets, rings, bracelets, bangles, precious stones, and more — all crafted with precision and elegance to suit every occasion and style preference.',
        ],
        [
            'q' => 'How does the Golden Fortune Plan work?',
            'a' => "Invest a minimum of ₹10,000 per month for 12 consecutive months. Each payment locks in 22KT gold at that day's market rate. At maturity, redeem your total accumulated gold (within 400 days from start) with 0% making charges on accumulated gold jewellery. 3% GST applicable.",
        ],
        [
            'q' => 'Can I invest more than ₹10,000 per month?',
            'a' => 'Yes. You can choose your monthly investment only in multiples of ₹1,000 during enrollment.',
        ],
        [
            'q' => 'Are there any hidden charges?',
            'a' => 'Absolutely no hidden charges. In fact, completing the full 12-month plan rewards you with 0% making charges on all jewellery purchased using your accumulated gold — a significant saving.',
        ],
        [
            'q' => 'What happens if I miss a payment?',
            'a' => 'No worries! If a payment is missed, gold will not be accumulated for that particular month. You can resume contributions anytime and continue your plan. However, missed months will reduce your total accumulated gold.',
        ],
        [
            'q' => 'Can I cancel the plan mid-way?',
            'a' => 'Yes, cancellation is possible after a minimum of 3 months. However, if you cancel before completing all 12 installments, you will not be eligible for the 0% making charges benefit on your accumulated gold at the time of jewellery purchase.',
        ],
        [
            'q' => 'How can I pay my installments?',
            'a' => 'Payments are flexible — UPI, credit card, debit card, or online banking via Standing Instruction (SI), net banking, or NEFT. You can also enroll and manage your account online at ' . $siteLink . '.',
        ],
        [
            'q' => 'When can I redeem my accumulated gold?',
            'a' => 'You must redeem your total accumulated gold jewellery within 400 days from your plan start date to avail of the 0% making charges benefit. The gold rate applicable will be the rate on the date of each individual monthly payment.',
        ],
        [
            'q' => 'What is the difference between Golden Treasure and Golden Fortune?',
            'a' => '<p class="mb-2"><strong>Golden Treasure:</strong> A monthly savings plan (11+1) that gives you a jewellery purchase benefit. You can purchase 22KT, 14KT, other carat gold jewellery, and diamond jewellery as per the scheme terms.</p>'
                . '<p class="mb-2"><strong>Golden Fortune:</strong> Save ₹10,000 monthly for 12 months and accumulate 22KT gold at the gold rate applicable on each payment day. Enjoy 0% making charges on your accumulated gold at maturity.</p>'
                . '<p class="mb-0"><strong>In simple words:</strong> Golden Treasure offers flexibility to purchase different types of gold and diamond jewellery, while Golden Fortune helps you accumulate gold gram by gram with 0% making charges at the end of the scheme.</p>',
        ],
        [
            'q' => 'Is GST applicable?',
            'a' => 'Yes, 3% GST is applicable.',
        ],
    ];
@endphp

<section class="faq_section_main">
    <div class="container">
        @if ($showHeading)
            <h4 class="title_heading text-center black_color pb-3 pt-2 heading_font">Frequently Asked Questions</h4>
        @endif

        <div class="accordion" id="{{ $accordionId }}">
            @foreach ($goldenFortuneFaqs as $i => $faq)
                @php $itemId = $accordionId . 'Item' . ($i + 1); @endphp
                <div class="accordion-item">
                    <h2 class="accordion-header" id="{{ $itemId }}Heading">
                        <button class="accordion-button {{ $i === 0 ? '' : 'collapsed' }}" type="button"
                            data-bs-toggle="collapse" data-bs-target="#{{ $itemId }}Collapse"
                            aria-expanded="{{ $i === 0 ? 'true' : 'false' }}" aria-controls="{{ $itemId }}Collapse">
                            {{ $faq['q'] }}
                        </button>
                    </h2>
                    <div id="{{ $itemId }}Collapse" class="accordion-collapse collapse {{ $i === 0 ? 'show' : '' }}"
                        aria-labelledby="{{ $itemId }}Heading" data-bs-parent="#{{ $accordionId }}">
                        <div class="accordion-body">
                            {!! $faq['a'] !!}
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
