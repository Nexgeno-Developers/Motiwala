@php
    $accordionId = $accordionId ?? 'goldenTreasureFaqAccordion';
    $showHeading = $showHeading ?? true;
    $heading = $heading ?? 'Frequently Asked Questions';

    $faqLink = fn ($url) => '<a href="' . $url . '" target="_blank" rel="noopener">' . $url . '</a>';

    // Golden Treasure FAQs. Answers are trusted HTML written here, not user input.
    $goldenTreasureFaqs = [
        [
            'q' => 'Where can I buy jewellery?',
            'a' => 'Visit our showroom at Shop No. 3, 6, 7, 8 Fortune Tower, 337, Sir J J Road, Byculla, Mumbai – 400 008, Maharashtra. You can also browse and purchase conveniently via WhatsApp and our website ' . $faqLink('https://www.motiwalajewels.in/') . '.',
        ],
        [
            'q' => 'What types of jewellery can I buy?',
            'a' => 'Valid for all jewellery. Discover a stunning collection of gold and diamond jewellery, earrings, necklaces, rings, bracelets, bangles, precious stones and polki — crafted with elegance for every occasion, from classic to contemporary styles. Not valid for coins.',
        ],
        [
            'q' => 'Can I redeem and purchase before 11 months?',
            'a' => 'No, you cannot redeem the scheme before completing 11 months. If you redeem early, you will not be eligible for the scheme benefits or special discount on jewellery purchase.',
        ],
        [
            'q' => 'If I pay for 11 months, when do I get the special discount?',
            'a' => 'After completing 11 monthly installments (365 days from enrollment), your 12th installment is absolutely <strong>FREE! FREE! FREE!</strong> The special discount — equal to 100% of your first installment value — is applied at the time of jewellery purchase in the 13th month.',
        ],
        [
            'q' => 'What other benefits does the Golden Treasure program offer?',
            'a' => 'Beyond the discount, you receive personalized assistance from our dedicated team, top-quality certified craftsmanship, transparent pricing with no hidden fees, and prompt responses to all your queries for a seamless shopping experience.',
        ],
        [
            'q' => 'What gold rate is applicable?',
            'a' => "You'll pay the gold rate that applies on the day you buy your jewellery.",
        ],
        [
            'q' => 'Are making charges applicable?',
            'a' => 'Yes, standard making charges are applicable on all jewellery. However, by completing the full 11+1 plan, you receive a special bonus (12th month installment free) that effectively offsets these costs.',
        ],
        [
            'q' => 'Is GST applicable?',
            'a' => 'Yes, GST at 3% is applicable on your jewellery purchase.',
        ],
        [
            'q' => 'What is the payment period for enrollment?',
            'a' => 'The enrollment payment must be completed within 3 to 5 days from the date of enrollment as a grace period.',
        ],
        [
            'q' => 'How can I pay my installments?',
            'a' => 'Payments are flexible — UPI, credit card, debit card, or online banking via Standing Instruction (SI), net banking, or NEFT. You can also enroll and manage your account online at ' . $faqLink('https://treasure.motiwalajewels.in/golden-treasure') . '.',
        ],
        [
            'q' => 'What happens if I miss an installment payment?',
            'a' => 'No need to worry. If you miss a payment, that installment will be carried forward to the following month.',
        ],
    ];
@endphp

<section class="faq_section_main">
    <div class="container">
        @if ($showHeading)
            <h4 class="title_heading text-center black_color pb-3 pt-2 heading_font">{{ $heading }}</h4>
        @endif

        <div class="accordion" id="{{ $accordionId }}">
            @foreach ($goldenTreasureFaqs as $i => $faq)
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
