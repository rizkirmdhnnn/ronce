<?php

namespace App\Services;

use App\Enums\InvoiceDocumentStatus;
use App\Enums\InvoicePaymentState;
use App\Models\Invoice;
use App\Models\PaymentAllocation;
use App\Models\Refund;

class InvoiceStatusService
{
    public function stateFor(Invoice $invoice): InvoicePaymentState
    {
        if ($invoice->document_status === InvoiceDocumentStatus::Draft) {
            return InvoicePaymentState::Draft;
        }

        if ($invoice->document_status === InvoiceDocumentStatus::Void) {
            return InvoicePaymentState::Void;
        }

        $grossPaid = (int) PaymentAllocation::query()
            ->join('payments', 'payments.id', '=', 'payment_allocations.payment_id')
            ->where('payment_allocations.invoice_id', $invoice->id)
            ->where('payments.status', 'CONFIRMED')
            ->sum('payment_allocations.amount_minor');

        $refunded = (int) Refund::query()
            ->whereIn('payment_id', $invoice->payments()->select('id'))
            ->sum('amount_minor');

        $net = max(0, $grossPaid - $refunded);

        if ($net >= $invoice->total_minor) {
            return InvoicePaymentState::Paid;
        }

        if ($refunded > 0 && $net <= 0) {
            return InvoicePaymentState::Refunded;
        }

        if ($refunded > 0) {
            return InvoicePaymentState::PartiallyRefunded;
        }

        if ($net > 0) {
            return InvoicePaymentState::PartiallyPaid;
        }

        if ($invoice->due_date !== null && $invoice->due_date->isPast()) {
            return InvoicePaymentState::Overdue;
        }

        return InvoicePaymentState::Issued;
    }

    public function paidMinor(Invoice $invoice): int
    {
        $grossPaid = (int) PaymentAllocation::query()
            ->join('payments', 'payments.id', '=', 'payment_allocations.payment_id')
            ->where('payment_allocations.invoice_id', $invoice->id)
            ->where('payments.status', 'CONFIRMED')
            ->sum('payment_allocations.amount_minor');

        $refunded = (int) Refund::query()
            ->whereIn('payment_id', $invoice->payments()->select('id'))
            ->sum('amount_minor');

        return max(0, $grossPaid - $refunded);
    }
}
