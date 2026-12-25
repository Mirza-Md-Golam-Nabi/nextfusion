@php
    use App\Enums\InvoiceStatus;
    use App\Models\SchoolInvoice;

    /** @var SchoolInvoice $invoice */
    /** @var \App\Services\Invoice\InvoiceIssuer $issuer */
    /** @var string $backUrl */
    $money = fn ($amount): string => number_format((float) $amount, 2);
    $balanceDue = $invoice->isCancelled() ? '0.00' : $invoice->balanceDue();
    $signatureImage = $invoice->signatureImageDataUri();
    $signatoryTitle = $invoice->signatory_designation ?? 'Authorized Signatory';
    $stamp = match (true) {
        $invoice->status === InvoiceStatus::Paid => ['label' => 'Paid', 'class' => 'stamp--paid'],
        $invoice->isCancelled() => ['label' => 'Cancelled', 'class' => 'stamp--cancelled'],
        $invoice->isOverdue() => ['label' => 'Overdue', 'class' => 'stamp--overdue'],
        default => null,
    };
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Invoice {{ $invoice->display_number }} — {{ $invoice->bill_to_name }}</title>

    @fonts

    <style>
        :root {
            --brand: #4f46e5;
            --brand-dark: #3730a3;
            --brand-soft: #eef2ff;
            --violet: #7c3aed;
            --ink: #0f172a;
            --body: #334155;
            --muted: #64748b;
            --line: #e2e8f0;
            --zebra: #f8fafc;
            --success: #059669;
            --danger: #dc2626;
        }

        * { box-sizing: border-box; }

        html, body {
            margin: 0;
            background: #e2e8f0;
            color: var(--body);
            font-family: 'Instrument Sans', 'Hind Siliguri', 'Noto Sans Bengali', 'Nirmala UI', 'Segoe UI', system-ui, sans-serif;
            font-size: 12px;
            line-height: 1.5;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* ---------- Screen toolbar ---------- */
        .toolbar {
            position: sticky;
            top: 0;
            z-index: 10;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
            justify-content: space-between;
            padding: 10px 16px;
            background: rgba(15, 23, 42, .92);
            backdrop-filter: blur(6px);
            color: #e2e8f0;
        }
        .toolbar__title { font-weight: 600; font-size: 13px; }
        .toolbar__actions { display: flex; gap: 8px; }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            border: 1px solid rgba(255, 255, 255, .2);
            border-radius: 8px;
            background: transparent;
            color: #fff;
            font: inherit;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }
        .btn--primary { background: var(--brand); border-color: var(--brand); }
        .btn:hover { filter: brightness(1.1); }

        /* ---------- Paper ---------- */
        .sheet-wrap { padding: 24px 16px 48px; overflow-x: auto; }
        .sheet {
            position: relative;
            width: 210mm;
            min-height: 297mm;
            margin: 0 auto;
            padding: 0 14mm 9mm;
            background: #fff;
            box-shadow: 0 20px 50px -12px rgba(15, 23, 42, .25);
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }
        .sheet::before {
            content: '';
            display: block;
            height: 6px;
            margin: 0 -14mm;
            background: linear-gradient(90deg, var(--brand), var(--violet));
        }
        .sheet > * { flex-shrink: 0; }
        .grow { flex: 1; }

        /* ---------- Header ---------- */
        .header {
            display: flex;
            justify-content: space-between;
            gap: 24px;
            padding: 6mm 0 4mm;
            border-bottom: 1px solid var(--line);
        }
        .brand { display: flex; gap: 12px; align-items: flex-start; }
        .brand__mark {
            flex: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: linear-gradient(135deg, #6366f1, var(--violet));
            color: #fff;
            font-size: 22px;
            font-weight: 700;
        }
        .brand__name { margin: 0; color: var(--ink); font-size: 20px; font-weight: 700; letter-spacing: -.01em; line-height: 1.2; }
        .brand__details { margin-top: 4px; color: var(--muted); font-size: 11px; line-height: 1.55; }
        .brand__details span + span::before { content: '·'; margin: 0 6px; color: #cbd5e1; }

        .doc-title { text-align: right; }
        .doc-title h1 {
            margin: 0;
            color: var(--brand);
            font-size: 30px;
            font-weight: 700;
            letter-spacing: .18em;
            line-height: 1;
        }
        .doc-title__number { margin-top: 8px; color: var(--ink); font-size: 13px; font-weight: 700; font-family: ui-monospace, 'SFMono-Regular', Menlo, Consolas, monospace; }
        .pill {
            display: inline-block;
            margin-top: 8px;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
        }
        .pill--draft { background: #f1f5f9; color: var(--muted); }
        .pill--unpaid { background: #fef2f2; color: var(--danger); }
        .pill--partially_paid { background: #fffbeb; color: #b45309; }
        .pill--paid { background: #ecfdf5; color: var(--success); }
        .pill--cancelled { background: #f1f5f9; color: var(--muted); text-decoration: line-through; }

        /* ---------- Meta strip ---------- */
        .meta {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            margin-top: 5mm;
            border: 1px solid #c7d2fe;
            border-radius: 10px;
            background: var(--brand-soft);
            overflow: hidden;
        }
        .meta > div { padding: 9px 12px; }
        .meta > div + div { border-left: 1px solid #c7d2fe; }

        .label {
            display: block;
            color: var(--muted);
            font-size: 9.5px;
            font-weight: 600;
            letter-spacing: .1em;
            text-transform: uppercase;
        }
        .meta strong { display: block; margin-top: 2px; color: var(--ink); font-size: 12.5px; }

        /* ---------- Parties ---------- */
        .parties { display: grid; grid-template-columns: 1.35fr 1fr; gap: 14px; margin-top: 5mm; }
        .card { padding: 12px 14px; border: 1px solid var(--line); border-radius: 10px; }
        .card__name { margin: 4px 0 2px; color: var(--ink); font-size: 15px; font-weight: 700; }
        .card p { margin: 0; }
        .muted { color: var(--muted); }

        .due-card { background: linear-gradient(135deg, var(--brand-dark), var(--violet)); border: 0; color: #e0e7ff; }
        .due-card .label { color: #c7d2fe; }
        .due-card__amount { margin: 4px 0 8px; color: #fff; font-size: 24px; font-weight: 700; letter-spacing: -.01em; }
        .due-card__row { display: flex; justify-content: space-between; padding-top: 4px; border-top: 1px solid rgba(255, 255, 255, .18); font-size: 11px; }
        .due-card__row + .due-card__row { border-top: 0; padding-top: 2px; }

        /* ---------- Items ---------- */
        table { width: 100%; border-collapse: separate; border-spacing: 0; }
        .items { margin-top: 6mm; }
        .items th {
            padding: 9px 10px;
            background: var(--ink);
            color: #fff;
            font-size: 9.5px;
            font-weight: 600;
            letter-spacing: .1em;
            text-align: left;
            text-transform: uppercase;
        }
        .items th:first-child { width: 32px; text-align: center; }
        .items td { padding: 8px 10px; border-bottom: 1px solid var(--line); vertical-align: top; }
        .items tbody tr:nth-child(even) td { background: var(--zebra); }
        .items td:first-child { color: var(--muted); text-align: center; }
        .items__desc { color: var(--ink); font-weight: 600; }
        .items__type { display: block; margin-top: 1px; color: var(--muted); font-size: 10.5px; }
        .num { text-align: right !important; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .items td.num:last-child { color: var(--ink); font-weight: 700; }

        /* ---------- Bottom block ---------- */
        .bottom { display: grid; grid-template-columns: 1fr 76mm; gap: 18px; margin-top: 6mm; align-items: start; }
        .words {
            padding: 10px 12px;
            border-left: 3px solid var(--brand);
            border-radius: 0 8px 8px 0;
            background: var(--brand-soft);
        }
        .words p { margin: 2px 0 0; color: var(--ink); font-weight: 600; }
        .block { margin-top: 12px; }
        .block h3 { margin: 0 0 4px; color: var(--ink); font-size: 11px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; }
        .block p { margin: 0; white-space: pre-line; }

        .totals__row { display: flex; justify-content: space-between; gap: 12px; padding: 5px 0; font-variant-numeric: tabular-nums; }
        .totals__row > span:last-child { color: var(--ink); font-weight: 600; text-align: right; }
        .totals__row--discount > span:last-child { color: var(--success); }
        .totals__row--grand {
            margin: 4px 0;
            padding: 10px 12px;
            border-radius: 8px;
            background: var(--brand);
            color: #fff;
            font-size: 14px;
            font-weight: 700;
        }
        .totals__row--grand > span:last-child { color: #fff; font-weight: 700; }
        .totals__row--balance { border-top: 1px dashed #cbd5e1; font-weight: 700; color: var(--ink); }
        .totals__row--balance > span:last-child { color: var(--danger); font-weight: 700; }
        .totals__row--settled > span:last-child { color: var(--success); }

        /* ---------- Payments ---------- */
        .payments { margin-top: 5mm; }
        .payments h3 { margin: 0 0 6px; color: var(--ink); font-size: 11px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; }
        .payments th { padding: 6px 8px; border-bottom: 1px solid var(--ink); color: var(--muted); font-size: 9.5px; letter-spacing: .08em; text-align: left; text-transform: uppercase; }
        .payments td { padding: 6px 8px; border-bottom: 1px solid var(--line); }

        /* ---------- Sign-off & footer ---------- */
        .signoff { display: flex; justify-content: space-between; align-items: flex-end; gap: 24px; margin-top: 6mm; }
        .signoff__note { max-width: 95mm; color: var(--muted); font-size: 10.5px; }
        .signature { width: 62mm; text-align: center; }
        .signature__line { display: flex; align-items: flex-end; justify-content: center; height: 12mm; border-bottom: 1px solid var(--ink); }
        .signature__line--signed { height: 16mm; }
        .signature__line img { max-width: 100%; max-height: 14mm; margin-bottom: 1mm; object-fit: contain; mix-blend-mode: multiply; }
        .signature strong { display: block; margin-top: 5px; color: var(--ink); }

        .footer {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin-top: 5mm;
            padding-top: 8px;
            border-top: 1px solid var(--line);
            color: var(--muted);
            font-size: 10px;
        }
        .footer strong { color: var(--brand); }

        /* ---------- Stamps ---------- */
        .stamp {
            position: absolute;
            top: 64mm;
            right: 18mm;
            padding: 6px 18px;
            border: 3px solid currentColor;
            border-radius: 10px;
            font-size: 26px;
            font-weight: 700;
            letter-spacing: .2em;
            text-transform: uppercase;
            opacity: .22;
            transform: rotate(-14deg);
            pointer-events: none;
        }
        .stamp--paid { color: var(--success); }
        .stamp--cancelled { color: var(--danger); }
        .stamp--overdue { color: var(--danger); }

        .watermark {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            color: rgba(100, 116, 139, .09);
            font-size: 120px;
            font-weight: 700;
            letter-spacing: .1em;
            transform: rotate(-30deg);
            pointer-events: none;
        }

        /* ---------- Small screens ---------- */
        @media screen and (max-width: 640px) {
            .toolbar__title { font-size: 12px; }
            .btn { padding: 6px 10px; font-size: 12px; }
            .sheet-wrap { padding: 12px 8px 32px; }
        }

        /* ---------- Print ---------- */
        @page { size: A4; margin: 0; }

        @media print {
            html, body { background: #fff; }
            .toolbar { display: none; }
            .sheet-wrap { padding: 0; overflow: visible; }
            .sheet { width: auto; min-height: 0; height: auto; margin: 0; box-shadow: none; }
            .sheet.fits-one-page { height: 297mm; }
            .items tr, .payments tr, .bottom, .signoff { break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <span class="toolbar__title">Invoice {{ $invoice->display_number }} · {{ $invoice->bill_to_name }}</span>
        <span class="toolbar__actions">
            <a class="btn" href="{{ $backUrl }}">&larr; Back</a>
            <button type="button" class="btn btn--primary" onclick="window.print()">Print / Save as PDF</button>
        </span>
    </div>

    <div class="sheet-wrap">
        <main class="sheet">
            @if ($invoice->isDraft())
                <div class="watermark" aria-hidden="true">DRAFT</div>
            @endif

            @if ($stamp)
                <div class="stamp {{ $stamp['class'] }}" aria-hidden="true">{{ $stamp['label'] }}</div>
            @endif

            <header class="header">
                <div class="brand">
                    <span class="brand__mark">{{ mb_substr($issuer->name, 0, 1) }}</span>
                    <div>
                        <p class="brand__name">{{ $issuer->name }}</p>
                        <div class="brand__details">
                            @if ($issuer->address)
                                <div>{{ $issuer->address }}</div>
                            @endif
                            <div>
                                @if ($issuer->phone)<span>{{ $issuer->phone }}</span>@endif
                                @if ($issuer->email)<span>{{ $issuer->email }}</span>@endif
                                @if ($issuer->website)<span>{{ $issuer->website }}</span>@endif
                            </div>
                            @if ($issuer->bin)
                                <div>BIN: {{ $issuer->bin }}</div>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="doc-title">
                    <h1>INVOICE</h1>
                    <div class="doc-title__number"># {{ $invoice->display_number }}</div>
                    <span class="pill pill--{{ $invoice->status->value }}">{{ $invoice->status->getLabel() }}</span>
                </div>
            </header>

            <section class="meta">
                <div>
                    <span class="label">Invoice No.</span>
                    <strong>{{ $invoice->display_number }}</strong>
                </div>
                <div>
                    <span class="label">Issue Date</span>
                    <strong>{{ $invoice->issue_date->format('d M Y') }}</strong>
                </div>
                <div>
                    <span class="label">Due Date</span>
                    <strong>{{ $invoice->due_date->format('d M Y') }}</strong>
                </div>
                <div>
                    <span class="label">Billing Period</span>
                    <strong>{{ $invoice->period_label ?? '—' }}</strong>
                </div>
            </section>

            <section class="parties">
                <div class="card">
                    <span class="label">Billed To</span>
                    <p class="card__name">{{ $invoice->bill_to_name }}</p>
                    @if ($invoice->bill_to_contact_person)
                        <p>Attn: {{ $invoice->bill_to_contact_person }}</p>
                    @endif
                    @if ($invoice->bill_to_address)
                        <p class="muted">{!! nl2br(e($invoice->bill_to_address)) !!}</p>
                    @endif
                    @if ($invoice->bill_to_phone || $invoice->bill_to_email)
                        <p class="muted">{{ collect([$invoice->bill_to_phone, $invoice->bill_to_email])->filter()->implode(' · ') }}</p>
                    @endif
                </div>

                <div class="card due-card">
                    <span class="label">{{ $invoice->isCancelled() ? 'Invoice Cancelled' : 'Balance Due' }}</span>
                    <p class="due-card__amount">BDT {{ $money($balanceDue) }}</p>
                    <div class="due-card__row"><span>Invoice total</span><span>BDT {{ $money($invoice->total) }}</span></div>
                    <div class="due-card__row"><span>Paid to date</span><span>BDT {{ $money($invoice->amount_paid) }}</span></div>
                    <div class="due-card__row"><span>Due by</span><span>{{ $invoice->due_date->format('d M Y') }}</span></div>
                </div>
            </section>

            <table class="items">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Description</th>
                        <th class="num">Qty</th>
                        <th class="num">Unit Price (BDT)</th>
                        <th class="num">Amount (BDT)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($invoice->items as $item)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>
                                <span class="items__desc">{{ $item->description }}</span>
                                <span class="items__type">{{ $item->type->getLabel() }}</span>
                            </td>
                            <td class="num">{{ $item->quantity_label }}@if ($item->unit) <span class="muted">{{ $item->unit }}</span>@endif</td>
                            <td class="num">{{ $money($item->unit_price) }}</td>
                            <td class="num">{{ $money($item->amount) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <section class="bottom">
                <div>
                    <div class="words">
                        <span class="label">Amount in words</span>
                        <p>{{ $amountInWords }}</p>
                    </div>

                    @if ($issuer->paymentInstructions)
                        <div class="block">
                            <h3>Payment Instructions</h3>
                            <p>{{ $issuer->paymentInstructions }}</p>
                        </div>
                    @endif

                    @if ($invoice->notes)
                        <div class="block">
                            <h3>Notes</h3>
                            <p>{{ $invoice->notes }}</p>
                        </div>
                    @endif

                    @if ($invoice->isCancelled())
                        <div class="block">
                            <h3>Cancellation</h3>
                            <p>Cancelled on {{ $invoice->cancelled_at?->format('d M Y') }}. Reason: {{ $invoice->cancellation_reason }}</p>
                        </div>
                    @endif
                </div>

                <div class="totals">
                    <div class="totals__row"><span>Subtotal</span><span>{{ $money($invoice->subtotal) }}</span></div>
                    @if ((float) $invoice->vat_percent > 0)
                        <div class="totals__row"><span>{{ $invoice->vat_label }}</span><span>{{ $money($invoice->vat_amount) }}</span></div>
                        @if ((float) $invoice->discount_amount > 0)
                            <div class="totals__row"><span>Subtotal + VAT</span><span>{{ $money($invoice->subtotalWithVat()) }}</span></div>
                        @endif
                    @endif
                    @if ((float) $invoice->discount_amount > 0)
                        <div class="totals__row totals__row--discount"><span>Discount</span><span>&minus; {{ $money($invoice->discount_amount) }}</span></div>
                    @endif
                    <div class="totals__row totals__row--grand"><span>Total</span><span>BDT {{ $money($invoice->total) }}</span></div>
                    @if ((float) $invoice->amount_paid > 0)
                        <div class="totals__row"><span>Paid</span><span>&minus; {{ $money($invoice->amount_paid) }}</span></div>
                    @endif
                    <div class="totals__row totals__row--balance {{ (float) $balanceDue > 0 ? '' : 'totals__row--settled' }}"><span>Balance Due</span><span>BDT {{ $money($balanceDue) }}</span></div>
                </div>
            </section>

            @if ($invoice->payments->isNotEmpty())
                <section class="payments">
                    <h3>Payment History</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Method</th>
                                <th>Reference</th>
                                <th class="num">Amount (BDT)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($invoice->payments as $payment)
                                <tr>
                                    <td>{{ $payment->paid_on->format('d M Y') }}</td>
                                    <td>{{ $payment->method->getLabel() }}</td>
                                    <td>{{ $payment->reference ?? '—' }}</td>
                                    <td class="num">{{ $money($payment->amount) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </section>
            @endif

            <div class="grow"></div>

            <section class="signoff">
                <p class="signoff__note">
                    Please mention the invoice number <strong>{{ $invoice->display_number }}</strong> with your payment.
                    This invoice was generated electronically by {{ $issuer->name }}.
                </p>
                <div class="signature">
                    <div @class(['signature__line', 'signature__line--signed' => $signatureImage])>
                        @if ($signatureImage)
                            <img src="{{ $signatureImage }}" alt="Signature">
                        @endif
                    </div>
                    <strong>{{ $invoice->signatory_name ?? $signatoryTitle }}</strong>
                    @if ($invoice->signatory_name)
                        <span class="muted">{{ $signatoryTitle }}</span>
                    @endif
                </div>
            </section>

            <footer class="footer">
                <span>Thank you for choosing <strong>{{ $issuer->name }}</strong>.</span>
                <span>{{ collect([$issuer->phone, $issuer->email, $issuer->website])->filter()->implode(' · ') }}</span>
            </footer>
        </main>
    </div>

    <script>
        /*
         * A one-page invoice is printed exactly one A4 tall, so the signature and
         * footer sit at the bottom of the page. A longer one simply flows on.
         */
        (function () {
            var sheet = document.querySelector('.sheet');
            var pageHeight = (function () {
                var probe = document.createElement('div');
                probe.style.height = '297mm';
                document.body.appendChild(probe);
                var height = probe.getBoundingClientRect().height;
                probe.remove();
                return height;
            })();

            function fitToPage() {
                sheet.style.minHeight = '0';
                var contentHeight = sheet.getBoundingClientRect().height;
                sheet.style.minHeight = '';
                sheet.classList.toggle('fits-one-page', contentHeight <= pageHeight);
            }

            fitToPage();
            if (document.fonts && document.fonts.ready) {
                document.fonts.ready.then(fitToPage);
            }
            window.addEventListener('beforeprint', fitToPage);
        })();
    </script>
</body>
</html>
